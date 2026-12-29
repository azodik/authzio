<?php

namespace App\Services\Billing\Concerns;

use App\Enums\EmailTemplateSlug;
use App\Enums\SubscriptionStatus;
use App\Models\BillingPlan;
use App\Models\Organization;
use App\Models\OrganizationSubscription;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

trait SendsBillingAlerts
{
    public function notifyPlanChange(
        Organization $organization,
        ?BillingPlan $previousPlan,
        BillingPlan $newPlan,
        SubscriptionStatus $status,
    ): void {
        if (! config('billing.enabled', true)) {
            return;
        }

        if ($status === SubscriptionStatus::Cancelled || $status === SubscriptionStatus::Expired) {
            $this->sendToBillingContacts($organization, EmailTemplateSlug::PlanCancelled, [
                'organization_name' => $organization->name,
                'plan_name' => $previousPlan?->name ?? $newPlan->name,
                'billing_url' => $this->billingUrl($organization),
            ]);

            return;
        }

        if ($previousPlan === null || $previousPlan->id === $newPlan->id) {
            if ($previousPlan === null && $newPlan->slug !== 'free') {
                $this->sendToBillingContacts($organization, EmailTemplateSlug::PlanUpgraded, [
                    'organization_name' => $organization->name,
                    'previous_plan_name' => 'Free',
                    'plan_name' => $newPlan->name,
                    'mau_limit' => number_format($newPlan->mau_limit),
                    'billing_url' => $this->billingUrl($organization),
                ]);
            }

            return;
        }

        $upgraded = $newPlan->mau_limit > $previousPlan->mau_limit
            || $newPlan->sort_order > $previousPlan->sort_order;

        $slug = $upgraded ? EmailTemplateSlug::PlanUpgraded : EmailTemplateSlug::PlanDowngraded;

        $this->sendToBillingContacts($organization, $slug, [
            'organization_name' => $organization->name,
            'previous_plan_name' => $previousPlan->name,
            'plan_name' => $newPlan->name,
            'mau_limit' => number_format($newPlan->mau_limit),
            'billing_url' => $this->billingUrl($organization),
        ]);
    }

    /**
     * @param  array<string, string>  $variables
     */
    private function sendUsageAlertOnce(
        Organization $organization,
        OrganizationSubscription $subscription,
        string $periodKey,
        string $kind,
        EmailTemplateSlug $slug,
        array $variables,
    ): void {
        $metadata = is_array($subscription->metadata) ? $subscription->metadata : [];
        $alerts = is_array($metadata['usage_alerts'] ?? null) ? $metadata['usage_alerts'] : [];
        $periodAlerts = is_array($alerts[$periodKey] ?? null) ? $alerts[$periodKey] : [];

        if (! empty($periodAlerts[$kind.'_sent_at'])) {
            return;
        }

        $this->sendToBillingContacts($organization, $slug, $variables);

        $periodAlerts[$kind.'_sent_at'] = now()->toIso8601String();
        $alerts[$periodKey] = $periodAlerts;
        $metadata['usage_alerts'] = $alerts;

        $subscription->forceFill(['metadata' => $metadata])->save();
    }

    /**
     * Authzio system / console emails (billing, invites to the console, etc.).
     * Always sent via the platform mailer — never the organization's BYO provider.
     *
     * @param  array<string, string>  $variables
     */
    private function sendToBillingContacts(
        Organization $organization,
        EmailTemplateSlug $slug,
        array $variables,
    ): void {
        $recipients = $this->recipients($organization);

        if ($recipients === []) {
            Log::info('Billing email skipped — no recipients', [
                'organization_id' => $organization->id,
                'slug' => $slug->value,
            ]);

            return;
        }

        foreach ($recipients as $email) {
            $this->mailer->sendPlatform($email, $slug, $variables);
        }
    }

    /**
     * @return list<string>
     */
    private function recipients(Organization $organization): array
    {
        $emails = [];

        if (filled($organization->billing_email)) {
            $emails[] = Str::lower((string) $organization->billing_email);
        }

        $memberEmails = $organization->members()
            ->where('status', 'active')
            ->whereHas('role', fn ($query) => $query->where('is_owner', true)->orWhere('slug', 'admin'))
            ->with('user')
            ->get()
            ->map(fn ($member) => $member->user?->email)
            ->filter(fn ($email) => is_string($email) && $email !== '')
            ->map(fn (string $email) => Str::lower($email))
            ->all();

        return array_values(array_unique([...$emails, ...$memberEmails]));
    }

    private function billingUrl(Organization $organization): string
    {
        return rtrim((string) config('app.url'), '/').'/console/org/'.$organization->id.'/billing';
    }
}
