<?php

namespace App\Services\Billing\Concerns;

use App\Enums\SubscriptionStatus;
use App\Models\BillingPlan;
use App\Models\Organization;
use App\Models\OrganizationSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use RuntimeException;

trait FinalizesUpgradePayments
{
    /**
     * Continue a pending upgrade that still needs the difference charge authenticated.
     * Never applies the plan locally — only payment.succeeded webhook does.
     *
     * @return array{checkout_url: string, session_id: string, mode: 'checkout'|'plan_change_pending'}
     */
    public function continuePendingUpgrade(
        Organization $organization,
        OrganizationSubscription $subscription,
        BillingPlan $plan,
        User $actor,
    ): array {
        $dodoSubscriptionId = $subscription->dodo_subscription_id;
        if (! is_string($dodoSubscriptionId) || $dodoSubscriptionId === '') {
            throw new RuntimeException('No Dodo subscription is linked to this organization.');
        }

        $metadata = is_array($subscription->metadata) ? $subscription->metadata : [];
        $pendingPaymentId = isset($metadata['pending_payment_id']) && is_string($metadata['pending_payment_id'])
            ? $metadata['pending_payment_id']
            : null;

        // Succeeded or still open: never start a second charge; wait for webhook / bank.
        if ($pendingPaymentId !== null && $this->paymentChargeStillOpen($pendingPaymentId)) {
            $payable = $this->payableLinkFromPayment($pendingPaymentId);
            if ($payable !== null) {
                return [
                    'checkout_url' => $payable['checkout_url'],
                    'session_id' => $payable['session_id'],
                    'mode' => 'checkout',
                ];
            }

            return [
                'checkout_url' => url('/console/org/'.$organization->id.'/billing'),
                'session_id' => 'plan-change-pending',
                'mode' => 'plan_change_pending',
            ];
        }

        // Prior charge failed — allow a single on_hold dues session, not another change-plan.
        return $this->markUpgradePaymentPending(
            $organization,
            $subscription,
            $plan,
            $dodoSubscriptionId,
            $metadata,
            $pendingPaymentId,
            allowNewDuesSession: true,
        );
    }

    /**
     * Sole path that applies a paid→paid upgrade locally — called from payment.succeeded /
     * payment.failed webhooks after Dodo confirms the difference charge.
     */
    public function finalizeUpgradeAfterRemotePayment(Organization $organization, ?string $paymentId = null): void
    {
        $subscription = $this->ensureSubscription($organization)->load('plan');
        $metadata = is_array($subscription->metadata) ? $subscription->metadata : [];
        $pendingSlug = $metadata['pending_plan_slug'] ?? null;

        if (! is_string($pendingSlug) || $pendingSlug === '' || ($metadata['pending_plan_kind'] ?? null) !== 'upgrade') {
            return;
        }

        $plan = BillingPlan::query()->where('slug', $pendingSlug)->first();
        $dodoSubscriptionId = $subscription->dodo_subscription_id;

        if ($plan === null || ! is_string($dodoSubscriptionId) || $dodoSubscriptionId === '') {
            return;
        }

        if ($paymentId !== null) {
            if (($metadata['upgrade_finalized_for_payment'] ?? null) === $paymentId) {
                return;
            }

            $metadata['upgrade_finalized_for_payment'] = $paymentId;
            $subscription->update(['metadata' => $metadata]);
            $metadata = is_array($subscription->fresh()?->metadata) ? $subscription->fresh()->metadata : $metadata;
        }

        // Grant locally only after a real (non-zero) charge succeeded — not from product_id alone.
        if ($paymentId !== null && $this->dodoPaymentSucceeded($paymentId)) {
            $this->applyUpgradeLocally($organization, $subscription, $subscription->plan, $plan, $paymentId);

            return;
        }

        if ($paymentId !== null && ! $this->dodoPaymentSucceeded($paymentId)) {
            try {
                $payment = $this->dodo->getPayment($paymentId);
                if (! $this->paymentHasPositiveAmount($payment)) {
                    return;
                }
            } catch (RuntimeException) {
                return;
            }

            $subscription->update([
                'metadata' => array_merge($metadata, [
                    'pending_requires_payment' => true,
                    'scheduled_plan_change_at' => null,
                    'pending_plan_kind' => 'upgrade',
                    'last_plan_change' => 'upgrade_payment_failed',
                    'last_plan_change_at' => now()->toIso8601String(),
                ]),
            ]);
        }
    }

    /**
     * @return array{checkout_url: string, session_id: string, mode: 'plan_changed'}
     */
    private function applyUpgradeLocally(
        Organization $organization,
        OrganizationSubscription $subscription,
        ?BillingPlan $previousPlan,
        BillingPlan $plan,
        ?string $paymentId,
    ): array {
        $metadata = is_array($subscription->metadata) ? $subscription->metadata : [];
        $previousDodoId = $metadata['previous_dodo_subscription_id'] ?? null;

        $subscription->update([
            'billing_plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active,
            'cancelled_at' => null,
            'dodo_checkout_session_id' => null,
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
            'metadata' => array_merge($metadata, [
                'cancel_at_period_end' => false,
                'cancels_at' => null,
                'pending_plan_id' => null,
                'pending_plan_slug' => null,
                'pending_plan_kind' => null,
                'pending_requires_payment' => false,
                'scheduled_plan_change_at' => null,
                'pending_payment_id' => $paymentId,
                'previous_dodo_subscription_id' => null,
                'upgrade_via_checkout' => null,
                'last_plan_change' => 'upgrade',
                'last_plan_change_at' => now()->toIso8601String(),
            ]),
        ]);

        if (is_string($previousDodoId) && $previousDodoId !== ''
            && $previousDodoId !== $subscription->dodo_subscription_id
            && $this->dodo->isConfigured()) {
            try {
                $this->dodo->cancelSubscriptionNow($previousDodoId);
            } catch (RuntimeException $exception) {
                Log::warning('Unable to cancel previous Dodo subscription after upgrade', [
                    'organization_id' => $organization->id,
                    'previous_subscription_id' => $previousDodoId,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        if ($previousPlan === null || $previousPlan->id !== $plan->id) {
            $this->notifier->notifyPlanChange(
                $organization,
                $previousPlan,
                $plan,
                SubscriptionStatus::Active,
            );
        }

        return [
            'checkout_url' => url('/console/org/'.$organization->id.'/billing'),
            'session_id' => 'plan-changed',
            'mode' => 'plan_changed',
        ];
    }

    /**
     * Clear a scheduled move to Free and keep the current paid plan.
     *
     * @return array{checkout_url: string, session_id: string, mode: 'plan_changed'}
     */
    private function resumePaidPlan(
        OrganizationSubscription $subscription,
    ): array {
        $dodoSubscriptionId = $subscription->dodo_subscription_id;
        if (filled($dodoSubscriptionId) && $this->dodo->isConfigured()) {
            $this->dodo->resumeSubscription($dodoSubscriptionId);
        }

        $metadata = is_array($subscription->metadata) ? $subscription->metadata : [];
        $subscription->update([
            'cancelled_at' => null,
            'metadata' => array_merge($metadata, [
                'cancel_at_period_end' => false,
                'cancels_at' => null,
                'pending_plan_id' => null,
                'pending_plan_slug' => null,
                'pending_plan_kind' => null,
                'pending_requires_payment' => false,
                'scheduled_plan_change_at' => null,
            ]),
        ]);

        return [
            'checkout_url' => url('/console/org/'.$subscription->organization_id.'/billing'),
            'session_id' => 'plan-resumed',
            'mode' => 'plan_changed',
        ];
    }
}
