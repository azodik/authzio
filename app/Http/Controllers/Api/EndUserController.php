<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\OrgPermission;
use App\Enums\WebhookEvent;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Controller;
use App\Models\ApplicationUser;
use App\Models\MfaRecoveryCode;
use App\Models\OAuthAccessToken;
use App\Models\OAuthClient;
use App\Models\OAuthRefreshToken;
use App\Models\Organization;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Users\EndUserManager;
use App\Services\Webhooks\WebhookDispatcher;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Group('End users', description: 'Create, import, update, export, and manage application end-users.', weight: 90)]
class EndUserController extends Controller
{
    use AuthorizesOrganization;

    public function __construct(
        private readonly EndUserManager $users,
        private readonly AuditLogger $auditLogger,
        private readonly WebhookDispatcher $webhooks,
    ) {}

    /**
     * List end users.
     *
     * Returns end users who signed in through the organization applications, with
     * server-side search, application, verification, active-state, and pagination
     * filters.
     */
    public function index(Request $request, Organization $org_id): JsonResponse
    {
        return $this->listEndUsers($request, $org_id, null);
    }

    /**
     * List application end users.
     */
    public function indexInApplication(Request $request, Organization $org_id, OAuthClient $app_id): JsonResponse
    {
        return $this->listEndUsers($request, $org_id, $app_id);
    }

    private function listEndUsers(Request $request, Organization $org_id, ?OAuthClient $app_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersRead);
        $application = $this->resolveApplication($request, $organization, $app_id);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'verified' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $perPage = (int) ($filters['per_page'] ?? 25);
        $rows = $this->filteredUsersQuery($request, $organization, $application)
            ->paginate($perPage)
            ->withQueryString();

