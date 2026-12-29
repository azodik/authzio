<?php

namespace App\Services\Billing\Concerns;

use App\Enums\EmailTemplateSlug;
use App\Models\Organization;
use App\Models\OrganizationSubscription;
use App\Services\Billing\UsageTracker;
use App\Services\Mail\EmailUsageTracker;
use Carbon\CarbonImmutable;

trait ChecksBillingThresholds
{
    /**
     * Evaluate MAU / application / platform-email quotas and email at each crossed threshold.
     */
    public function checkUsageThresholds(Organization $organization): void
    {
        if (! config('billing.enabled', true)) {
            return;
        }

        $organization->loadMissing('subscription.plan');
        $subscription = $organization->subscription;

        if ($subscription === null || $subscription->plan === null) {
            return;
        }

        $this->checkMauThresholds($organization, $subscription);
        $this->checkApplicationThresholds($organization, $subscription);
        $this->checkEmailUsageThresholds($organization, $subscription);
    }

    public function checkApplicationThresholds(
        Organization $organization,
        ?OrganizationSubscription $subscription = null,
    ): void {
        if (! config('billing.enabled', true)) {
            return;
        }

        $organization->loadMissing('subscription.plan');
        $subscription ??= $organization->subscription;

        if ($subscription === null || $subscription->plan === null) {
            return;
        }

        $limit = $subscription->plan->application_limit;
        if ($limit === null || (int) $limit <= 0) {
            return;
        }

        $count = (int) $organization->oauthClients()->count();
        $periodKey = CarbonImmutable::now(config('billing.mau.timezone', 'UTC'))->format('Y-m');

        $this->dispatchThresholdEmails(
            $organization,
            $subscription,
            $periodKey,
            'applications',
            $count,
            (int) $limit,
            EmailTemplateSlug::ApplicationWarning,
            EmailTemplateSlug::ApplicationLimitReached,
            [
                'organization_name' => $organization->name,
                'plan_name' => $subscription->plan->name,
                'application_count' => number_format($count),
                'application_limit' => number_format((int) $limit),
                'billing_url' => $this->billingUrl($organization),
            ],
        );
    }

    public function checkEmailUsageThresholds(
        Organization $organization,
        ?OrganizationSubscription $subscription = null,
    ): void {
        if (! config('billing.enabled', true)) {
            return;
        }

        $organization->loadMissing('subscription.plan');
        $subscription ??= $organization->subscription;

        if ($subscription === null || $subscription->plan === null) {
            return;
        }

        /** @var EmailUsageTracker $tracker */
        $tracker = app(EmailUsageTracker::class);
        $snapshot = $tracker->snapshot($organization);
        $tz = config('billing.mau.timezone', 'UTC');
        $now = CarbonImmutable::now($tz);

        if ($snapshot['daily_limit'] !== null && $snapshot['daily_limit'] > 0) {
            $this->dispatchThresholdEmails(
                $organization,
                $subscription,
                $now->format('Y-m-d'),
                'email_daily',
                $snapshot['daily_count'],
                $snapshot['daily_limit'],
                EmailTemplateSlug::EmailUsageWarning,
                EmailTemplateSlug::EmailUsageLimitReached,
                [
                    'organization_name' => $organization->name,
                    'plan_name' => $subscription->plan->name,
                    'metric_label' => 'mail.metric.daily_platform_email_sends',
                    'usage_count' => number_format($snapshot['daily_count']),
                    'usage_limit' => number_format($snapshot['daily_limit']),
                    'period_label' => 'mail.metric.period_today',
                    'billing_url' => $this->billingUrl($organization),
                ],
            );
        }

        if ($snapshot['monthly_limit'] !== null && $snapshot['monthly_limit'] > 0) {
            $this->dispatchThresholdEmails(
                $organization,
                $subscription,
                $now->format('Y-m'),
                'email_monthly',
                $snapshot['monthly_count'],
                $snapshot['monthly_limit'],
                EmailTemplateSlug::EmailUsageWarning,
                EmailTemplateSlug::EmailUsageLimitReached,
                [
                    'organization_name' => $organization->name,
                    'plan_name' => $subscription->plan->name,
                    'metric_label' => 'mail.metric.monthly_platform_email_sends',
                    'usage_count' => number_format($snapshot['monthly_count']),
                    'usage_limit' => number_format($snapshot['monthly_limit']),
                    'period_label' => 'mail.metric.period_this_month',
                    'billing_url' => $this->billingUrl($organization),
                ],
            );
        }
    }

    private function checkMauThresholds(
        Organization $organization,
        OrganizationSubscription $subscription,
    ): void {
        /** @var UsageTracker $tracker */
        $tracker = app(UsageTracker::class);
        $mau = $tracker->monthlyActiveUsers($organization);
        $limit = (int) $subscription->plan->mau_limit;

        if ($limit <= 0) {
            return;
        }

        $periodKey = CarbonImmutable::now(config('billing.mau.timezone', 'UTC'))->format('Y-m');

        $this->dispatchThresholdEmails(
            $organization,
            $subscription,
            $periodKey,
            'mau',
            $mau,
            $limit,
            EmailTemplateSlug::MauWarning,
            EmailTemplateSlug::MauLimitReached,
            [
                'organization_name' => $organization->name,
                'plan_name' => $subscription->plan->name,
                'mau_count' => number_format($mau),
                'mau_limit' => number_format($limit),
                'billing_url' => $this->billingUrl($organization),
            ],
        );
    }

    /**
     * Send one email per crossed threshold (default 80 / 90 / 100), once per period key.
     *
     * @param  array<string, string>  $baseVariables
     */
    private function dispatchThresholdEmails(
        Organization $organization,
        OrganizationSubscription $subscription,
        string $periodKey,
        string $metric,
        int $count,
        int $limit,
        EmailTemplateSlug $warningSlug,
        EmailTemplateSlug $limitSlug,
        array $baseVariables,
    ): void {
        $utilization = ($count / $limit) * 100;

        foreach ($this->thresholds() as $threshold) {
            if ($utilization + 0.0001 < $threshold) {
                continue;
            }

            $slug = $threshold >= 100 ? $limitSlug : $warningSlug;
            $variables = array_merge($baseVariables, [
                'utilization_percent' => number_format($utilization, 1),
                'threshold_percent' => (string) (int) $threshold,
            ]);

            $this->sendUsageAlertOnce(
                $organization,
                $subscription,
                $periodKey,
                $metric.'_'.(int) $threshold,
                $slug,
                $variables,
            );
        }
    }

    /**
     * @return list<float>
     */
    private function thresholds(): array
    {
        $configured = config('billing.alerts.thresholds', [80, 90, 100]);

        if (! is_array($configured) || $configured === []) {
            return [80.0, 90.0, 100.0];
        }

        $thresholds = array_map(
            static fn (mixed $value): float => (float) $value,
            $configured,
        );

        sort($thresholds);

        return array_values(array_unique($thresholds));
    }
}
