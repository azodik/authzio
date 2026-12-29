<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrgPermission;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Concerns\HandlesDemoSoftMutations;
use App\Http\Controllers\Controller;
use App\Models\BillingPlan;
use App\Models\Organization;
use App\Services\Billing\BillingService;
use App\Services\Demo\DemoCapability;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

#[Group('Billing', description: 'Plans, checkout, subscription changes, and invoices.', weight: 180)]
class BillingController extends Controller
{
    use AuthorizesOrganization;
    use HandlesDemoSoftMutations;

    public function __construct(
        private readonly BillingService $billingService,
    ) {}

    /**
     * Get billing summary.
     *
     * Returns the organization current plan, subscription status, and monthly active user usage.
     */
    public function show(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::BillingRead);

        return response()->json([
            'organization' => $organization->only(['id', 'name', 'slug', 'billing_email']),
            'data' => $this->billingService->dashboard($organization),
        ]);
    }

    /**
     * Start a plan checkout.
     *
     * Starts a hosted checkout session for the selected plan.
     */
    public function checkout(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::BillingManage);

        $validated = $request->validate([
            'plan_slug' => ['required', 'string', 'exists:billing_plans,slug'],
        ]);

        $plan = BillingPlan::query()->where('slug', $validated['plan_slug'])->firstOrFail();

        if (! $plan->is_self_serve) {
            throw ValidationException::withMessages([
                'plan_slug' => [__('Contact sales for this plan.')],
            ]);
        }

        try {
            $session = $this->billingService->startCheckout($organization, $plan, $request->user());
        } catch (\RuntimeException $exception) {
            throw ValidationException::withMessages([
                'plan_slug' => [$exception->getMessage()],
            ]);
        }

        return response()->json([
            'checkout_url' => $session['checkout_url'],
            'session_id' => $session['session_id'],
            'mode' => $session['mode'] ?? 'checkout',
        ]);
    }

    /**
     * Preview a plan change.
     *
     * Returns a cost preview for upgrading, downgrading, or cancelling the current plan.
     */
    public function previewChange(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        // demo-soft:DemoCapability::BillingPreview
        if ($response = $this->demoSoftAck($request, DemoCapability::BillingPreview)) {
            return $response;
        }

        $this->authorizeOrg($request, $organization, OrgPermission::BillingManage);

        $validated = $request->validate([
            'plan_slug' => ['required', 'string', 'exists:billing_plans,slug'],
        ]);

        $plan = BillingPlan::query()->where('slug', $validated['plan_slug'])->firstOrFail();

        if (! $plan->is_self_serve) {
            throw ValidationException::withMessages([
                'plan_slug' => [__('Contact sales for this plan.')],
            ]);
        }

        try {
            $preview = $this->billingService->previewPlanChange($organization, $plan);
        } catch (\RuntimeException $exception) {
            throw ValidationException::withMessages([
                'plan_slug' => [$exception->getMessage()],
            ]);
        }

        return response()->json([
            'data' => $preview,
        ]);
    }

    /**
     * List invoices.
     *
     * Returns billing invoices for the organization.
     */
    public function invoices(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::BillingRead);

        try {
            $invoices = $this->billingService->listInvoices($organization);
        } catch (\RuntimeException $exception) {
            throw ValidationException::withMessages([
                'billing' => [$exception->getMessage()],
            ]);
        }

        return response()->json([
            'data' => $invoices,
        ]);
    }

    /**
     * Download an invoice.
     *
     * Returns the invoice PDF for the supplied payment ID.
     */
    public function downloadInvoice(Request $request, Organization $org_id, string $invoice_id): Response
    {
        $organization = $org_id;
        $paymentId = $invoice_id;
        $this->authorizeOrg($request, $organization, OrgPermission::BillingRead);

        try {
            $pdf = $this->billingService->downloadInvoice($organization, $paymentId);
        } catch (\RuntimeException $exception) {
            throw ValidationException::withMessages([
                'payment_id' => [$exception->getMessage()],
            ]);
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="invoice-'.$paymentId.'.pdf"',
        ]);
    }
}
