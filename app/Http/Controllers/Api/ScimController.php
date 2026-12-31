<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrgPermission;
use App\Enums\WebhookEvent;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Role;
use App\Models\User;
use App\Services\Webhooks\WebhookDispatcher;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

#[Group('SCIM', description: 'SCIM 2.0 user provisioning for organizations.', weight: 197)]
class ScimController extends Controller
{
    use AuthorizesOrganization;

    public function __construct(
        private readonly WebhookDispatcher $webhooks,
    ) {}

    private const USER_SCHEMA = 'urn:ietf:params:scim:schemas:core:2.0:User';

    private const LIST_SCHEMA = 'urn:ietf:params:scim:api:messages:2.0:ListResponse';

    private const GROUP_SCHEMA = 'urn:ietf:params:scim:schemas:core:2.0:Group';

    private const ERROR_SCHEMA = 'urn:ietf:params:scim:api:messages:2.0:Error';

    /**
     * List SCIM users.
     *
     * Supports SCIM startIndex, count, and simple userName / emails.value filters.
     */
    public function listUsers(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersRead);

        $startIndex = max(1, $request->integer('startIndex', 1));
        $count = min(100, max(1, $request->integer('count', 50)));

        $query = OrganizationMember::query()
            ->with(['user', 'role'])
            ->where('organization_id', $organization->id)
            ->whereHas('user');

        $filter = trim((string) $request->query('filter', ''));
        if ($filter !== '') {
            $email = $this->parseFilterValue($filter);
            if ($email !== null) {
                $query->whereHas('user', fn ($builder) => $builder->whereRaw('LOWER(email) = ?', [strtolower($email)]));
            }

            if (preg_match('/\bactive\s+eq\s+(true|false)\b/i', $filter, $matches) === 1) {
                $active = strtolower($matches[1]) === 'true';
                if ($active) {
                    $query->where('status', 'active')->whereHas('user', fn ($builder) => $builder->where('is_active', true));
                } else {
                    $query->where(function ($builder): void {
                        $builder->where('status', '!=', 'active')
                            ->orWhereHas('user', fn ($userQuery) => $userQuery->where('is_active', false));
                    });
                }
            }
        }

        $total = (clone $query)->count();
        $members = $query->orderBy('created_at')->offset($startIndex - 1)->limit($count)->get();

