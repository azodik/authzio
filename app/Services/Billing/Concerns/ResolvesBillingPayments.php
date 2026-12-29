<?php

namespace App\Services\Billing\Concerns;

use App\Models\Organization;
use App\Models\OrganizationSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use RuntimeException;

trait ResolvesBillingPayments
{
    /**
     * Find a hosted link that collects the upgrade difference (never a $0 card-only session).
     * Does not create a new dues session unless explicitly allowed — prevents double charges
     * when the user retries "Complete payment".
     *
     * @return array{checkout_url: string, session_id: string, payment_id: string|null}|null
     */
    private function resolveUpgradePayableLink(
        string $dodoSubscriptionId,
        ?string $paymentId,
        Organization $organization,
        bool $allowNewDuesSession = false,
    ): ?array {
        if ($paymentId !== null) {
            $fromPayment = $this->payableLinkFromPayment($paymentId);
            if ($fromPayment !== null) {
                return $fromPayment;
            }

            // Existing charge still open (processing / auth) — never start another.
            if ($this->paymentChargeStillOpen($paymentId)) {
                return null;
            }
        }

        if (! $allowNewDuesSession || ! $this->subscriptionIsOnHold($dodoSubscriptionId)) {
            return null;
        }

        $returnUrl = rtrim((string) config('app.url'), '/')
            .'/console/org/'.$organization->id.'/billing?checkout=pending';

        try {
            $session = $this->dodo->createPaymentMethodUpdateSession($dodoSubscriptionId, $returnUrl);
        } catch (RuntimeException) {
            return null;
        }

        $sessionPaymentId = $session['payment_id'];
        if (! is_string($sessionPaymentId) || $sessionPaymentId === '') {
            return null;
        }

        if (! $this->dodoPaymentHasPositiveAmount($sessionPaymentId)) {
            Log::warning('Dodo update-payment-method returned a zero-amount session; refusing redirect', [
                'subscription_id' => $dodoSubscriptionId,
                'payment_id' => $sessionPaymentId,
            ]);

            return null;
        }

        return [
            'checkout_url' => $session['payment_link'],
            'session_id' => $session['session_id'],
            'payment_id' => $sessionPaymentId,
        ];
    }

    /**
     * @return array{checkout_url: string, session_id: string, payment_id: string|null}|null
     */
    private function payableLinkFromPayment(string $paymentId): ?array
    {
        try {
            $payment = $this->dodo->getPayment($paymentId);
        } catch (RuntimeException) {
            return null;
        }

        if (! $this->paymentHasPositiveAmount($payment)) {
            return null;
        }

        $link = $payment['payment_link'] ?? $payment['checkout_url'] ?? $payment['url'] ?? null;
        if (! is_string($link) || $link === '' || ! str_starts_with($link, 'http')) {
            return null;
        }

        return [
            'checkout_url' => $link,
            'session_id' => $paymentId,
            'payment_id' => $paymentId,
        ];
    }

    private function subscriptionAlreadyOnPlan(string $dodoSubscriptionId, string $productId): bool
    {
        try {
            $remote = $this->dodo->getSubscription($dodoSubscriptionId);
        } catch (RuntimeException) {
            return false;
        }

        return ($remote['product_id'] ?? null) === $productId;
    }

    private function subscriptionIsOnHold(string $dodoSubscriptionId): bool
    {
        try {
            $remote = $this->dodo->getSubscription($dodoSubscriptionId);
        } catch (RuntimeException) {
            return false;
        }

        $status = $remote['status'] ?? null;

        return is_string($status) && strtolower($status) === 'on_hold';
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    private function paymentHasPositiveAmount(array $payment): bool
    {
        $amount = $payment['total_amount'] ?? $payment['settlement_amount'] ?? null;

        return is_numeric($amount) && (int) $amount > 0;
    }

    private function dodoPaymentHasPositiveAmount(string $paymentId): bool
    {
        try {
            $payment = $this->dodo->getPayment($paymentId);
        } catch (RuntimeException) {
            return false;
        }

        return $this->paymentHasPositiveAmount($payment);
    }

    private function dodoPaymentSucceeded(string $paymentId): bool
    {
        try {
            $payment = $this->dodo->getPayment($paymentId);
        } catch (RuntimeException) {
            return false;
        }

        $status = $payment['status'] ?? null;

        // Ignore $0 payment-method-only sessions — those are not upgrade charges.
        if (! $this->paymentHasPositiveAmount($payment)) {
            return false;
        }

        return is_string($status) && strtolower($status) === 'succeeded';
    }

    /**
     * True while a difference charge must not be replaced by another charge.
     */
    private function paymentChargeStillOpen(string $paymentId): bool
    {
        try {
            $payment = $this->dodo->getPayment($paymentId);
        } catch (RuntimeException) {
            return false;
        }

        if (! $this->paymentHasPositiveAmount($payment)) {
            return false;
        }

        $status = strtolower((string) ($payment['status'] ?? ''));

        return in_array($status, [
            'processing',
            'pending',
            'requires_customer_action',
            'succeeded',
        ], true);
    }

    private function isPreviousUpgradePaymentPendingError(RuntimeException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'still processing')
            || str_contains($message, 'previous_payment_pending')
            || str_contains($message, 'pending_plan_change');
    }

    private function hasPendingUpgradePayment(OrganizationSubscription $subscription): bool
    {
        $metadata = is_array($subscription->metadata) ? $subscription->metadata : [];

        return ($metadata['pending_plan_kind'] ?? null) === 'upgrade'
            && (bool) ($metadata['pending_requires_payment'] ?? false);
    }
}
