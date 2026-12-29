<?php

namespace App\Services\Billing\Concerns;

use App\Enums\SubscriptionStatus;
use App\Models\BillingPlan;
use App\Models\Organization;
use App\Models\OrganizationSubscription;
use Illuminate\Support\Carbon;

trait SchedulesBillingCancellations
{
    /**
     * Always schedule Free for the end of the current period — never apply Free immediately
     * while paid time remains. Cancels renewal in Dodo when a remote subscription exists.
     *
     * @return array{
     *     checkout_url: string,
     *     session_id: string,
     *     mode: 'cancel_at_period_end'|'already_on_plan'
     * }
     */
    private function switchToFree(
        Organization $organization,
        OrganizationSubscription $subscription,
        ?BillingPlan $previousPlan,
    ): array {
        $free = BillingPlan::query()->where('slug', 'free')->firstOrFail();
        $metadata = is_array($subscription->metadata) ? $subscription->metadata : [];

        if ($previousPlan?->slug === 'free') {
            return [
                'checkout_url' => url('/console/org/'.$organization->id.'/billing'),
                'session_id' => 'already-free',
                'mode' => 'already_on_plan',
            ];
        }

        if ((bool) ($metadata['cancel_at_period_end'] ?? false)) {
            return [
                'checkout_url' => url('/console/org/'.$organization->id.'/billing'),
                'session_id' => 'cancel-at-period-end',
                'mode' => 'cancel_at_period_end',
            ];
        }

        $dodoSubscriptionId = $subscription->dodo_subscription_id;
        $cancelsAt = $subscription->current_period_end;

        if (filled($dodoSubscriptionId) && $this->dodo->isConfigured()) {
            $remote = $this->dodo->cancelSubscriptionAtPeriodEnd($dodoSubscriptionId);
            $cancelsAt = $this->resolveCancelsAt($remote, $subscription) ?? $cancelsAt;
        }

        if ($cancelsAt === null) {
            $cancelsAt = now()->addMonth();
        }

        $subscription->update([
            'status' => SubscriptionStatus::Active,
            'cancelled_at' => null,
            'current_period_end' => $cancelsAt,
            // Keep the paid plan until period end.
            'billing_plan_id' => $previousPlan?->id ?? $subscription->billing_plan_id,
            'metadata' => array_merge($metadata, [
                'cancel_at_period_end' => true,
                'cancels_at' => $cancelsAt->toIso8601String(),
                'pending_plan_id' => $free->id,
                'pending_plan_slug' => 'free',
                // Free at period end is not an upgrade — clear payment-required flags.
                'pending_plan_kind' => null,
                'pending_requires_payment' => false,
                'pending_payment_id' => null,
                'scheduled_plan_change_at' => null,
            ]),
        ]);

        return [
            'checkout_url' => url('/console/org/'.$organization->id.'/billing'),
            'session_id' => 'cancel-at-period-end',
            'mode' => 'cancel_at_period_end',
        ];
    }

    /**
     * Apply Free for subscriptions whose scheduled cancellation date has passed.
     * Safety net when Dodo webhooks are delayed or for local (non-Dodo) schedules.
     *
     * @return int Number of subscriptions moved to Free
     */
    public function applyDueCancellations(): int
    {
        $free = BillingPlan::query()->where('slug', 'free')->first();
        if ($free === null) {
            return 0;
        }

        $applied = 0;

        OrganizationSubscription::query()
            ->with(['organization', 'plan'])
            ->where('billing_plan_id', '!=', $free->id)
            ->whereNotNull('current_period_end')
            ->where('current_period_end', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($subscriptions) use ($free, &$applied): void {
                foreach ($subscriptions as $subscription) {
                    $metadata = is_array($subscription->metadata) ? $subscription->metadata : [];
                    if (! (bool) ($metadata['cancel_at_period_end'] ?? false)) {
                        continue;
                    }

                    $previousPlan = $subscription->plan;
                    $organization = $subscription->organization;
                    if ($organization === null) {
                        continue;
                    }

                    $subscription->update([
                        'billing_plan_id' => $free->id,
                        'status' => SubscriptionStatus::Active,
                        'dodo_subscription_id' => null,
                        'dodo_checkout_session_id' => null,
                        'cancelled_at' => now(),
                        'metadata' => array_merge($metadata, [
                            'cancel_at_period_end' => false,
                            'cancels_at' => null,
                            'pending_plan_id' => null,
                            'pending_plan_slug' => null,
                            'switched_to_free_at' => now()->toIso8601String(),
                        ]),
                    ]);

                    $this->notifier->notifyPlanChange(
                        $organization,
                        $previousPlan,
                        $free,
                        SubscriptionStatus::Cancelled,
                    );

                    $applied++;
                }
            });

        return $applied;
    }

    /**
     * @param  array<string, mixed>  $remote
     */
    private function resolveCancelsAt(array $remote, OrganizationSubscription $subscription): ?Carbon
    {
        foreach (['next_billing_date', 'current_period_end', 'expires_at'] as $key) {
            $value = $remote[$key] ?? null;
            if (is_string($value) && $value !== '') {
                return Carbon::parse($value);
            }
        }

        return $subscription->current_period_end;
    }
}