        return $this->scimJson([
            'schemas' => [self::LIST_SCHEMA],
            'totalResults' => $total,
            'startIndex' => $startIndex,
            'itemsPerPage' => $members->count(),
            'Resources' => $members->map(fn (OrganizationMember $member): array => $this->userResource($request, $organization, $member->user, $member))->values()->all(),
        ]);
    }

    /**
     * Get one SCIM user.
     */
    public function showUser(Request $request, Organization $org_id, string $scim_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersRead);

        $member = OrganizationMember::query()
            ->where('organization_id', $organization->id)
            ->whereHas('user', fn ($builder) => $builder->where('uuid', $scim_id))
            ->with(['user', 'role'])
            ->firstOrFail();

        return $this->scimJson($this->userResource($request, $organization, $member->user, $member));
    }

    /**
     * Provision a SCIM user.
     */
    public function createUser(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersWrite);

        $data = $this->validateUserPayload($request);
        $email = strtolower($data['email']);
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $email,
                'password' => Str::password(32),
                'email_verified_at' => now(),
                'is_active' => $data['active'],
            ]);
        } else {
            $user->fill([
                'name' => $data['name'],
                'is_active' => $data['active'],
            ])->save();
        }

        $member = OrganizationMember::query()->firstOrCreate(
            [
                'organization_id' => $organization->id,
                'user_id' => $user->id,
            ],
            [
                'role_id' => $this->defaultMemberRole($organization)->id,
                'status' => $data['active'] ? 'active' : 'suspended',
                'invited_at' => now(),
                'joined_at' => $data['active'] ? now() : null,
            ],
        );

        if ($member->status !== ($data['active'] ? 'active' : 'suspended')) {
            $member->update(['status' => $data['active'] ? 'active' : 'suspended']);
        }

        $this->webhooks->dispatch($organization, WebhookEvent::ScimUserCreated->value, ['user_id' => $user->uuid, 'email' => $user->email]);

        return $this->scimJson($this->userResource($request, $organization, $user, $member), 201)
            ->header('Location', url('/api/scim/v2/organizations/'.$organization->id.'/Users/'.$user->uuid));
    }

    /**
     * Update a SCIM user.
     */
    public function updateUser(Request $request, Organization $org_id, string $scim_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersWrite);

        $member = OrganizationMember::query()
            ->where('organization_id', $organization->id)
            ->whereHas('user', fn ($builder) => $builder->where('uuid', $scim_id))
            ->with('user')
            ->firstOrFail();

        if ($request->isMethod('patch')) {
            $data = $this->applyPatchOperations($request, $member->user);
        } else {
            $validated = $this->validateUserPayload($request);
            $data = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'active' => $validated['active'],
            ];
        }

        $member->user->fill(array_filter([
            'name' => $data['name'] ?? null,
            'email' => isset($data['email']) ? strtolower($data['email']) : null,
            'is_active' => $data['active'] ?? null,
        ], fn ($value) => $value !== null))->save();

        if (array_key_exists('active', $data)) {
            $member->update(['status' => $data['active'] ? 'active' : 'suspended']);
        }
        $this->webhooks->dispatch($organization, WebhookEvent::ScimUserUpdated->value, ['user_id' => $member->user->uuid]);

        return $this->scimJson($this->userResource($request, $organization, $member->user->fresh() ?? $member->user, $member));
    }

    /**
     * Remove a SCIM user from the organization.
     */
    public function deleteUser(Request $request, Organization $org_id, string $scim_id): Response
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EndUsersWrite);

        $member = OrganizationMember::query()
            ->where('organization_id', $organization->id)
            ->whereHas('user', fn ($builder) => $builder->where('uuid', $scim_id))
            ->firstOrFail();

        if ($member->role?->is_owner) {
            throw ValidationException::withMessages([
                'user' => ['The organization owner cannot be removed via SCIM.'],
            ]);
        }

        $uuid = $member->user->uuid;
        $member->delete();
        $this->webhooks->dispatch($organization, WebhookEvent::ScimUserDeleted->value, ['user_id' => $uuid]);

        return response('', 204);
    }

    /**
     * List SCIM groups mapped to organization roles.
     */
    public function listGroups(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::MembersRead);

        $roles = Role::query()
            ->where('organization_id', $organization->id)
            ->with(['members.user'])
            ->when(trim((string) $request->query('filter', '')) !== '', function ($query) use ($request): void {
                $filter = trim((string) $request->query('filter', ''));
                if (preg_match('/displayName\s+eq\s+"?([^"]+)"?/i', $filter, $matches) === 1) {
                    $query->whereRaw('LOWER(name) = ?', [strtolower(trim($matches[1]))]);
                }
            })
            ->orderBy('name')
            ->get();

        $resources = $roles->map(function (Role $role) use ($organization): array {
            return [
                'schemas' => ['urn:ietf:params:scim:schemas:core:2.0:Group'],
                'id' => $role->id,
                'displayName' => $role->name,
                'members' => $role->members->filter(fn ($member) => $member->user !== null)->map(fn ($member): array => [
                    'value' => $member->user->uuid,
                    'display' => $member->user->name,
                ])->values()->all(),
                'meta' => [
                    'resourceType' => 'Group',
                    'location' => url('/api/scim/v2/organizations/'.$organization->id.'/Groups/'.$role->id),
                ],
            ];
        })->all();

        return $this->scimJson([
            'schemas' => [self::LIST_SCHEMA],
            'totalResults' => count($resources),
            'startIndex' => 1,
            'itemsPerPage' => count($resources),
            'Resources' => $resources,
        ]);
    }

    /**
     * Get SCIM service provider configuration.
     */
    public function serviceProviderConfig(Request $request, Organization $org_id): JsonResponse
    {
        $this->authorizeOrg($request, $org_id, OrgPermission::EndUsersRead);

        return $this->scimJson([
            'schemas' => ['urn:ietf:params:scim:schemas:core:2.0:ServiceProviderConfig'],
            'patch' => ['supported' => true],
            'bulk' => ['supported' => true, 'maxOperations' => 100, 'maxPayloadSize' => 1048576],
            'filter' => ['supported' => true, 'maxResults' => 100],
            'changePassword' => ['supported' => false],
            'sort' => ['supported' => false],
            'etag' => ['supported' => false],
            'authenticationSchemes' => [
                ['type' => 'oauthbearertoken', 'name' => 'OAuth Bearer Token', 'description' => 'SCIM requests use the organization API token.'],
            ],
        ]);
    }

    /**
     * List SCIM resource types.
     */
    public function resourceTypes(Request $request, Organization $org_id): JsonResponse
    {
        $this->authorizeOrg($request, $org_id, OrgPermission::EndUsersRead);

        return $this->scimJson([
            'schemas' => [self::LIST_SCHEMA],
            'totalResults' => 2,
            'startIndex' => 1,
            'itemsPerPage' => 2,
            'Resources' => [
                [
                    'schemas' => ['urn:ietf:params:scim:schemas:core:2.0:ResourceType'],
                    'id' => 'User',
                    'name' => 'User',
                    'endpoint' => '/Users',
                    'schema' => self::USER_SCHEMA,
                    'meta' => ['location' => url('/api/scim/v2/organizations/'.$org_id->id.'/ResourceTypes/User'), 'resourceType' => 'ResourceType'],
                ],
                [
                    'schemas' => ['urn:ietf:params:scim:schemas:core:2.0:ResourceType'],
                    'id' => 'Group',
                    'name' => 'Group',
                    'endpoint' => '/Groups',
                    'schema' => self::GROUP_SCHEMA,
                    'meta' => ['location' => url('/api/scim/v2/organizations/'.$org_id->id.'/ResourceTypes/Group'), 'resourceType' => 'ResourceType'],
                ],
            ],
        ]);
    }

    /**
     * List SCIM schemas.
     */
    public function schemas(Request $request, Organization $org_id): JsonResponse
    {
        $this->authorizeOrg($request, $org_id, OrgPermission::EndUsersRead);

        return $this->scimJson([
            'schemas' => [self::LIST_SCHEMA],
            'totalResults' => 2,
            'startIndex' => 1,
            'itemsPerPage' => 2,
            'Resources' => [
                [
                    'schemas' => ['urn:ietf:params:scim:schemas:core:2.0:Schema'],
                    'id' => self::USER_SCHEMA,
                    'name' => 'User',
                    'description' => 'SCIM Core User',
                    'attributes' => [
                        ['name' => 'userName', 'type' => 'string', 'multiValued' => false, 'required' => true, 'uniqueness' => 'server'],
                        ['name' => 'name', 'type' => 'complex', 'multiValued' => false, 'required' => false],
                        ['name' => 'emails', 'type' => 'complex', 'multiValued' => true, 'required' => false],
                        ['name' => 'active', 'type' => 'boolean', 'multiValued' => false, 'required' => false],
                    ],
                    'meta' => ['resourceType' => 'Schema', 'location' => url('/api/scim/v2/organizations/'.$org_id->id.'/Schemas/'.rawurlencode(self::USER_SCHEMA))],
                ],
                [
                    'schemas' => ['urn:ietf:params:scim:schemas:core:2.0:Schema'],
                    'id' => self::GROUP_SCHEMA,
                    'name' => 'Group',
                    'description' => 'SCIM Core Group',
                    'attributes' => [
                        ['name' => 'displayName', 'type' => 'string', 'multiValued' => false, 'required' => true, 'uniqueness' => 'server'],
                        ['name' => 'members', 'type' => 'complex', 'multiValued' => true, 'required' => false],
                    ],
                    'meta' => ['resourceType' => 'Schema', 'location' => url('/api/scim/v2/organizations/'.$org_id->id.'/Schemas/'.rawurlencode(self::GROUP_SCHEMA))],
                ],
            ],
        ]);
    }

    /**
     * Get a SCIM group.
     */
    public function showGroup(Request $request, Organization $org_id, string $scim_id): JsonResponse
    {
        $this->authorizeOrg($request, $org_id, OrgPermission::MembersRead);
        $role = Role::query()->where('organization_id', $org_id->id)->with('members.user')->findOrFail($scim_id);

        return $this->scimJson($this->groupResource($org_id, $role));
    }

    /**
     * Create a SCIM group mapped to an organization role.
     */
    public function createGroup(Request $request, Organization $org_id): JsonResponse
    {
        $this->authorizeOrg($request, $org_id, OrgPermission::RolesWrite);
        $request->validate([
            'displayName' => ['required', 'string', 'max:120'],
            'members' => ['sometimes', 'array'],
            'members.*.value' => ['required', 'string', 'max:64'],
        ]);

        $name = trim((string) $request->input('displayName'));
        if (Role::query()->where('organization_id', $org_id->id)->whereRaw('LOWER(name) = ?', [strtolower($name)])->exists()) {
            return $this->scimError('uniqueness', 'A group with this displayName already exists.', 409);
        }

        $slug = Str::slug($name) ?: 'group';
        $base = $slug;
        $counter = 1;
        while (Role::query()->where('organization_id', $org_id->id)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$counter);
        }

        $role = Role::query()->create([
            'organization_id' => $org_id->id,
            'name' => $name,
            'slug' => $slug,
            'description' => 'SCIM managed group',
            'is_system' => false,
            'is_owner' => false,
        ]);

        $this->syncGroupMembers($org_id, $role, (array) $request->input('members', []));
        $this->webhooks->dispatch($org_id, WebhookEvent::ScimGroupCreated->value, ['group_id' => $role->id, 'displayName' => $role->name]);

        return $this->scimJson($this->groupResource($org_id, $role->fresh('members.user') ?? $role), 201)
            ->header('Location', url('/api/scim/v2/organizations/'.$org_id->id.'/Groups/'.$role->id));
    }

    /**
     * Update or patch a SCIM group.
     */
    public function updateGroup(Request $request, Organization $org_id, string $scim_id): JsonResponse
    {
        $this->authorizeOrg($request, $org_id, OrgPermission::RolesWrite);
        $role = Role::query()->where('organization_id', $org_id->id)->with('members.user')->findOrFail($scim_id);
        abort_if($role->is_owner, 400, __('The owner role cannot be modified via SCIM.'));

        if ($request->isMethod('patch')) {
            $operations = $request->input('Operations', $request->input('operations', []));
            if (! is_array($operations)) {
                return $this->scimError('invalidSyntax', 'Operations must be an array.', 400);
            }

            foreach ($operations as $operation) {
                if (! is_array($operation)) {
                    continue;
                }
                $path = strtolower((string) ($operation['path'] ?? ''));
                $value = $operation['value'] ?? null;
                $op = strtolower((string) ($operation['op'] ?? 'replace'));

                if ($path === 'displayname' && is_string($value)) {
                    $role->update(['name' => $value]);
                }

                if (str_starts_with($path, 'members')) {
                    if (is_string($value) || is_array($value)) {
                        $members = is_array($value) ? $value : [$value];
                        if (str_contains($path, '[') && preg_match('/\[value\s+eq\s+"([^"]+)"\]/i', $path, $matches) === 1) {
                            $members = [['value' => $matches[1]]];
                        }
                        $this->syncGroupMembers($org_id, $role, $members, $op === 'remove');
                    }
                }

                if ($path === '' && is_array($value)) {
                    if (isset($value['displayName']) && is_string($value['displayName'])) {
                        $role->update(['name' => $value['displayName']]);
                    }
                    if (isset($value['members']) && is_array($value['members'])) {
                        $this->syncGroupMembers($org_id, $role, $value['members'], $op === 'remove');
                    }
                }
            }
        } else {
            $request->validate([
                'displayName' => ['sometimes', 'string', 'max:120'],
                'members' => ['sometimes', 'array'],
                'members.*.value' => ['required', 'string', 'max:64'],
            ]);

            if ($request->filled('displayName')) {
                $role->update(['name' => (string) $request->input('displayName')]);
            }
            if ($request->exists('members')) {
                $this->setGroupMembers($org_id, $role, (array) $request->input('members', []));
            }
        }

        $this->webhooks->dispatch($org_id, WebhookEvent::ScimGroupUpdated->value, ['group_id' => $role->id, 'displayName' => $role->name]);

        return $this->scimJson($this->groupResource($org_id, $role->fresh('members.user') ?? $role));
    }

    /**
     * Delete a SCIM group.
     */
    public function deleteGroup(Request $request, Organization $org_id, string $scim_id): Response|JsonResponse
    {
        $this->authorizeOrg($request, $org_id, OrgPermission::RolesWrite);
        $role = Role::query()->where('organization_id', $org_id->id)->withCount('members')->findOrFail($scim_id);

        if ($role->is_system || $role->is_owner) {
            return $this->scimError('mutability', 'System groups cannot be deleted.', 400);
        }
        if (($role->members_count ?? 0) > 0) {
            return $this->scimError('mutability', 'Remove members before deleting this group.', 400);
        }

        $role->delete();
        $this->webhooks->dispatch($org_id, WebhookEvent::ScimGroupDeleted->value, ['group_id' => $role->id]);

        return response('', 204);
    }

    /**
     * Execute a SCIM bulk request.
     */
    public function bulk(Request $request, Organization $org_id): JsonResponse
    {
        $this->authorizeOrg($request, $org_id, OrgPermission::EndUsersWrite);
        $operations = $request->input('Operations', $request->input('operations', []));
        if (! is_array($operations) || $operations === [] || count($operations) > 100) {
            return $this->scimError('invalidSyntax', 'Operations must contain between 1 and 100 entries.', 400);
        }

        $results = [];
        foreach ($operations as $index => $operation) {
            if (! is_array($operation)) {
                $results[] = ['id' => (string) $index, 'status' => '400', 'response' => ['schemas' => [self::ERROR_SCHEMA], 'detail' => 'Invalid operation.', 'status' => '400']];

                continue;
            }

            $method = strtoupper((string) ($operation['method'] ?? ''));
            $path = (string) ($operation['path'] ?? '');
            $data = is_array($operation['data'] ?? null) ? $operation['data'] : [];

            try {
                $status = $this->applyBulkOperation($request, $org_id, $method, $path, $data);
                $results[] = ['id' => (string) $index, 'status' => (string) $status];
            } catch (ValidationException $exception) {
                $results[] = [
                    'id' => (string) $index,
                    'status' => '400',
                    'response' => [
                        'schemas' => [self::ERROR_SCHEMA],
                        'detail' => collect($exception->errors())->flatten()->first(),
                        'status' => '400',
                    ],
                ];
            } catch (\Throwable $exception) {
                $results[] = [
                    'id' => (string) $index,
                    'status' => '400',
                    'response' => ['schemas' => [self::ERROR_SCHEMA], 'detail' => $exception->getMessage(), 'status' => '400'],
                ];
            }
        }

        return $this->scimJson([
            'schemas' => ['urn:ietf:params:scim:api:messages:2.0:BulkResponse'],
            'Operations' => $results,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applyBulkOperation(Request $request, Organization $org, string $method, string $path, array $data): int
    {
        $base = '/api/scim/v2/organizations/'.$org->id;
        $path = str_starts_with($path, $base) ? substr($path, strlen($base)) : $path;
        $path = '/'.ltrim($path, '/');
        $userPermissions = [OrgPermission::EndUsersRead, OrgPermission::EndUsersWrite];

        if ($path === '/Users' && $method === 'POST') {
            $user = $this->bulkCreateUser($org, $data);

            return 201;
        }
        if (preg_match('#^/Users/([^/]+)$#', $path, $matches) === 1) {
            $member = OrganizationMember::query()->where('organization_id', $org->id)
                ->whereHas('user', fn ($query) => $query->where('uuid', $matches[1]))->with('user')->firstOrFail();
            if ($method === 'DELETE') {
                if ($member->role?->is_owner) {
                    throw ValidationException::withMessages(['user' => ['The owner cannot be removed.']]);
                }
                $member->delete();

                return 204;
            }
            if (in_array($method, ['PUT', 'PATCH'], true)) {
                $this->bulkUpdateUser($member, $method, $data);

                return 200;
            }
        }
        if ($path === '/Groups' && $method === 'POST') {
            $name = trim((string) ($data['displayName'] ?? ''));
            if ($name === '') {
                throw ValidationException::withMessages(['displayName' => ['displayName is required.']]);
            }
            $role = Role::query()->create([
                'organization_id' => $org->id,
                'name' => $name,
                'slug' => Str::slug($name) ?: 'group',
                'is_system' => false,
                'is_owner' => false,
            ]);
            $this->setGroupMembers($org, $role, (array) ($data['members'] ?? []));

            return 201;
        }
        if (preg_match('#^/Groups/([^/]+)$#', $path, $matches) === 1) {
            $role = Role::query()->where('organization_id', $org->id)->with('members.user')->findOrFail($matches[1]);
            if ($method === 'DELETE') {
                abort_if($role->is_system || $role->is_owner, 400, __('System groups cannot be deleted.'));
                abort_if($role->members()->exists(), 400, __('Remove members before deleting this group.'));
                $role->delete();

                return 204;
            }
            if (in_array($method, ['PUT', 'PATCH'], true)) {
                if (isset($data['displayName'])) {
                    $role->update(['name' => (string) $data['displayName']]);
                }
                if (isset($data['members'])) {
                    $this->setGroupMembers($org, $role, (array) $data['members']);
                }

                return 200;
            }
        }

        throw ValidationException::withMessages(['path' => ['Unsupported bulk operation.']]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function bulkCreateUser(Organization $org, array $data): User
    {
        $email = strtolower(trim((string) ($data['userName'] ?? '')));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['userName' => ['A valid userName is required.']]);
        }
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if ($user === null) {
            $user = User::query()->create([
                'name' => (string) ($data['name']['formatted'] ?? Str::before($email, '@')),
                'email' => $email,
                'password' => Str::password(32),
                'email_verified_at' => now(),
                'is_active' => (bool) ($data['active'] ?? true),
            ]);
        }
        OrganizationMember::query()->firstOrCreate(
            ['organization_id' => $org->id, 'user_id' => $user->id],
            ['role_id' => $this->defaultMemberRole($org)->id, 'status' => 'active', 'joined_at' => now()],
        );

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function bulkUpdateUser(OrganizationMember $member, string $method, array $data): void
    {
        $user = $member->user;
        if ($method === 'PUT') {
            if (isset($data['userName'])) {
                $user->email = strtolower((string) $data['userName']);
            }
            if (isset($data['name']['formatted'])) {
                $user->name = (string) $data['name']['formatted'];
            }
            if (isset($data['active'])) {
                $user->is_active = (bool) $data['active'];
                $member->status = $data['active'] ? 'active' : 'suspended';
            }
            $user->save();
            $member->save();

            return;
        }

        $operations = $data['Operations'] ?? $data['operations'] ?? [];
        foreach ((array) $operations as $operation) {
            $path = strtolower((string) ($operation['path'] ?? ''));
            $value = $operation['value'] ?? null;
            if ($path === 'active') {
                $user->is_active = (bool) $value;
                $member->status = $value ? 'active' : 'suspended';
            } elseif ($path === 'username' && is_string($value)) {
                $user->email = strtolower($value);
            } elseif ($path === 'name.formatted' && is_string($value)) {
                $user->name = $value;
            }
        }
        $user->save();
        $member->save();
    }

    /**
     * @param  array<int, mixed>  $members
     */
    private function syncGroupMembers(Organization $org, Role $role, array $members, bool $remove = false): void
    {
        $uuids = array_values(array_filter(array_map(static fn (mixed $member): ?string => is_array($member) && is_string($member['value'] ?? null) ? $member['value'] : (is_string($member) ? $member : null), $members)));

        foreach ($uuids as $uuid) {
            $member = OrganizationMember::query()
                ->where('organization_id', $org->id)
                ->whereHas('user', fn ($query) => $query->where('uuid', $uuid))
                ->first();
            if ($member === null) {
                continue;
            }

            if ($member->role?->is_owner) {
                continue;
            }

            if ($remove) {
                if ($member->role_id === $role->id) {
                    $member->update(['role_id' => $this->defaultMemberRole($org)->id]);
                }
            } else {
                $member->update(['role_id' => $role->id]);
            }
        }
    }

    /**
     * @param  array<int, mixed>  $members
     */
    private function setGroupMembers(Organization $org, Role $role, array $members): void
    {
        $targetUuids = array_values(array_filter(array_map(static fn (mixed $member): ?string => is_array($member) && is_string($member['value'] ?? null) ? $member['value'] : null, $members)));

        $existing = OrganizationMember::query()
            ->where('organization_id', $org->id)
            ->where('role_id', $role->id)
            ->with('user')
            ->get();

        foreach ($existing as $member) {
            if ($member->role?->is_owner) {
                continue;
            }
            if ($member->user === null || ! in_array($member->user->uuid, $targetUuids, true)) {
                $member->update(['role_id' => $this->defaultMemberRole($org)->id]);
            }
        }

        $this->syncGroupMembers($org, $role, $members);
    }

    /**
     * @return array<string, mixed>
     */
    private function groupResource(Organization $org, Role $role): array
    {
        $role->loadMissing('members.user');

        return [
            'schemas' => [self::GROUP_SCHEMA],
            'id' => $role->id,
            'displayName' => $role->name,
            'members' => $role->members->filter(fn ($member) => $member->user !== null)->map(fn ($member): array => [
                'value' => $member->user->uuid,
                'display' => $member->user->name,
            ])->values()->all(),
            'meta' => [
                'resourceType' => 'Group',
                'created' => $role->created_at?->toIso8601String(),
                'lastModified' => $role->updated_at?->toIso8601String(),
                'location' => url('/api/scim/v2/organizations/'.$org->id.'/Groups/'.$role->id),
            ],
        ];
    }

    private function scimError(string $scimType, string $detail, int $status): JsonResponse
    {
        return $this->scimJson([
            'schemas' => [self::ERROR_SCHEMA],
            'scimType' => $scimType,
            'detail' => $detail,
            'status' => (string) $status,
        ], $status);
    }

    /**
     * @return array{name: string, email: string, active: bool}
     */
    private function validateUserPayload(Request $request): array
    {
        $request->validate([
            'userName' => ['required', 'email', 'max:255'],
            'name.formatted' => ['nullable', 'string', 'max:255'],
            'name.givenName' => ['nullable', 'string', 'max:255'],
            'name.familyName' => ['nullable', 'string', 'max:255'],
            'emails' => ['nullable', 'array'],
            'emails.*.value' => ['nullable', 'email', 'max:255'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $name = trim((string) ($request->input('name.formatted')
            ?? trim((string) ($request->input('name.givenName', '')).' '.(string) ($request->input('name.familyName', '')))));
        if ($name === '') {
            $name = Str::before((string) $request->input('userName'), '@');
        }

        return [
            'name' => $name,
            'email' => (string) $request->input('userName'),
            'active' => $request->boolean('active', true),
        ];
    }

    /**
     * @return array{name?: string, email?: string, active?: bool}
     */
    private function applyPatchOperations(Request $request, User $user): array
    {
        $operations = $request->input('Operations', $request->input('operations', []));
        if (! is_array($operations)) {
            return [];
        }

        $data = [];
        foreach ($operations as $operation) {
            if (! is_array($operation)) {
                continue;
            }
            $path = strtolower((string) ($operation['path'] ?? ''));
            $value = $operation['value'] ?? null;

            if ($path === 'active' || ($path === '' && is_array($value) && array_key_exists('active', $value))) {
                $data['active'] = (bool) ($path === '' && is_array($value) ? $value['active'] : $value);
            }
            if ($path === 'name.formatted' && is_string($value)) {
                $data['name'] = $value;
            }
            if (($path === 'emails.value' || $path === 'username') && is_string($value)) {
                $data['email'] = $value;
            }
            if ($path === '' && is_array($value)) {
                if (isset($value['name']['formatted']) && is_string($value['name']['formatted'])) {
                    $data['name'] = $value['name']['formatted'];
                }
                if (isset($value['userName']) && is_string($value['userName'])) {
                    $data['email'] = $value['userName'];
                }
            }
        }

        if (isset($data['email']) && strtolower($data['email']) !== $user->email) {
            $taken = User::query()
                ->whereRaw('LOWER(email) = ?', [strtolower($data['email'])])
                ->whereKeyNot($user->id)
                ->exists();
            if ($taken) {
                throw ValidationException::withMessages(['userName' => ['That email is already in use.']]);
            }
        }

        return $data;
    }

    private function parseFilterValue(string $filter): ?string
    {
        if (preg_match('/(?:userName|emails\\.value)\\s+eq\\s+"?([^"]+)"?/i', $filter, $matches) === 1) {
            return trim($matches[1]);
        }

        return null;
    }

    private function defaultMemberRole(Organization $organization): Role
    {
        $role = Role::query()
            ->where('organization_id', $organization->id)
            ->where('slug', 'member')
            ->first();

        if ($role !== null) {
            return $role;
        }

        return Role::query()
            ->where('organization_id', $organization->id)
            ->where('is_owner', false)
            ->orderBy('created_at')
            ->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function userResource(Request $request, Organization $organization, User $user, ?OrganizationMember $member = null): array
    {
        return [
            'schemas' => [self::USER_SCHEMA],
            'id' => $user->uuid,
            'userName' => $user->email,
            'name' => [
                'formatted' => $user->name,
            ],
            'emails' => [
                [
                    'value' => $user->email,
                    'primary' => true,
                ],
            ],
            'active' => $member !== null ? $member->status === 'active' && $user->is_active : $user->is_active,
            'meta' => [
                'resourceType' => 'User',
                'created' => $user->created_at?->toIso8601String(),
                'lastModified' => $user->updated_at?->toIso8601String(),
                'location' => url('/api/scim/v2/organizations/'.$organization->id.'/Users/'.$user->uuid),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function scimJson(array $payload, int $status = 200): JsonResponse
    {
        return response()->json($payload, $status)
            ->header('Content-Type', 'application/scim+json');
    }
}