        $data = collect($rows->items())->map(fn (User $user): array => $this->presentUser($user))->values();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
                'per_page' => $rows->perPage(),
                'total' => $rows->total(),
                'from' => $rows->firstItem(),
                'to' => $rows->lastItem(),
            ],
            'links' => [
                'first' => $rows->url(1),
                'last' => $rows->url($rows->lastPage()),
                'prev' => $rows->previousPageUrl(),
                'next' => $rows->nextPageUrl(),
            ],
        ]);
    }

    /**
     * Get an end user.
     */
    public function show(Request $request, Organization $org_id, string $user_id): JsonResponse
    {
        return $this->showEndUser($request, $org_id, $user_id);
    }

    /**
     * Get an application end user.
     */
    public function showInApplication(Request $request, Organization $org_id, OAuthClient $app_id, string $user_id): JsonResponse
    {
        return $this->showEndUser($request, $org_id, $user_id, $app_id);
    }

    private function showEndUser(Request $request, Organization $org_id, string $user_id, ?OAuthClient $application = null): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersRead);
        $application = $this->resolveApplication($request, $organization, $application);
        $user = $this->findEndUser($organization, $user_id, $application);
        $user->load(['applicationUsers.oauthClient:id,name,application_type']);

        return response()->json(['data' => $this->presentUser($user)]);
    }

    /**
     * Create an end user.
     *
     * Creates (or links) a user for the selected application, optionally setting
     * a password that satisfies the application password policy. If no password
     * is supplied a secure random password is generated.
     */
    public function store(Request $request, Organization $org_id): JsonResponse
    {
        return $this->storeEndUser($request, $org_id, null);
    }

    /**
     * Create an end user for an application.
     */
    public function storeInApplication(Request $request, Organization $org_id, OAuthClient $app_id): JsonResponse
    {
        return $this->storeEndUser($request, $org_id, $app_id);
    }

    private function storeEndUser(Request $request, Organization $org_id, ?OAuthClient $app_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersWrite);
        $application = $this->resolveApplication($request, $organization, $app_id, required: true);

        $payload = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
            'email_verified' => ['nullable', 'boolean'],
        ]);

        $existing = User::query()
            ->where('email', strtolower(trim((string) $payload['email'])))
            ->first();

        if ($existing !== null) {
            $this->users->link($organization, $application, $existing);
            $existing->load(['applicationUsers.oauthClient:id,name,application_type']);
            $this->auditLogger->log(
                AuditAction::EndUserUpdated,
                $request->user(),
                $organization,
                User::class,
                (string) $existing->id,
                ['application_id' => $application->id, 'linked_existing' => true],
            );
            $this->webhooks->dispatch($organization, WebhookEvent::EndUserUpdated->value, [
                'user_id' => $existing->uuid,
                'email' => $existing->email,
                'application_id' => $application->id,
            ]);

            return response()->json([
                'data' => $this->presentUser($existing),
                'message' => __('Existing end user linked to the application.'),
            ]);
        }

        $user = $this->users->create($organization, $application, $payload);
        $user->load(['applicationUsers.oauthClient:id,name,application_type']);

        $this->auditLogger->log(
            AuditAction::EndUserCreated,
            $request->user(),
            $organization,
            User::class,
            (string) $user->id,
            ['application_id' => $application->id, 'email' => $user->email],
        );

        return response()->json([
            'data' => $this->presentUser($user),
            'message' => __('End user created.'),
        ], 201);
    }

    /**
     * Update an end user.
     *
     * Updates name, email, verification, or active state for an organization end user.
     */
    public function update(Request $request, Organization $org_id, string $user_id): JsonResponse
    {
        return $this->updateEndUser($request, $org_id, $user_id, null);
    }

    /**
     * Update an application end user.
     */
    public function updateInApplication(Request $request, Organization $org_id, OAuthClient $app_id, string $user_id): JsonResponse
    {
        return $this->updateEndUser($request, $org_id, $user_id, $app_id);
    }

    private function updateEndUser(Request $request, Organization $org_id, string $user_id, ?OAuthClient $app_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersWrite);
        $application = $this->resolveApplication($request, $organization, $app_id);
        $user = $this->findEndUser($organization, $user_id, $application);

        $payload = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'email_verified' => ['sometimes', 'boolean'],
        ]);

        $this->users->update($user, $payload);
        $user->load(['applicationUsers.oauthClient:id,name,application_type']);

        $this->auditLogger->log(
            AuditAction::EndUserUpdated,
            $request->user(),
            $organization,
            User::class,
            (string) $user->id,
            ['fields' => array_keys($payload), 'application_id' => $application?->id],
        );
        $this->webhooks->dispatch($organization, WebhookEvent::EndUserUpdated->value, [
            'user_id' => $user->uuid,
            'email' => $user->email,
            'application_id' => $application?->id,
        ]);

        return response()->json([
            'data' => $this->presentUser($user),
            'message' => __('End user updated.'),
        ]);
    }

    /**
     * Set an end-user password.
     *
     * Sets a new application-policy-compliant password and revokes active OAuth
     * tokens previously issued to that user for the application.
     */
    public function password(Request $request, Organization $org_id, string $user_id): JsonResponse
    {
        return $this->setEndUserPassword($request, $org_id, $user_id, null);
    }

    /**
     * Set an application end-user password.
     */
    public function passwordInApplication(Request $request, Organization $org_id, OAuthClient $app_id, string $user_id): JsonResponse
    {
        return $this->setEndUserPassword($request, $org_id, $user_id, $app_id);
    }

    private function setEndUserPassword(Request $request, Organization $org_id, string $user_id, ?OAuthClient $app_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersWrite);
        $application = $this->resolveApplication($request, $organization, $app_id);
        $user = $this->findEndUser($organization, $user_id, $application);

        $payload = $request->validate([
            'password' => ['required', 'string'],
        ]);

        $this->users->setPassword($organization, $user, $payload['password'], $application);

        $this->auditLogger->log(
            AuditAction::EndUserPasswordReset,
            $request->user(),
            $organization,
            User::class,
            (string) $user->id,
            ['application_id' => $application?->id],
        );

        return response()->json([
            'message' => __('End-user password updated. Existing sessions for this application were revoked.'),
        ]);
    }

    /**
     * Bulk assign, unassign, or create application users.
     *
     * Each operation is executed independently and returns per-row errors.
     */
    public function bulkInApplication(Request $request, Organization $org_id, OAuthClient $app_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersWrite);
        $application = $this->resolveApplication($request, $organization, $app_id, required: true);

        $validated = $request->validate([
            'operations' => ['required', 'array', 'min:1', 'max:1000'],
            'operations.*.action' => ['required', 'string', 'in:create,link,unlink'],
            'operations.*.email' => ['nullable', 'email', 'max:255'],
            'operations.*.name' => ['nullable', 'string', 'max:255'],
            'operations.*.user_id' => ['nullable'],
        ]);

        $report = ['created' => 0, 'linked' => 0, 'unlinked' => 0, 'failed' => 0, 'errors' => []];

        foreach ($validated['operations'] as $index => $operation) {
            $email = isset($operation['email']) ? strtolower(trim((string) $operation['email'])) : '';
            $identifier = $operation['user_id'] ?? null;

            try {
                $user = null;
                if ((is_string($identifier) || is_int($identifier)) && (string) $identifier !== '') {
                    $identifier = (string) $identifier;
                    $user = User::query()
                        ->when(Str::isUuid($identifier), fn (Builder $query) => $query->where('uuid', $identifier))
                        ->when(! Str::isUuid($identifier), fn (Builder $query) => $query->whereKey($identifier))
                        ->first();
                } elseif ($email !== '') {
                    $user = User::query()->where('email', $email)->first();
                }

                if ($operation['action'] === 'create') {
                    if ($email === '') {
                        throw ValidationException::withMessages(['email' => [__('Email is required.')]]);
                    }
                    if ($user !== null) {
                        $this->users->link($organization, $application, $user);
                        $report['linked']++;
                    } else {
                        $this->users->create($organization, $application, [
                            'name' => isset($operation['name']) && $operation['name'] !== '' ? (string) $operation['name'] : $email,
                            'email' => $email,
                        ]);
                        $report['created']++;
                    }
                } elseif ($operation['action'] === 'link') {
                    if ($user === null) {
                        throw ValidationException::withMessages(['user' => [__('User not found.')]]);
                    }
                    $this->users->link($organization, $application, $user);
                    $report['linked']++;
                } else {
                    if ($user === null) {
                        throw ValidationException::withMessages(['user' => [__('User not found.')]]);
                    }
                    $this->users->removeFromApplication($organization, $user, $application);
                    $report['unlinked']++;
                }
            } catch (\Throwable $exception) {
                $report['failed']++;
                $report['errors'][] = ['index' => $index, 'error' => $exception->getMessage()];
            }
        }

        $this->auditLogger->log(AuditAction::EndUserUpdated, $request->user(), $organization, OAuthClient::class, $application->id, [
            'application_id' => $application->id,
            'bulk_application_users' => $report,
        ]);

        return response()->json(['data' => $report, 'message' => __('Bulk application user operation completed.')]);
    }

    /**
     * Run a batch of end-user create, update, or delete operations.
     *
     * Each operation is executed independently; failures are reported per row
     * without aborting the rest of the batch.
     */
    public function bulk(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersWrite);

        $validated = $request->validate([
            'operations' => ['required', 'array', 'min:1', 'max:1000'],
            'operations.*.action' => ['required', 'string', 'in:create,update,delete'],
            'operations.*.data' => ['sometimes', 'array'],
            'operations.*.application_id' => ['nullable', 'uuid'],
        ]);

        $report = ['created' => 0, 'updated' => 0, 'deleted' => 0, 'failed' => 0, 'errors' => []];

        foreach ($validated['operations'] as $index => $operation) {
            $action = $operation['action'];
            $data = is_array($operation['data'] ?? null) ? $operation['data'] : [];
            $application = $this->resolveApplication(
                $request,
                $organization,
                isset($operation['application_id']) && is_string($operation['application_id'])
                    ? OAuthClient::query()->where('organization_id', $organization->id)->find($operation['application_id'])
                    : null,
            );

            try {
                if ($action === 'create') {
                    $application ??= $this->resolveApplication($request, $organization, null, required: true);
                    $payload = validator($data, [
                        'name' => ['required', 'string', 'max:255'],
                        'email' => ['required', 'email', 'max:255'],
                        'password' => ['nullable', 'string'],
                        'is_active' => ['nullable', 'boolean'],
                        'email_verified' => ['nullable', 'boolean'],
                    ])->validate();
                    $this->users->create($organization, $application, $payload);
                    $report['created']++;
                } elseif ($action === 'update') {
                    $userId = (string) ($data['user_id'] ?? $data['id'] ?? '');
                    $user = $this->findEndUser($organization, $userId, $application);
                    $payload = validator($data, [
                        'name' => ['sometimes', 'required', 'string', 'max:255'],
                        'email' => ['sometimes', 'required', 'email', 'max:255'],
                        'is_active' => ['sometimes', 'boolean'],
                        'email_verified' => ['sometimes', 'boolean'],
                    ])->validate();
                    $this->users->update($user, $payload);
                    $report['updated']++;
                } else {
                    $userId = (string) ($data['user_id'] ?? $data['id'] ?? '');
                    $user = $this->findEndUser($organization, $userId, $application);
                    $this->users->removeFromApplication($organization, $user, $application);
                    $report['deleted']++;
                }
            } catch (\Throwable $exception) {
                $report['failed']++;
                $report['errors'][] = ['index' => $index, 'error' => $exception->getMessage()];
            }
        }

        return response()->json(['data' => $report, 'message' => __('Bulk operation completed.')]);
    }

    /**
     * Suspend an end user.
     */
    public function suspend(Request $request, Organization $org_id, string $user_id): JsonResponse
    {
        return $this->setActiveState($request, $org_id, $user_id, false);
    }

    /**
     * Reactivate an end user.
     */
    public function reactivate(Request $request, Organization $org_id, string $user_id): JsonResponse
    {
        return $this->setActiveState($request, $org_id, $user_id, true);
    }

    private function setActiveState(Request $request, Organization $org_id, string $user_id, bool $active): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersWrite);
        $user = $this->findEndUser($organization, $user_id, null);
        $this->users->update($user, ['is_active' => $active]);
        $user->load(['applicationUsers.oauthClient:id,name,application_type']);

        $this->auditLogger->log(
            AuditAction::EndUserUpdated,
            $request->user(),
            $organization,
            User::class,
            (string) $user->id,
            ['fields' => ['is_active'], 'is_active' => $active],
        );
        $this->webhooks->dispatch($organization, WebhookEvent::EndUserUpdated->value, [
            'user_id' => $user->uuid,
            'email' => $user->email,
            'is_active' => $active,
        ]);

        return response()->json([
            'data' => $this->presentUser($user),
            'message' => $active ? __('End user reactivated.') : __('End user suspended.'),
        ]);
    }

    /**
     * List an end user's active browser sessions.
     */
    public function sessions(Request $request, Organization $org_id, string $user_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersRead);
        $user = $this->findEndUser($organization, $user_id, null);

        $sessions = Schema::hasTable('sessions')
            ? DB::table('sessions')
                ->where('user_id', $user->id)
                ->orderByDesc('last_activity')
                ->get()
                ->map(fn (object $session): array => [
                    'id' => hash('sha256', (string) $session->id),
                    'ip_address' => $session->ip_address,
                    'user_agent' => $session->user_agent,
                    'last_active_at' => now()->setTimestamp((int) $session->last_activity)->toIso8601String(),
                ])
                ->values()
                ->all()
            : [];

        return response()->json(['data' => $sessions]);
    }

    /**
     * Revoke one of an end user's browser sessions.
     */
    public function destroySession(Request $request, Organization $org_id, string $user_id, string $session_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersWrite);
        $user = $this->findEndUser($organization, $user_id, null);

        $target = Schema::hasTable('sessions')
            ? DB::table('sessions')->where('user_id', $user->id)->get(['id'])->first(
                fn (object $session): bool => hash_equals(hash('sha256', (string) $session->id), $session_id)
            )
            : null;

        abort_if($target === null, 404, __('Session not found.'));

        DB::table('sessions')->where('id', $target->id)->where('user_id', $user->id)->delete();
        $this->auditLogger->log(
            AuditAction::EndUserSessionRevoked,
            $request->user(),
            $organization,
            User::class,
            (string) $user->id,
            ['session' => substr($session_id, 0, 12)],
        );

        return response()->json(['message' => __('End-user session revoked.')]);
    }

    /**
     * Revoke all end-user sessions and OAuth tokens for this organization.
     */
    public function revokeSessions(Request $request, Organization $org_id, string $user_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersWrite);
        $user = $this->findEndUser($organization, $user_id, null);

        $accessIds = OAuthAccessToken::query()
            ->where('user_id', $user->id)
            ->whereHas('client', fn ($query) => $query->where('organization_id', $organization->id))
            ->pluck('id');

        if ($accessIds->isNotEmpty()) {
            OAuthAccessToken::query()->whereIn('id', $accessIds)->update(['revoked' => true]);
            OAuthRefreshToken::query()->whereIn('access_token_id', $accessIds)->update(['revoked' => true]);
        }

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $user->forceFill(['remember_token' => Str::random(60)])->save();

        $this->auditLogger->log(AuditAction::EndUserSessionsRevoked, $request->user(), $organization, User::class, (string) $user->id);

        return response()->json(['message' => __('End-user sessions revoked.')]);
    }

    /**
     * Reset an end user's MFA enrollment.
     */
    public function resetMfa(Request $request, Organization $org_id, string $user_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersWrite);
        $user = $this->findEndUser($organization, $user_id, null);

        $user->forceFill([
            'mfa_enabled' => false,
            'mfa_secret' => null,
            'mfa_confirmed_at' => null,
        ])->save();
        MfaRecoveryCode::query()->where('user_id', $user->id)->delete();

        $this->auditLogger->log(AuditAction::EndUserMfaReset, $request->user(), $organization, User::class, (string) $user->id);

        return response()->json(['message' => __('End-user MFA has been reset.')]);
    }

    /**
     * Download a CSV template for end-user import.
     */
    public function importSample(Request $request, Organization $org_id): StreamedResponse
    {
        $this->authorizeOrg($request, $org_id, OrgPermission::EndUsersRead);

        $applicationName = 'Internal App';
        $applicationId = $request->query('application_id');
        if (is_string($applicationId) && $applicationId !== '') {
            $application = OAuthClient::query()
                ->where('organization_id', $org_id->id)
                ->whereNull('revoked_at')
                ->find($applicationId);
            if ($application !== null) {
                $applicationName = $application->name;
            }
        }

        return response()->streamDownload(function () use ($applicationName): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['application', 'name', 'email', 'password', 'is_active', 'email_verified']);
            fputcsv($handle, [$applicationName, 'Ada Lovelace', 'ada@example.com', '', 'true', 'true']);
            fputcsv($handle, [$applicationName, 'Grace Hopper', 'grace@example.com', '', 'true', 'false']);
            fclose($handle);
        }, 'authzio-end-users-import-sample.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Import end users.
     *
     * Accepts a CSV file with application, name, email, password, is_active, and
     * email_verified columns or a JSON `users` array. The application column may
     * contain an application name or ID; rows without it use `application_id`.
     * Existing emails are updated and linked to the application; invalid rows are
     * reported without aborting the batch.
     */
    public function import(Request $request, Organization $org_id): JsonResponse
    {
        return $this->importEndUsers($request, $org_id, null);
    }

    /**
     * Import end users into an application.
     */
    public function importInApplication(Request $request, Organization $org_id, OAuthClient $app_id): JsonResponse
    {
        return $this->importEndUsers($request, $org_id, $app_id);
    }

    private function importEndUsers(Request $request, Organization $org_id, ?OAuthClient $app_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersWrite);
        $application = $this->resolveApplication($request, $organization, $app_id, required: false);

        if ($request->hasFile('file')) {
            $request->validate([
                'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            ]);
            /** @var UploadedFile $file */
            $file = $request->file('file');
            $rows = $this->parseCsv($file);
        } else {
            $request->validate([
                'users' => ['required', 'array', 'min:1', 'max:1000'],
                'users.*' => ['array'],
            ]);
            /** @var list<array<string, mixed>> $rows */
            $rows = array_values((array) $request->input('users', []));
        }

        if ($rows === []) {
            abort(422, __('Import contains no user rows.'));
        }
        if (count($rows) > 1000) {
            abort(422, __('Import is limited to 1000 rows per request.'));
        }

        $result = ['created' => 0, 'updated' => 0, 'failed' => 0, 'errors' => []];
        $grouped = [];

        foreach ($rows as $index => $row) {
            $applicationName = $row['application'] ?? $row['application_id'] ?? null;
            $rowApplication = is_string($applicationName) && trim($applicationName) !== ''
                ? $this->resolveImportApplication($organization, trim($applicationName))
                : $application;

            if ($rowApplication === null) {
                $result['failed']++;
                $result['errors'][] = [
                    'row' => $index + 1,
                    'email' => $row['email'] ?? null,
                    'errors' => [is_string($applicationName) && trim($applicationName) !== ''
                        ? __('Application not found: :application', ['application' => trim($applicationName)])
                        : __('Select an application or include an application column in the import file.')],
                ];

                continue;
            }

            $grouped[$rowApplication->id]['application'] = $rowApplication;
            $grouped[$rowApplication->id]['entries'][] = ['index' => $index + 1, 'row' => $row];
        }

        foreach ($grouped as $group) {
            $groupRows = array_map(static fn (array $entry): array => $entry['row'], $group['entries']);
            $part = $this->users->import($organization, $group['application'], $groupRows);
            $result['created'] += $part['created'];
            $result['updated'] += $part['updated'];
            $result['failed'] += $part['failed'];

            foreach ($part['errors'] as $error) {
                $original = $group['entries'][((int) $error['row']) - 1]['index'] ?? $error['row'];
                $result['errors'][] = [
                    'row' => $original,
                    'email' => $error['email'],
                    'errors' => $error['errors'],
                ];
            }
        }

        $result['errors'] = collect($result['errors'])->sortBy('row')->values()->all();

        $this->auditLogger->log(
            AuditAction::EndUserImported,
            $request->user(),
            $organization,
            Organization::class,
            (string) $organization->id,
            [
                'application_id' => $application?->id,
                'applications' => array_keys($grouped),
                'created' => $result['created'],
                'updated' => $result['updated'],
                'failed' => $result['failed'],
            ],
        );

        return response()->json([
            'data' => $result,
            'message' => __('Import completed.'),
        ]);
    }

    /**
     * Remove an end user from the application.
     *
     * Removes the application membership for the user without deleting the
     * underlying Authzio account.
     */
    public function destroy(Request $request, Organization $org_id, string $user_id): JsonResponse
    {
        return $this->removeEndUser($request, $org_id, $user_id, null);
    }

    /**
     * Remove an application end user.
     */
    public function destroyInApplication(Request $request, Organization $org_id, OAuthClient $app_id, string $user_id): JsonResponse
    {
        return $this->removeEndUser($request, $org_id, $user_id, $app_id);
    }

    private function removeEndUser(Request $request, Organization $org_id, string $user_id, ?OAuthClient $app_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersWrite);
        $application = $this->resolveApplication($request, $organization, $app_id);
        $user = $this->findEndUser($organization, $user_id, $application);

        $removed = $this->users->removeFromApplication($organization, $user, $application);

        $this->auditLogger->log(
            AuditAction::EndUserRemoved,
            $request->user(),
            $organization,
            User::class,
            (string) $user->id,
            ['application_id' => $application?->id, 'removed_links' => $removed],
        );
        $this->webhooks->dispatch($organization, WebhookEvent::EndUserDeleted->value, [
            'user_id' => $user->uuid,
            'email' => $user->email,
            'application_id' => $application?->id,
        ]);

        return response()->json(['message' => __('End user removed from the application.')]);
    }

    /**
     * Export end users.
     *
     * Downloads the filtered end-user list as CSV with application memberships,
     * verification state, active state, and activity timestamps.
     */
    public function export(Request $request, Organization $org_id): StreamedResponse|JsonResponse
    {
        return $this->exportEndUsers($request, $org_id, null);
    }

    /**
     * Export application end users.
     */
    public function exportInApplication(Request $request, Organization $org_id, OAuthClient $app_id): StreamedResponse|JsonResponse
    {
        return $this->exportEndUsers($request, $org_id, $app_id);
    }

    private function exportEndUsers(Request $request, Organization $org_id, ?OAuthClient $app_id): StreamedResponse|JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersRead);
        $application = $this->resolveApplication($request, $organization, $app_id);

        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'verified' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'format' => ['nullable', 'in:csv,json'],
        ]);

        $query = $this->filteredUsersQuery($request, $organization, $application)
            ->orderByDesc('last_login_at')
            ->orderBy('email');

        if ($request->query('format') === 'json') {
            $rows = $query->get()->map(fn (User $user): array => $this->presentUser($user))->values();

            return response()->json([
                'format' => 'authzio.end_users.export.v1',
                'exported_at' => now()->toIso8601String(),
                'data' => $rows,
            ], 200, [
                'Content-Disposition' => 'attachment; filename="end-users-'.$organization->slug.'-'.now()->format('Ymd-His').'.json"',
            ]);
        }

        $filename = 'end-users-'.$organization->slug.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query, $organization): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'id',
                'uuid',
                'name',
                'email',
                'email_verified',
                'is_active',
                'applications',
                'last_login_at',
                'last_seen_at',
                'created_at',
            ]);

            $query->chunk(500, function ($users) use ($handle, $organization): void {
                foreach ($users as $user) {
                    /** @var User $user */
                    $applications = $user->applicationUsers
                        ->where('organization_id', $organization->id)
                        ->map(fn (ApplicationUser $row): string => (string) ($row->oauthClient->name ?? $row->oauth_client_id))
                        ->unique()
                        ->implode('; ');

                    fputcsv($handle, [
                        $user->id,
                        $user->uuid,
                        $user->name,
                        $user->email,
                        (string) $user->email_verified_at,
                        $user->is_active ? 'yes' : 'no',
                        $applications,
                        (string) $user->last_login_at,
                        (string) $user->applicationUsers->max('last_seen_at'),
                        (string) $user->created_at,
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * @return Builder<User>
     */
    private function filteredUsersQuery(Request $request, Organization $organization, ?OAuthClient $application): Builder
    {
        $applicationId = $application !== null
            ? $application->id
            : $request->string('application_id')->toString();
        $search = trim($request->string('q')->toString());
        $like = '%'.mb_strtolower($search).'%';

        return User::query()
            ->whereHas('applicationUsers', function (Builder $query) use ($organization, $applicationId): void {
                $query->where('organization_id', $organization->id);
                if ($applicationId !== '') {
                    $query->where('oauth_client_id', $applicationId);
                }
            })
            ->with(['applicationUsers' => function ($query) use ($organization, $applicationId): void {
                $query->where('organization_id', $organization->id)
                    ->when($applicationId !== '', fn ($builder) => $builder->where('oauth_client_id', $applicationId))
                    ->with('oauthClient:id,name,application_type');
            }])
            ->when($search !== '', function (Builder $query) use ($like): void {
                $query->where(function (Builder $builder) use ($like): void {
                    $builder->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$like]);
                });
            })
            ->when($request->has('verified'), function (Builder $query) use ($request): void {
                if ($request->boolean('verified')) {
                    $query->whereNotNull('email_verified_at');
                } else {
                    $query->whereNull('email_verified_at');
                }
            })
            ->when($request->has('is_active'), function (Builder $query) use ($request): void {
                $query->where('is_active', $request->boolean('is_active'));
            })
            ->when($request->filled('date_from'), fn (Builder $query) => $query->whereDate('created_at', '>=', $request->string('date_from')->toString()))
            ->when($request->filled('date_to'), fn (Builder $query) => $query->whereDate('created_at', '<=', $request->string('date_to')->toString()));
    }

    private function resolveImportApplication(Organization $organization, string $value): ?OAuthClient
    {
        $application = OAuthClient::query()
            ->where('organization_id', $organization->id)
            ->whereNull('revoked_at')
            ->where(function (Builder $query) use ($value): void {
                $query->whereKey($value)
                    ->orWhereRaw('LOWER(name) = ?', [strtolower($value)]);
            })
            ->first();

        return $application;
    }

    private function resolveApplication(
        Request $request,
        Organization $organization,
        ?OAuthClient $appId,
        bool $required = false,
    ): ?OAuthClient {
        $application = $appId;

        if ($application === null) {
            $applicationId = $request->input('application_id');
            if (is_string($applicationId) && $applicationId !== '') {
                $application = OAuthClient::query()
                    ->where('organization_id', $organization->id)
                    ->whereNull('revoked_at')
                    ->find($applicationId);
                abort_if($application === null, 404, __('Application not found.'));
            }
        }

        if ($application !== null) {
            abort_unless(
                $application->organization_id === $organization->id && $application->revoked_at === null,
                404,
                __('Application not found.'),
            );
        }

        if ($required && $application === null) {
            abort(422, __('An application_id is required.'));
        }

        return $application;
    }

    private function findEndUser(Organization $organization, string $userId, ?OAuthClient $application): User
    {
        $user = User::query()
            ->whereHas('applicationUsers', function (Builder $query) use ($organization, $application): void {
                $query->where('organization_id', $organization->id)
                    ->when($application !== null, fn ($builder) => $builder->where('oauth_client_id', $application->id));
            })
            ->find($userId);

        abort_if($user === null, 404, __('End user not found.'));

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function presentUser(User $user): array
    {
        $applications = $user->relationLoaded('applicationUsers')
            ? $user->applicationUsers
                ->map(fn (ApplicationUser $row): array => [
                    'id' => $row->oauth_client_id,
                    'name' => $row->oauthClient?->name,
                    'application_type' => $row->oauthClient?->application_type,
                    'last_login_at' => $row->last_login_at,
                    'last_seen_at' => $row->last_seen_at,
                    'sign_in_count' => $row->sign_in_count,
                ])
                ->unique('id')
                ->values()
            : collect();

        $lastLogin = $user->relationLoaded('applicationUsers')
            ? $user->applicationUsers->max('last_login_at')
            : $user->last_login_at;
        $lastSeen = $user->relationLoaded('applicationUsers')
            ? $user->applicationUsers->max('last_seen_at')
            : null;

        return [
            'id' => $user->id,
            'uuid' => $user->uuid,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified_at' => $user->email_verified_at,
            'is_active' => $user->is_active,
            'preferred_locale' => $user->preferred_locale,
            'last_login_at' => $lastLogin,
            'last_seen_at' => $lastSeen,
            'created_at' => $user->created_at,
            'applications' => $applications,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function parseCsv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            abort(422, __('Could not read the uploaded CSV file.'));
        }

        $headers = fgetcsv($handle);
        if ($headers === false) {
            fclose($handle);
            abort(422, __('The CSV file is empty.'));
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]) ?? (string) $headers[0];
        $headers = array_map(static fn ($header): string => strtolower(trim((string) $header)), $headers);
        $rows = [];
        $line = 1;

        while (($values = fgetcsv($handle)) !== false) {
            $line++;
            if (count($values) === 1 && ($values[0] === null || trim((string) $values[0]) === '')) {
                continue;
            }

            if (count($rows) >= 1000) {
                fclose($handle);
                abort(422, __('Import is limited to 1000 rows per request.'));
            }

            $values = array_pad($values, count($headers), null);
            $row = [];
            foreach ($headers as $index => $header) {
                if ($header === '') {
                    continue;
                }
                $value = $values[$index] ?? null;
                $row[$header] = is_string($value) ? trim($value) : $value;
            }
            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }
}
