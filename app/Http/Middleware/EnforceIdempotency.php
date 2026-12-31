<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnforceIdempotency
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');
        if (! is_string($key) || trim($key) === '' || $request->isMethodSafe()) {
            return $next($request);
        }

        $key = trim($key);
        abort_if(strlen($key) > 191, 422, __('Idempotency-Key must be 191 characters or fewer.'));

        $organizationId = $this->routeOrganizationId($request);
        $path = '/'.ltrim($request->path(), '/');
        $hash = hash('sha256', $request->getContent().'|'.$request->getQueryString());
        $existing = DB::table('idempotency_keys')
            ->where('organization_id', $organizationId)
            ->where('key', $key)
            ->where('method', $request->method())
            ->where('path', $path)
            ->first();

        if ($existing !== null) {
            if (! hash_equals((string) $existing->request_hash, $hash)) {
                return response()->json([
                    'message' => __('This Idempotency-Key was already used with a different request payload.'),
                ], 409);
            }

            $headers = is_string($existing->response_headers) ? (json_decode($existing->response_headers, true) ?: []) : [];
            $headers['Idempotent-Replayed'] = 'true';

            return response((string) $existing->response_body, (int) ($existing->response_status ?? 200), $headers);
        }

        $response = $next($request);

        if ($response->isSuccessful() && ! $response instanceof StreamedResponse) {
            DB::table('idempotency_keys')->insert([
                'id' => (string) Str::uuid(),
                'organization_id' => $organizationId,
                'key' => $key,
                'method' => $request->method(),
                'path' => $path,
                'request_hash' => $hash,
                'response_status' => $response->getStatusCode(),
                'response_headers' => json_encode(['Content-Type' => $response->headers->get('Content-Type', 'application/json')]),
                'response_body' => $response->getContent(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $response;
    }

    private function routeOrganizationId(Request $request): ?string
    {
        $org = $request->route('org_id');
        if (is_object($org) && isset($org->id)) {
            return (string) $org->id;
        }

        if (is_string($org)) {
            return $org;
        }

        $input = $request->input('organization_id');

        return is_string($input) && $input !== '' ? $input : null;
    }
}
