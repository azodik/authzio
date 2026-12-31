<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\OrgPermission;
use App\Enums\WebhookEvent;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Controller;
use App\Jobs\DeliverWebhookJob;
use App\Models\Organization;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Services\AuditLogger;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

#[Group('Webhooks', description: 'Signed outbound webhook endpoints and delivery history.', weight: 195)]
class WebhookController extends Controller
{
    use AuthorizesOrganization;

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * List webhook endpoints.
     *
     * Returns the organization's outbound webhook subscriptions.
     */
    public function index(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);

        $webhooks = WebhookEndpoint::query()
            ->where('organization_id', $organization->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (WebhookEndpoint $webhook): array => $this->present($webhook));

        return response()->json([
            'data' => $webhooks,
            'available_events' => [...WebhookEvent::values(), '*'],
        ]);
    }

    /**
     * Create a webhook endpoint.
     *
     * Creates a signed outbound webhook endpoint and returns its signing secret once.
     */
    public function store(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);

        $data = $this->validatePayload($request);
        $secret = 'whsec_'.Str::random(48);

        $webhook = WebhookEndpoint::query()->create([
            'organization_id' => $organization->id,
            'url' => $data['url'],
            'description' => $data['description'] ?? null,
            'events' => $data['events'],
            'secret' => $secret,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLogger->log(
            AuditAction::WebhookCreated,
            $request->user(),
            $organization,
            WebhookEndpoint::class,
            $webhook->id,
            ['url' => $webhook->url, 'events' => $webhook->events],
        );

        return response()->json([
            'data' => $this->present($webhook),
            'secret' => $secret,
            'warning' => __('Copy the signing secret now. It will not be shown again.'),
        ], 201);
    }

    /**
     * Show a webhook endpoint.
     */
    public function show(Request $request, Organization $org_id, WebhookEndpoint $webhook): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);
        $this->assertWebhookInOrganization($webhook, $organization);

        return response()->json(['data' => $this->present($webhook)]);
    }

    /**
     * Update a webhook endpoint.
     */
    public function update(Request $request, Organization $org_id, WebhookEndpoint $webhook): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);
        $this->assertWebhookInOrganization($webhook, $organization);

        $data = $this->validatePayload($request, partial: true);
        if (array_key_exists('is_active', $data)) {
            $data['is_active'] = (bool) $data['is_active'];
        }

        $webhook->update($data);

        $this->auditLogger->log(
            AuditAction::WebhookUpdated,
            $request->user(),
            $organization,
            WebhookEndpoint::class,
            $webhook->id,
            ['url' => $webhook->url],
        );

        return response()->json(['data' => $this->present($webhook->fresh() ?? $webhook)]);
    }

    /**
     * Delete a webhook endpoint.
     */
    public function destroy(Request $request, Organization $org_id, WebhookEndpoint $webhook): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);
        $this->assertWebhookInOrganization($webhook, $organization);

        $webhook->delete();

        $this->auditLogger->log(
            AuditAction::WebhookDeleted,
            $request->user(),
            $organization,
            WebhookEndpoint::class,
            $webhook->id,
            ['url' => $webhook->url],
        );

        return response()->json(['message' => __('Webhook endpoint deleted.')]);
    }

    /**
     * Rotate a webhook signing secret.
     */
    public function rotateSecret(Request $request, Organization $org_id, WebhookEndpoint $webhook): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);
        $this->assertWebhookInOrganization($webhook, $organization);

        $secret = 'whsec_'.Str::random(48);
        $webhook->update(['secret' => $secret]);

        $this->auditLogger->log(
            AuditAction::WebhookUpdated,
            $request->user(),
            $organization,
            WebhookEndpoint::class,
            $webhook->id,
            ['secret_rotated' => true],
        );

        return response()->json([
            'secret' => $secret,
            'warning' => __('Copy the signing secret now. It will not be shown again.'),
        ]);
    }

    /**
     * List webhook deliveries.
     */
    public function deliveries(Request $request, Organization $org_id, WebhookEndpoint $webhook): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);
        $this->assertWebhookInOrganization($webhook, $organization);

        $deliveries = $webhook->deliveries()
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return response()->json([
            'data' => $deliveries->items(),
            'meta' => [
                'current_page' => $deliveries->currentPage(),
                'last_page' => $deliveries->lastPage(),
                'per_page' => $deliveries->perPage(),
                'total' => $deliveries->total(),
            ],
        ]);
    }

    /**
     * Retry a webhook delivery.
     */
    public function retryDelivery(Request $request, Organization $org_id, WebhookEndpoint $webhook, string $delivery_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);
        $this->assertWebhookInOrganization($webhook, $organization);

        $delivery = $webhook->deliveries()->whereKey($delivery_id)->firstOrFail();
        $delivery->update([
            'status' => 'pending',
            'next_retry_at' => null,
            'error' => null,
        ]);
        DeliverWebhookJob::dispatch($delivery->id);

        return response()->json([
            'data' => $delivery->fresh() ?? $delivery,
            'message' => __('Webhook delivery queued for retry.'),
        ], 202);
    }

    /**
     * Send a test webhook.
     */
    public function test(Request $request, Organization $org_id, WebhookEndpoint $webhook): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);
        $this->assertWebhookInOrganization($webhook, $organization);

        $delivery = WebhookDelivery::query()->create([
            'webhook_endpoint_id' => $webhook->id,
            'event' => WebhookEvent::WebhookTest->value,
            'payload' => [
                'message' => 'This is a test delivery from Authzio.',
                'organization_id' => $organization->id,
            ],
            'status' => 'pending',
        ]);

        DeliverWebhookJob::dispatch($delivery->id);

        return response()->json([
            'data' => $delivery,
            'message' => __('Test webhook queued.'),
        ], 202);
    }

    /**
     * @return array{url: string, events: list<string>, description?: string|null, is_active?: bool}
     */
    private function validatePayload(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        /** @var array{url: string, events: list<string>, description?: string|null, is_active?: bool} $data */
        $data = $request->validate([
            'url' => [$required, 'string', 'url:http,https', 'max:2048'],
            'description' => ['nullable', 'string', 'max:255'],
            'events' => [$required, 'array', 'min:1', 'max:50'],
            'events.*' => ['required', 'string', Rule::in([...WebhookEvent::values(), '*'])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return $data;
    }

    private function assertWebhookInOrganization(WebhookEndpoint $webhook, Organization $organization): void
    {
        abort_unless($webhook->organization_id === $organization->id, 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(WebhookEndpoint $webhook): array
    {
        return [
            'id' => $webhook->id,
            'url' => $webhook->url,
            'description' => $webhook->description,
            'events' => $webhook->events,
            'is_active' => $webhook->is_active,
            'last_success_at' => $webhook->last_success_at !== null
                ? Carbon::parse($webhook->last_success_at)->toIso8601String()
                : null,
            'failure_count' => $webhook->failure_count,
            'created_at' => $webhook->created_at !== null
                ? Carbon::parse($webhook->created_at)->toIso8601String()
                : null,
        ];
    }
}
