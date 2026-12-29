<?php

namespace App\Services\Billing\Concerns;

use App\Enums\SubscriptionStatus;
use App\Models\BillingPlan;
use App\Models\Organization;
use App\Models\OrganizationSubscription;
use App\Models\User;
use RuntimeException;

trait ExecutesBillingCheckouts
{
    /**
     * Start checkout for a new paid sub, or change plan on an existing Dodo subscription.
     *
     * Upgrades use difference_immediately on the existing subscription. If the bank needs
     * 3DS, recover via the difference payment link or on_hold update-payment-method (dues) —
     * never a second full-price product checkout.
     *
     * @return array{
     *     checkout_url: string,
     *     session_id: string,
     *     mode: 'checkout'|'plan_changed'|'plan_change_pending'|'plan_change_scheduled'|'cancel_at_period_end'|'already_on_plan'
     * }
     */
    public function startCheckout(Organization $organization, BillingPlan $plan, User $actor): array
    {
        $subscription = $this->ensureSubscription($organization)->load('plan');
        $previousPlan = $subscription->plan;
        $metadata = is_array($subscription->metadata) ? $subscription->metadata : [];

        // Only the pending upgrade target may continue (auth / status check). Block Free and
        // other plan switches while an upgrade charge is still outstanding.
        if ($this->hasPendingUpgradePayment($subscription)) {
            $pendingSlug = $metadata['pending_plan_slug'] ?? null;
            if (
                is_string($pendingSlug)
                && $pendingSlug === $plan->slug
                && filled($subscription->dodo_subscription_id)
            ) {
                return $this->continuePendingUpgrade($organization, $subscription, $plan, $actor);
            }

            throw new RuntimeException(
                'An upgrade payment is still processing. Wait for it to finish before changing plans.',
            );
        }

        if ($plan->slug === 'free') {
            return $this->switchToFree($organization, $subscription, $previousPlan);
        }

        if ($previousPlan !== null && $previousPlan->id === $plan->id) {
            if ((bool) ($metadata['cancel_at_period_end'] ?? false)) {
                return $this->resumePaidPlan($subscription);
            }

            throw new RuntimeException('You are already on the '.$plan->name.' plan.');
        }

        $canChangeExisting = filled($subscription->dodo_subscription_id)
            && $this->dodo->isConfigured()
            && $previousPlan !== null
            && $previousPlan->slug !== 'free'
            && filled($plan->dodo_product_id);

        if ($canChangeExisting) {
            return $this->changeExistingPlan($organization, $subscription, $previousPlan, $plan, $actor);
        }

        // Never open a second subscription checkout while one already exists remotely.
        if (filled($subscription->dodo_subscription_id)) {
            throw new RuntimeException(
                'This organization already has an active billing subscription. Refresh billing and try again.',
            );
        }

        // Avoid parallel hosted checkouts that could both be paid.
        if (filled($subscription->dodo_checkout_session_id)) {
            throw new RuntimeException(
                'A checkout is already in progress. Finish that payment or wait a few minutes before starting another.',
            );
        }

        $session = $this->dodo->createCheckoutSession($organization, $plan, $actor);

        $subscription->update([
            'dodo_checkout_session_id' => $session['session_id'],
            'metadata' => array_merge(
                is_array($subscription->metadata) ? $subscription->metadata : [],
                ['pending_plan_id' => $plan->id],
            ),
        ]);

        return [
            ...$session,
            'mode' => 'checkout',
        ];
    }

