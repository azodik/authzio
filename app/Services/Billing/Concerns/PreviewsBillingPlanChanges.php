<?php

namespace App\Services\Billing\Concerns;

use App\Models\BillingPlan;
use App\Models\Organization;
use RuntimeException;

trait PreviewsBillingPlanChanges
{
    /**
     * Features / limits the org loses when moving from the current plan to Free.
     *
     * @return array{
     *     from_plan: string,
     *     to_plan: string,
     *     losses: list<string>,
     *     keeps_access_until_period_end: bool
     * }|null
     */
    public function downgradePreview(?BillingPlan $currentPlan): ?array
    {
        if ($currentPlan === null || $currentPlan->slug === 'free') {
            return null;
        }

        $free = BillingPlan::query()->where('slug', 'free')->first();
        if ($free === null) {
            return null;
        }

        $losses = [];

        if ($currentPlan->mau_limit > $free->mau_limit) {
            $losses[] = sprintf(
                'MAU limit drops from %s to %s',
                number_format($currentPlan->mau_limit),
                number_format($free->mau_limit),
            );
        }

        if ($currentPlan->application_limit === null && $free->application_limit !== null) {
            $losses[] = sprintf('Applications limited to %d (currently unlimited)', $free->application_limit);
        } elseif (
            $currentPlan->application_limit !== null
            && $free->application_limit !== null
            && $currentPlan->application_limit > $free->application_limit
        ) {
            $losses[] = sprintf(
                'Application limit drops from %d to %d',
                $currentPlan->application_limit,
                $free->application_limit,
            );
        }

        if ($currentPlan->allows_custom_domains && ! $free->allows_custom_domains) {
            $losses[] = 'Custom domains are disabled';
        }

        if ($currentPlan->allows_email_customization && ! $free->allows_email_customization) {
            $losses[] = 'Editable email templates are disabled';
        }

        if ($currentPlan->allows_custom_jwks && ! $free->allows_custom_jwks) {
            $losses[] = 'Custom JWKS / signing keys are disabled';
        }

        if ($currentPlan->allows_custom_email_provider && ! $free->allows_custom_email_provider) {
            $losses[] = 'Bring-your-own email provider is disabled';
        }

        if ($currentPlan->allows_sso && ! $free->allows_sso) {
            $losses[] = 'Enterprise OIDC SSO is disabled';
        }

        if ($free->email_daily_limit !== null && $currentPlan->email_daily_limit === null) {
            $losses[] = sprintf('Platform email sends capped at %s / day', number_format($free->email_daily_limit));
        }

        if ($free->email_monthly_limit !== null && $currentPlan->email_monthly_limit === null) {
            $losses[] = sprintf('Platform email sends capped at %s / month', number_format($free->email_monthly_limit));
        }

        return [
            'from_plan' => $currentPlan->name,
            'to_plan' => $free->name,
            'losses' => $losses,
            'keeps_access_until_period_end' => true,
        ];
    }

    /**
     * Preview a paid plan change (upgrade/downgrade) before the customer confirms.
     *
     * @return array{
     *     requires_checkout: bool,
     *     is_upgrade: bool,
     *     effective_at: 'immediately'|'next_billing_date'|null,
     *     from_plan: array{slug: string, name: string, price_cents_monthly: int},
     *     to_plan: array{slug: string, name: string, price_cents_monthly: int},
     *     immediate_charge_cents: int|null,
     *     currency: string,
     *     message: string
     * }
     */
    public function previewPlanChange(Organization $organization, BillingPlan $plan): array
    {
        $subscription = $this->ensureSubscription($organization)->load('plan');
        $previousPlan = $subscription->plan;

        if ($previousPlan === null) {
            throw new RuntimeException('No current plan found for this organization.');
        }

        if ($this->hasPendingUpgradePayment($subscription)) {
            throw new RuntimeException(
                'An upgrade payment is still processing. Wait for it to finish before changing plans.',
            );
        }

        if ($previousPlan->id === $plan->id && $plan->slug !== 'free') {
            throw new RuntimeException('You are already on the '.$plan->name.' plan.');
        }

        $from = [
            'slug' => $previousPlan->slug,
            'name' => $previousPlan->name,
            'price_cents_monthly' => $previousPlan->price_cents_monthly,
        ];
        $to = [
            'slug' => $plan->slug,
            'name' => $plan->name,
            'price_cents_monthly' => $plan->price_cents_monthly,
        ];

        if ($plan->slug === 'free') {
            return [
                'requires_checkout' => false,
                'is_upgrade' => false,
                'effective_at' => 'next_billing_date',
                'from_plan' => $from,
                'to_plan' => $to,
                'immediate_charge_cents' => 0,
                'currency' => $plan->currency ?: 'USD',
                'message' => 'Free starts at the end of the current billing period. No immediate charge.',
            ];
        }

        $canChangeExisting = filled($subscription->dodo_subscription_id)
            && $this->dodo->isConfigured()
            && $previousPlan->slug !== 'free'
            && filled($plan->dodo_product_id);

        if (! $canChangeExisting) {
            return [
                'requires_checkout' => true,
                'is_upgrade' => $plan->price_cents_monthly > $previousPlan->price_cents_monthly,
                'effective_at' => null,
                'from_plan' => $from,
                'to_plan' => $to,
                'immediate_charge_cents' => $plan->price_cents_monthly,
                'currency' => $plan->currency ?: 'USD',
                'message' => 'You will continue to hosted checkout to start this plan.',
            ];
        }

        $isUpgrade = $plan->price_cents_monthly > $previousPlan->price_cents_monthly;
        $effectiveAt = $isUpgrade ? 'immediately' : 'next_billing_date';
        $prorationMode = $isUpgrade ? 'difference_immediately' : 'full_immediately';
        $currency = $plan->currency ?: 'USD';
        $fallbackCents = max(0, $plan->price_cents_monthly - $previousPlan->price_cents_monthly);

        $immediateCents = $isUpgrade ? $fallbackCents : 0;
        $message = $isUpgrade
            ? sprintf(
                'You will be charged the difference now and move to %s immediately.',
                $plan->name,
            )
            : sprintf(
                '%s starts on your next billing date. You keep %s until then.',
                $plan->name,
                $previousPlan->name,
            );

        try {
            $preview = $this->dodo->previewChangePlan(
                (string) $subscription->dodo_subscription_id,
                (string) $plan->dodo_product_id,
                $prorationMode,
                1,
                $effectiveAt,
            );

            $summary = is_array($preview['immediate_charge'] ?? null)
                ? ($preview['immediate_charge']['summary'] ?? null)
                : null;

            if (is_array($summary)) {
                if (isset($summary['total_amount']) && is_numeric($summary['total_amount'])) {
                    $immediateCents = (int) $summary['total_amount'];
                }
                if (isset($summary['currency']) && is_string($summary['currency']) && $summary['currency'] !== '') {
                    $currency = $summary['currency'];
                }
            }
        } catch (RuntimeException) {
            // Fall back to local price difference so the confirm dialog still works.
        }

        return [
            'requires_checkout' => false,
            'is_upgrade' => $isUpgrade,
            'effective_at' => $effectiveAt,
            'from_plan' => $from,
            'to_plan' => $to,
            'immediate_charge_cents' => $immediateCents,
            'currency' => $currency,
            'message' => $message,
        ];
    }
}
