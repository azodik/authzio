<?php

namespace App\Services\Billing\Concerns;

use App\Enums\SubscriptionStatus;
use App\Models\BillingPlan;
use App\Models\Organization;
use App\Models\OrganizationSubscription;
use App\Services\Billing\PlanEntitlements;

trait ProvidesBillingDashboard
{
    public function ensureSubscription(Organization $organization): OrganizationSubscription
    {
        $existing = $organization->subscription;

        if ($existing !== null) {
            return $existing;
        }

        $free = BillingPlan::query()->where('slug', 'free')->firstOrFail();

        return OrganizationSubscription::query()->create([
            'organization_id' => $organization->id,
            'billing_plan_id' => $free->id,
            'status' => SubscriptionStatus::Active,
            'current_period_start' => now()->startOfMonth(),
            'current_period_end' => now()->endOfMonth(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboard(Organization $organization): array
    {
        $subscription = $this->ensureSubscription($organization)->load('plan');
        $mau = $this->usageTracker->monthlyActiveUsers($organization);
        $summary = $this->usageTracker->recomputeMonthlySummary($organization);
        $limit = $subscription->plan->mau_limit;
        $utilization = $limit > 0 ? round(($mau / $limit) * 100, 1) : 0.0;
        $metadata = is_array($subscription->metadata) ? $subscription->metadata : [];
        $cancelAtPeriodEnd = (bool) ($metadata['cancel_at_period_end'] ?? false);
        $cancelsAt = $metadata['cancels_at'] ?? null;

        return [
            'subscription' => [
                'id' => $subscription->id,
                'status' => $subscription->status->value,
                'current_period_start' => optional($subscription->current_period_start)?->toIso8601String(),
                'current_period_end' => optional($subscription->current_period_end)?->toIso8601String(),
                'cancelled_at' => optional($subscription->cancelled_at)?->toIso8601String(),
                'dodo_subscription_id' => $subscription->dodo_subscription_id,
                'dodo_customer_id' => $subscription->dodo_customer_id,
                'cancel_at_period_end' => $cancelAtPeriodEnd,
                'cancels_at' => is_string($cancelsAt) ? $cancelsAt : (
                    $cancelAtPeriodEnd && $subscription->current_period_end !== null
                        ? $subscription->current_period_end->toIso8601String()
                        : null
                ),
                'pending_plan_slug' => isset($metadata['pending_plan_slug']) && is_string($metadata['pending_plan_slug'])
                    ? $metadata['pending_plan_slug']
                    : null,
                'pending_plan_kind' => isset($metadata['pending_plan_kind']) && is_string($metadata['pending_plan_kind'])
                    ? $metadata['pending_plan_kind']
                    : null,
                'pending_requires_payment' => (bool) ($metadata['pending_requires_payment'] ?? false),
                'scheduled_plan_change_at' => isset($metadata['scheduled_plan_change_at']) && is_string($metadata['scheduled_plan_change_at'])
                    ? $metadata['scheduled_plan_change_at']
                    : null,
            ],
            'plan' => $subscription->plan,
            'usage' => [
                'mau' => $mau,
                'mau_limit' => $limit,
                'utilization_percent' => $utilization,
                'over_limit' => $mau > $limit,
                'authentication_count' => $summary->authentication_count,
                'year_month' => $summary->year_month,
                'daily' => $this->usageTracker->dailyBreakdown($organization, 30),
            ],
            'plans' => BillingPlan::query()
                ->where('is_public', true)
                ->orderBy('sort_order')
                ->get(),
            'entitlements' => app(PlanEntitlements::class)->forOrganization($organization),
            'downgrade' => $this->downgradePreview($subscription->plan),
            'dodo_configured' => $this->dodo->isConfigured(),
            'billing_enabled' => (bool) config('billing.enabled', true),
        ];
    }
}