    /**
     * @return array{
     *     checkout_url: string,
     *     session_id: string,
     *     mode: 'checkout'|'plan_change_pending'|'plan_change_scheduled'|'plan_changed'
     * }
     */
    private function changeExistingPlan(
        Organization $organization,
        OrganizationSubscription $subscription,
        BillingPlan $previousPlan,
        BillingPlan $plan,
        User $actor,
    ): array {
        $dodoSubscriptionId = $subscription->dodo_subscription_id;
        if (! is_string($dodoSubscriptionId) || $dodoSubscriptionId === '') {
            throw new RuntimeException('No Dodo subscription is linked to this organization.');
        }

        if (! filled($plan->dodo_product_id)) {
            throw new RuntimeException("Plan [{$plan->slug}] has no Dodo product ID configured.");
        }

        $metadata = is_array($subscription->metadata) ? $subscription->metadata : [];
        $isUpgrade = $plan->price_cents_monthly > $previousPlan->price_cents_monthly;
        $effectiveAt = $isUpgrade ? 'immediately' : 'next_billing_date';
        // Dodo only allows full_immediately with next_billing_date (scheduled downgrades).
        $prorationMode = $isUpgrade ? 'difference_immediately' : 'full_immediately';

        if ((bool) ($metadata['cancel_at_period_end'] ?? false)) {
            $this->dodo->resumeSubscription($dodoSubscriptionId);
        }

        if (! $isUpgrade) {
            $this->dodo->changePlan(
                $dodoSubscriptionId,
                (string) $plan->dodo_product_id,
                $prorationMode,
                1,
                $effectiveAt,
                'prevent_change',
                [
                    'organization_id' => $organization->id,
                    'billing_plan_id' => $plan->id,
                    'billing_plan_slug' => $plan->slug,
                ],
            );

            $cancelsAt = $subscription->current_period_end ?? now()->addMonth();
            $subscription->update([
                'status' => SubscriptionStatus::Active,
                'cancelled_at' => null,
                'dodo_checkout_session_id' => null,
                'metadata' => array_merge($metadata, [
                    'cancel_at_period_end' => false,
                    'cancels_at' => null,
                    'pending_plan_id' => $plan->id,
                    'pending_plan_slug' => $plan->slug,
                    'pending_plan_kind' => 'downgrade',
                    'pending_requires_payment' => false,
                    'scheduled_plan_change_at' => $cancelsAt->toIso8601String(),
                    'last_plan_change' => 'downgrade_scheduled',
                    'last_plan_change_at' => now()->toIso8601String(),
                ]),
            ]);

            return [
                'checkout_url' => url('/console/org/'.$organization->id.'/billing'),
                'session_id' => 'plan-change-scheduled',
                'mode' => 'plan_change_scheduled',
            ];
        }

        // Upgrades: start a difference charge on the existing subscription, but never change
        // the local plan here. Authzio only applies the new plan from payment.succeeded webhooks
        // (finalizeUpgradeAfterRemotePayment). prevent_change keeps Dodo on the old product until paid.
        // Never call change-plan twice while a prior upgrade payment is still open.
        $existingPendingPaymentId = isset($metadata['pending_payment_id']) && is_string($metadata['pending_payment_id'])
            ? $metadata['pending_payment_id']
            : null;
        if ($existingPendingPaymentId !== null && $this->paymentChargeStillOpen($existingPendingPaymentId)) {
            return $this->markUpgradePaymentPending(
                $organization,
                $subscription,
                $plan,
                $dodoSubscriptionId,
                $metadata,
                $existingPendingPaymentId,
                allowNewDuesSession: false,
            );
        }

        try {
            $changeResult = $this->dodo->changePlan(
                $dodoSubscriptionId,
                (string) $plan->dodo_product_id,
                'difference_immediately',
                1,
                'immediately',
                'prevent_change',
                [
                    'organization_id' => $organization->id,
                    'billing_plan_id' => $plan->id,
                    'billing_plan_slug' => $plan->slug,
                ],
            );
        } catch (RuntimeException $exception) {
            // Previous charge still open on Dodo — do not start another; surface pending state.
            if ($this->isPreviousUpgradePaymentPendingError($exception)) {
                return $this->markUpgradePaymentPending(
                    $organization,
                    $subscription,
                    $plan,
                    $dodoSubscriptionId,
                    $metadata,
                    $existingPendingPaymentId,
                    allowNewDuesSession: false,
                );
            }

            return $this->markUpgradePaymentPending(
                $organization,
                $subscription,
                $plan,
                $dodoSubscriptionId,
                $metadata,
                null,
                $exception,
                allowNewDuesSession: false,
            );
        }

        $paymentId = isset($changeResult['payment_id']) && is_string($changeResult['payment_id'])
            ? $changeResult['payment_id']
            : null;

        // Fresh change-plan succeeded: allow one on-hold dues session if the payment has no
        // hosted link and is not still open (failed / needs recovery). Retries stay blocked.
        return $this->markUpgradePaymentPending(
            $organization,
            $subscription,
            $plan,
            $dodoSubscriptionId,
            $metadata,
            $paymentId,
            allowNewDuesSession: true,
        );
    }

    /**
     * Record a pending upgrade and optionally redirect to a non-zero dues / 3DS link.
     * Does not change billing_plan_id — that happens only in finalizeUpgradeAfterRemotePayment.
     *
     * @param  array<string, mixed>  $metadata
     * @return array{checkout_url: string, session_id: string, mode: 'checkout'|'plan_change_pending'}
     */
    private function markUpgradePaymentPending(
        Organization $organization,
        OrganizationSubscription $subscription,
        BillingPlan $plan,
        string $dodoSubscriptionId,
        array $metadata,
        ?string $paymentId = null,
        ?RuntimeException $priorException = null,
        bool $allowNewDuesSession = false,
    ): array {
        $payable = $this->resolveUpgradePayableLink(
            $dodoSubscriptionId,
            $paymentId,
            $organization,
            $allowNewDuesSession,
        );

        $subscription->update([
            'cancelled_at' => null,
            'dodo_checkout_session_id' => $payable['session_id'] ?? null,
            'metadata' => array_merge($metadata, [
                'cancel_at_period_end' => false,
                'cancels_at' => null,
                'pending_plan_id' => $plan->id,
                'pending_plan_slug' => $plan->slug,
                'pending_plan_kind' => 'upgrade',
                'pending_requires_payment' => true,
                'scheduled_plan_change_at' => null,
                'pending_payment_id' => $payable['payment_id'] ?? $paymentId,
                'previous_dodo_subscription_id' => null,
                'upgrade_via_checkout' => false,
                'last_plan_change' => $payable !== null ? 'upgrade_auth_required' : 'upgrade_pending',
                'last_plan_change_at' => now()->toIso8601String(),
            ]),
        ]);

        if ($payable !== null) {
            return [
                'checkout_url' => $payable['checkout_url'],
                'session_id' => $payable['session_id'],
                'mode' => 'checkout',
            ];
        }

        if ($priorException !== null && ! $this->isPreviousUpgradePaymentPendingError($priorException)) {
            $detail = $priorException->getMessage();
            throw new RuntimeException(
                'Unable to start the upgrade charge for '.$plan->name.'. Try again in a moment.'
                .($detail !== null && $detail !== '' ? ' ('.$detail.')' : ''),
            );
        }

        return [
            'checkout_url' => url('/console/org/'.$organization->id.'/billing'),
            'session_id' => 'plan-change-pending',
            'mode' => 'plan_change_pending',
        ];
    }
}
