<?php

namespace App\Http\Middleware;

use App\Models\ApiRequestLog;
use App\Models\OAuthClient;
use App\Models\Organization;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class LogApiRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $this->requestId($request);
        $request->attributes->set('authzio.request_id', $requestId);
        $startedAt = hrtime(true);

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            try {
                $this->record($request, null, $requestId, $startedAt, $exception);
            } catch (Throwable) {
                // Request tracing must never break an API response.
            }

            throw $exception;
        }

        $response->headers->set('X-Request-Id', $requestId);

        try {
            $this->record($request, $response, $requestId, $startedAt);
        } catch (Throwable) {
            // Request tracing must never break an API response.
        }

        return $response;
    }

    private function requestId(Request $request): string
    {
        $incoming = trim((string) $request->header('X-Request-Id', ''));

        if ($incoming !== '' && preg_match('/^[A-Za-z0-9._-]{8,64}$/', $incoming) === 1) {
            return $incoming;
        }

        return (string) Str::uuid();
    }

    private function record(
        Request $request,
        ?Response $response,
        string $requestId,
        int $startedAt,
        ?Throwable $exception = null,
    ): void {
        $route = $request->route();
        $organization = $this->organization($request, $route?->parameter('org_id'));
        $application = $this->application($request, $route?->parameter('app_id'));
        if ($organization === null && $application !== null) {
            $organization = $application->organization;
        }
        $user = $request->user();
        $accessToken = $user?->currentAccessToken();
        $credential = $request->attributes->get('api_credential');
        $statusCode = $response?->getStatusCode() ?? $this->exceptionStatus($exception);

        $bytes = 0;
        if ($response !== null && ! $response instanceof StreamedResponse) {
            $content = $response->getContent();
            $bytes = is_string($content) ? strlen($content) : 0;
        }

        ApiRequestLog::query()->create([
            'organization_id' => $organization?->id,
            'oauth_client_id' => $application?->id,
            'user_id' => $user?->getKey(),
            'personal_access_token_id' => $accessToken instanceof PersonalAccessToken ? $accessToken->getKey() : null,
            'request_id' => $requestId,
            'method' => $request->method(),
            'path' => '/'.ltrim($request->path(), '/'),
            'route_name' => $route?->getName(),
            'status_code' => $statusCode,
            'latency_ms' => max(0, (int) round((hrtime(true) - $startedAt) / 1_000_000)),
            'response_bytes' => $bytes,
            'billable' => $organization !== null && $statusCode < 400,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
            'metadata' => $credential !== null
                ? array_filter([
                    'credential_kind' => $credential['kind'] ?? null,
                    'token_id' => $credential['token_id'] ?? null,
                    'service_account_id' => $credential['service_account_id'] ?? null,
                    'oauth_client_id' => $credential['client_id'] ?? null,
                ], fn ($value) => $value !== null)
                : ($accessToken instanceof PersonalAccessToken ? ['api_key_id' => $accessToken->getKey()] : null),
            'occurred_on' => now(config('billing.mau.timezone', 'UTC'))->toDateString(),
            'created_at' => now(),
        ]);
    }

    private function exceptionStatus(?Throwable $exception): int
    {
        if ($exception instanceof ValidationException) {
            return 422;
        }

        if ($exception instanceof AuthenticationException) {
            return 401;
        }

        if ($exception instanceof AuthorizationException) {
            return 403;
        }

        if ($exception instanceof ModelNotFoundException) {
            return 404;
        }

        if ($exception instanceof HttpExceptionInterface) {
            return $exception->getStatusCode();
        }

        return 500;
    }

    private function organization(Request $request, mixed $routeValue): ?Organization
    {
        if ($routeValue instanceof Organization) {
            return $routeValue;
        }

        $attribute = $request->attributes->get('authzio.organization_id');
        if (is_string($attribute) && $attribute !== '') {
            return Organization::query()->find($attribute);
        }

        $input = $request->input('organization_id');
        if (is_string($input) && $input !== '') {
            return Organization::query()->find($input);
        }

        $credential = $request->attributes->get('api_credential');
        if (is_array($credential) && is_string($credential['organization_id'] ?? null)) {
            return Organization::query()->find($credential['organization_id']);
        }

        $user = $request->user();
        $accessToken = $user?->currentAccessToken();
        if ($accessToken instanceof PersonalAccessToken) {
            foreach ($accessToken->abilities ?? [] as $ability) {
                if (is_string($ability) && str_starts_with($ability, 'api:org:')) {
                    return Organization::query()->find(substr($ability, strlen('api:org:')));
                }
            }
        }

        return null;
    }

    private function application(Request $request, mixed $routeValue): ?OAuthClient
    {
        if ($routeValue instanceof OAuthClient) {
            return $routeValue;
        }

        $attribute = $request->attributes->get('authzio.oauth_client_id');
        if (is_string($attribute) && $attribute !== '') {
            return OAuthClient::query()->find($attribute);
        }

        foreach (['application_id', 'client_id'] as $key) {
            $input = $request->input($key);
            if (is_string($input) && $input !== '') {
                return OAuthClient::query()->find($input);
            }
        }

        $accessToken = $request->user()?->currentAccessToken();
        if ($accessToken instanceof PersonalAccessToken) {
            foreach ($accessToken->abilities ?? [] as $ability) {
                if (is_string($ability) && str_starts_with($ability, 'api:app:')) {
                    return OAuthClient::query()->find(substr($ability, strlen('api:app:')));
                }
            }
        }

        return null;
    }
}
