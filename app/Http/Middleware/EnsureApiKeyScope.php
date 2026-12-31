<?php

namespace App\Http\Middleware;

use App\Models\OAuthClient;
use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiKeyScope
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $credential = $request->attributes->get('api_credential');
        if (is_array($credential)) {
            $routeOrganizationId = $this->routeModelId($request->route('org_id'));
            $inputOrganizationId = $request->input('organization_id');
            $organizationId = $routeOrganizationId ?? (is_string($inputOrganizationId) && $inputOrganizationId !== '' ? $inputOrganizationId : null);

            if ($organizationId === null || (string) ($credential['organization_id'] ?? '') !== $organizationId) {
                abort(403, __('This API credential is not allowed to access this organization.'));
            }

            return $next($request);
        }

        $user = $request->user();
        $accessToken = $user?->currentAccessToken();

        if (! $accessToken instanceof PersonalAccessToken || ! $accessToken->getKey()) {
            return $next($request);
        }

        $abilities = $accessToken->abilities ?? [];

        if (in_array('api:read', $abilities, true)
            && ! in_array('api:write', $abilities, true)
            && ! $request->isMethodSafe()) {
            abort(403, __('This API key is read-only.'));
        }

        $organizationId = $this->routeModelId($request->route('org_id'));
        $inputOrganizationId = $request->input('organization_id');

        if (is_string($inputOrganizationId) && $inputOrganizationId !== '' && $organizationId !== null && $inputOrganizationId !== $organizationId) {
            abort(403, __('This API key is not allowed to access this organization.'));
        }

        if ($organizationId === null) {
            $organizationId = is_string($inputOrganizationId) && $inputOrganizationId !== '' ? $inputOrganizationId : null;
        }

        if ($organizationId === null || ! in_array('api:org:'.$organizationId, $abilities, true)) {
            abort(403, __('This API key is not allowed to access this organization.'));
        }

        $applicationId = null;
        foreach ($abilities as $ability) {
            if (is_string($ability) && str_starts_with($ability, 'api:app:')) {
                $applicationId = substr($ability, strlen('api:app:'));
                break;
            }
        }

        if ($applicationId !== null) {
            $routeApplicationId = $this->routeModelId($request->route('app_id'));

            if ($routeApplicationId !== $applicationId) {
                abort(403, __('This API key can only manage its assigned application.'));
            }
        }

        return $next($request);
    }

    private function routeModelId(mixed $value): ?string
    {
        if ($value instanceof Organization || $value instanceof OAuthClient) {
            return (string) $value->getKey();
        }

        return is_string($value) || is_int($value) ? (string) $value : null;
    }
}
