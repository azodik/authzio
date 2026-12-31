<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class AuditLogger
{
    public function __construct(
        private readonly Request $request,
    ) {}

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        AuditAction $action,
        ?User $actor = null,
        ?Organization $organization = null,
        ?string $resourceType = null,
        ?string $resourceId = null,
        array $metadata = [],
    ): AuditLog {
        $metadata = $this->withInitiator($metadata);

        return AuditLog::create([
            'organization_id' => $organization?->id,
            'actor_user_id' => $actor?->id,
            'action' => $action->value,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'ip_address' => $this->request->ip(),
            'user_agent' => $this->request->userAgent(),
            'metadata' => $metadata !== [] ? $metadata : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    private function withInitiator(array $metadata): array
    {
        $credential = $this->request->attributes->get('api_credential');
        if (is_array($credential)) {
            $metadata['initiator_type'] = match ($credential['kind'] ?? null) {
                'service_account' => 'service_account',
                'oauth_client' => 'oauth_client',
                default => 'api_credential',
            };
            $metadata['initiator_service_account_id'] = $credential['service_account_id'] ?? null;
            $metadata['initiator_oauth_client_id'] = $credential['client_id'] ?? null;
            $metadata['initiator_token_id'] = $credential['token_id'] ?? null;
            $metadata = array_filter(
                $metadata,
                static fn (mixed $value): bool => $value !== null,
            );
        } else {
            $accessToken = $this->request->user()?->currentAccessToken();
            if ($accessToken instanceof PersonalAccessToken) {
                $metadata['initiator_type'] = 'api_key';
                $metadata['initiator_api_key_id'] = $accessToken->getKey();
            } elseif ($this->request->user() !== null) {
                $metadata['initiator_type'] = 'user';
            }
        }

        $requestId = $this->request->attributes->get('authzio.request_id');
        if (! is_string($requestId) || $requestId === '') {
            $requestId = $this->request->header('X-Request-Id');
        }
        if (is_string($requestId) && $requestId !== '') {
            $metadata['request_id'] = $requestId;
        }

        return $metadata;
    }
}
