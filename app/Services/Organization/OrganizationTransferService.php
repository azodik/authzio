<?php

namespace App\Services\Organization;

use App\Enums\ApplicationType;
use App\Enums\DomainType;
use App\Models\ApplicationUser;
use App\Models\EmailTemplate;
use App\Models\OAuthClient;
use App\Models\Organization;
use App\Models\OrganizationDomain;
use App\Models\OrganizationEmailProvider;
use App\Models\OrganizationInvitation;
use App\Models\OrganizationMember;
use App\Models\OrganizationSocialProvider;
use App\Models\OrganizationSsoConnection;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ServiceAccount;
use App\Models\User;
use App\Models\WebhookEndpoint;
use App\Services\Auth\LoginMethods;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

class OrganizationTransferService
{
    /**
     * @return array<string, mixed>
     */
    public function export(Organization $organization): array
    {
        $rawSettings = $organization->getAttribute('settings');
        $settings = is_array($rawSettings) ? $rawSettings : [];
        unset($settings['dynamic_registration_token']);

        $roles = Role::query()
            ->where('organization_id', $organization->id)
            ->with('permissions:id,slug')
            ->orderBy('created_at')
            ->get()
            ->map(fn (Role $role): array => [
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
                'is_system' => $role->is_system,
                'is_owner' => $role->is_owner,
                'permissions' => $role->permissions->pluck('slug')->values()->all(),
            ])->all();

        $members = OrganizationMember::query()
            ->with(['user:id,name,email,is_active,email_verified_at', 'role:id,slug'])
            ->where('organization_id', $organization->id)
            ->get()
            ->filter(fn (OrganizationMember $member) => $member->user !== null)
            ->map(fn (OrganizationMember $member): array => [
                'email' => $member->user->email,
                'name' => $member->user->name,
                'role' => $member->role->slug ?? 'member',
                'status' => $member->status,
                'email_verified' => $member->user->email_verified_at !== null,
            ])->all();

        $invitations = OrganizationInvitation::query()
            ->with('role:id,slug')
            ->where('organization_id', $organization->id)
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->orderBy('email')
            ->get()
            ->map(function (OrganizationInvitation $invitation): array {
                return [
                    'email' => $invitation->email,
                    'role' => $invitation->role->slug,
                    'expires_at' => Carbon::parse((string) $invitation->getAttribute('expires_at'))->toIso8601String(),
                ];
            })->all();

        $applications = OAuthClient::query()
            ->where('organization_id', $organization->id)
            ->whereNull('revoked_at')
            ->orderBy('name')
            ->get()
            ->map(fn (OAuthClient $client): array => [
                'name' => $client->name,
                'description' => $client->description,
                'application_type' => ($appType = $client->getAttribute('application_type')) instanceof ApplicationType ? $appType->value : (string) $appType,
                'redirect_uris' => $client->redirect_uris ?? [],
                'post_logout_redirect_uris' => $client->post_logout_redirect_uris ?? [],
                'grant_types' => $client->grant_types ?? [],
                'allowed_scopes' => $client->allowed_scopes,
                'claims' => $client->claims,
                'backchannel_logout_uri' => $client->backchannel_logout_uri,
                'frontchannel_logout_uri' => $client->frontchannel_logout_uri,
                'dpop_required' => $client->dpop_required,
                'jwks' => $client->jwks,
                'is_confidential' => $client->is_confidential,
                'is_first_party' => $client->is_first_party,
                'require_consent' => $client->require_consent,
                'logo_url' => $client->logo_url,
                'primary_color' => $client->primary_color,
                'background_color' => $client->background_color,
                'login_background_image_url' => $client->login_background_image_url,
                'login_headline' => $client->login_headline,
                'login_description' => $client->login_description,
                'login_button_label' => $client->login_button_label,
                'show_signup_link' => $client->show_signup_link,
                'show_forgot_password_link' => $client->show_forgot_password_link,
                'default_locale' => $client->default_locale,
                'allow_locale_switch' => $client->allow_locale_switch,
                'allow_theme_switch' => $client->allow_theme_switch,
                'login_layout' => $client->login_layout,
                'login_theme' => $client->login_theme,
                'login_theme_preset' => $client->login_theme_preset,
                'login_theme_tokens' => $client->login_theme_tokens,
                'password_policy' => $client->password_policy,
                'security_policy' => $client->security_policy,
                'login_methods' => $client->login_methods,
                'terms_url' => $client->terms_url,
                'privacy_url' => $client->privacy_url,
                'require_legal_accept' => $client->require_legal_accept,
            ])->all();

        $applicationNames = OAuthClient::query()
            ->where('organization_id', $organization->id)
            ->pluck('name', 'id');

        $endUserIds = ApplicationUser::query()
            ->where('organization_id', $organization->id)
            ->distinct()
            ->pluck('user_id');

        $endUsers = User::query()
            ->whereIn('id', $endUserIds)
            ->orderBy('email')
            ->get()
            ->map(function (User $user) use ($organization, $applicationNames): array {
                $links = ApplicationUser::query()
                    ->where('organization_id', $organization->id)
                    ->where('user_id', $user->id)
                    ->pluck('oauth_client_id')
                    ->map(fn ($id) => $applicationNames[$id] ?? null)
                    ->filter()
                    ->values()
                    ->all();

                return [
                    'email' => $user->email,
                    'name' => $user->name,
                    'email_verified' => $user->email_verified_at !== null,
                    'is_active' => $user->is_active,
                    'preferred_locale' => $user->preferred_locale,
                    'applications' => $links,
                ];
            })->all();

        $connections = OrganizationSsoConnection::query()
            ->where('organization_id', $organization->id)
            ->orderBy('name')
            ->get()
            ->map(fn (OrganizationSsoConnection $connection): array => [
                'name' => $connection->name,
                'slug' => $connection->slug,
                'protocol' => $connection->protocol,
                'issuer' => $connection->issuer,
                'client_id' => $connection->client_id,
                'has_client_secret' => filled($connection->client_secret),
                'authorization_endpoint' => $connection->authorization_endpoint,
                'token_endpoint' => $connection->token_endpoint,
                'userinfo_endpoint' => $connection->userinfo_endpoint,
                'jwks_uri' => $connection->jwks_uri,
                'scopes' => $connection->scopes,
                'email_domains' => $connection->email_domains,
                'saml_entity_id' => $connection->saml_entity_id,
                'saml_sso_url' => $connection->saml_sso_url,
                'saml_slo_url' => $connection->saml_slo_url,
                'saml_metadata_url' => $connection->saml_metadata_url,
                'attribute_mappings' => $connection->attribute_mappings,
                'role_mappings' => $connection->role_mappings,
                'jit_enabled' => $connection->jit_enabled,
                'enabled' => $connection->enabled,
            ])->all();

        $socialProviders = OrganizationSocialProvider::query()
            ->where('organization_id', $organization->id)
            ->get()
            ->map(fn (OrganizationSocialProvider $provider): array => [
                'provider' => ($providerValue = $provider->getAttribute('provider')) instanceof \BackedEnum ? $providerValue->value : (string) $providerValue,
                'client_id' => $provider->client_id,
                'enabled' => $provider->enabled,
                'scopes' => $provider->scopes,
            ])->all();

        $emailProvider = OrganizationEmailProvider::query()
            ->where('organization_id', $organization->id)
            ->first();

        $templates = EmailTemplate::query()
            ->where('organization_id', $organization->id)
            ->orderBy('slug')
            ->get()
            ->map(fn (EmailTemplate $template): array => [
                'slug' => $template->slug,
                'name' => $template->name,
                'subject' => $template->subject,
                'body_html' => $template->body_html,
                'body_text' => $template->body_text,
                'is_active' => $template->is_active,
            ])->all();

        $webhooks = WebhookEndpoint::query()
            ->where('organization_id', $organization->id)
            ->orderBy('url')
            ->get()
            ->map(fn (WebhookEndpoint $webhook): array => [
                'url' => $webhook->url,
                'events' => $webhook->events,
                'description' => $webhook->description,
                'is_active' => $webhook->is_active,
            ])->all();

        $serviceAccounts = ServiceAccount::query()
            ->where('organization_id', $organization->id)
            ->orderBy('name')
            ->get()
            ->map(fn (ServiceAccount $account): array => [
                'name' => $account->name,
                'description' => $account->description,
                'is_active' => $account->is_active,
            ])->all();

        $domains = OrganizationDomain::query()
            ->where('organization_id', $organization->id)
            ->orderBy('host')
            ->get()
            ->map(fn (OrganizationDomain $domain): array => [
                'host' => $domain->host,
                'type' => ($domainValue = $domain->getAttribute('type')) instanceof DomainType ? $domainValue->value : (string) $domainValue,
                'is_primary' => $domain->is_primary,
                'verified' => $domain->verified_at !== null,
            ])->all();

        return [
            'format' => 'authzio.organization.export.v1',
            'exported_at' => now()->toIso8601String(),
            'organization' => [
                'name' => $organization->name,
                'slug' => $organization->slug,
                'subdomain' => $organization->subdomain,
                'primary_domain' => $organization->primary_domain,
                'billing_email' => $organization->billing_email,
                'settings' => $settings,
            ],
            'roles' => $roles,
            'members' => $members,
            'invitations' => $invitations,
            'applications' => $applications,
            'end_users' => $endUsers,
            'sso_connections' => $connections,
            'social_providers' => $socialProviders,
            'email_provider' => $emailProvider !== null ? [
                'driver' => ($driverValue = $emailProvider->getAttribute('driver')) instanceof \BackedEnum ? $driverValue->value : (string) $driverValue,
                'from_address' => $emailProvider->from_address,
                'from_name' => $emailProvider->from_name,
                'is_active' => $emailProvider->is_active,
                'requires_credentials' => true,
            ] : null,
            'email_templates' => $templates,
            'webhooks' => $webhooks,
            'domains' => $domains,
            'service_accounts' => $serviceAccounts,
            'secrets_excluded' => [
                'client_secrets', 'sso_client_secrets', 'social_client_secrets', 'email_credentials',
                'webhook_secrets', 'api_tokens', 'signing_private_keys', 'user_passwords',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function import(Organization $organization, array $payload, bool $dryRun = false): array
    {
        $report = [
            'dry_run' => $dryRun,
            'organization' => ['updated' => 0],
            'roles' => ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []],
            'members' => ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []],
            'invitations' => ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []],
            'applications' => ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []],
            'end_users' => ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []],
            'sso_connections' => ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []],
            'social_providers' => ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []],
            'email_provider' => ['updated' => 0, 'skipped' => 0, 'errors' => []],
            'email_templates' => ['created' => 0, 'updated' => 0, 'errors' => []],
            'webhooks' => ['created' => 0, 'updated' => 0, 'errors' => []],
            'domains' => ['created' => 0, 'updated' => 0, 'errors' => []],
            'service_accounts' => ['created' => 0, 'updated' => 0, 'errors' => []],
        ];

        DB::beginTransaction();

        try {
            $orgData = is_array($payload['organization'] ?? null) ? $payload['organization'] : [];
            $orgPayload = array_intersect_key($orgData, array_flip(['name', 'billing_email']));
            if ($orgPayload !== []) {
                $organization->update($orgPayload);
                $report['organization']['updated'] = 1;
            }

            $this->importRoles($organization, (array) ($payload['roles'] ?? []), $report);
            $roleMap = Role::query()->where('organization_id', $organization->id)->pluck('id', 'slug');
            $this->importMembers($organization, (array) ($payload['members'] ?? []), $roleMap, $report);
            $this->importInvitations($organization, (array) ($payload['invitations'] ?? []), $roleMap, $report);
            $applicationMap = $this->importApplications($organization, (array) ($payload['applications'] ?? []), $report);
            $this->importEndUsers($organization, (array) ($payload['end_users'] ?? []), $applicationMap, $report);
            $this->importSsoConnections($organization, (array) ($payload['sso_connections'] ?? []), $report);
            $this->importSocialProviders($organization, (array) ($payload['social_providers'] ?? []), $report);
            $this->importEmailProvider($organization, $payload['email_provider'] ?? null, $report);
            $this->importEmailTemplates($organization, (array) ($payload['email_templates'] ?? []), $report);
            $this->importWebhooks($organization, (array) ($payload['webhooks'] ?? []), $report);
            $this->importDomains($organization, (array) ($payload['domains'] ?? []), $report);
            $this->importServiceAccounts($organization, (array) ($payload['service_accounts'] ?? []), $report);

            if ($dryRun) {
                DB::rollBack();
            } else {
                DB::commit();
            }
        } catch (Throwable $exception) {
            DB::rollBack();
            throw $exception;
        }

        return $report;
    }

    /**
     * @param  array<int|string, mixed>  $roles
     * @param  array<string, mixed>  $report
     */
    private function importRoles(Organization $organization, array $roles, array &$report): void
    {
        foreach ($roles as $index => $data) {
            if (! is_array($data)) {
                continue;
            }
            $slug = trim((string) ($data['slug'] ?? ''));
            $name = trim((string) ($data['name'] ?? ''));
            if ($slug === '' && $name !== '') {
                $slug = Str::slug($name);
            }
            if ($slug === '' || $name === '') {
                $report['roles']['skipped']++;
                $report['roles']['errors'][] = ['index' => $index, 'error' => 'Role name and slug are required.'];

                continue;
            }

            $role = Role::query()->where('organization_id', $organization->id)->where('slug', $slug)->first();
            $permissions = Permission::query()->whereIn('slug', array_values(array_filter((array) ($data['permissions'] ?? []), 'is_string')))->pluck('id')->all();

            if ($role === null) {
                $role = Role::query()->create([
                    'organization_id' => $organization->id,
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $data['description'] ?? null,
                    'is_system' => (bool) ($data['is_system'] ?? false),
                    'is_owner' => (bool) ($data['is_owner'] ?? false),
                ]);
                $report['roles']['created']++;
            } else {
                if (! $role->is_owner) {
                    $role->update(['name' => $name, 'description' => $data['description'] ?? $role->description]);
                }
                $report['roles']['updated']++;
            }

            if (! $role->is_owner && array_key_exists('permissions', $data)) {
                $role->permissions()->sync($permissions);
            }
        }
    }

    /**
     * @param  array<int|string, mixed>  $members
     * @param  Collection<string, string>  $roleMap
     * @param  array<string, mixed>  $report
     */
    private function importMembers(Organization $organization, array $members, Collection $roleMap, array &$report): void
    {
        $defaultRoleId = $roleMap['member'] ?? Role::query()->where('organization_id', $organization->id)->where('is_owner', false)->value('id');

        foreach ($members as $index => $data) {
            if (! is_array($data)) {
                continue;
            }
            $email = strtolower(trim((string) ($data['email'] ?? '')));
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $report['members']['skipped']++;
                $report['members']['errors'][] = ['index' => $index, 'error' => 'A valid member email is required.'];

                continue;
            }

            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
            if ($user === null) {
                $user = User::query()->create([
                    'name' => trim((string) ($data['name'] ?? Str::before($email, '@'))),
                    'email' => $email,
                    'password' => Str::password(32),
                    'email_verified_at' => ! empty($data['email_verified']) ? now() : null,
                    'is_active' => true,
                ]);
            }

            $roleId = $roleMap[(string) ($data['role'] ?? 'member')] ?? $defaultRoleId;
            if ($roleId === null) {
                $report['members']['skipped']++;
                $report['members']['errors'][] = ['index' => $index, 'error' => 'No role is available for membership.'];

                continue;
            }

            $member = OrganizationMember::query()
                ->where('organization_id', $organization->id)
                ->where('user_id', $user->id)
                ->first();

            if ($member === null) {
                OrganizationMember::query()->create([
                    'organization_id' => $organization->id,
                    'user_id' => $user->id,
                    'role_id' => $roleId,
                    'status' => 'active',
                    'joined_at' => now(),
                ]);
                $report['members']['created']++;
            } else {
                if (! $member->role?->is_owner) {
                    $member->update(['role_id' => $roleId, 'status' => (string) ($data['status'] ?? $member->status)]);
                }
                $report['members']['updated']++;
            }
        }
    }

    /**
     * @param  array<int|string, mixed>  $invitations
     * @param  Collection<string, string>  $roleMap
     * @param  array<string, mixed>  $report
     */
    private function importInvitations(Organization $organization, array $invitations, Collection $roleMap, array &$report): void
    {
        foreach ($invitations as $index => $data) {
            if (! is_array($data)) {
                continue;
            }
            $email = strtolower(trim((string) ($data['email'] ?? '')));
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $report['invitations']['skipped']++;
                $report['invitations']['errors'][] = ['index' => $index, 'error' => 'A valid invitation email is required.'];

                continue;
            }

            $alreadyMember = OrganizationMember::query()
                ->where('organization_id', $organization->id)
                ->whereHas('user', fn ($query) => $query->whereRaw('LOWER(email) = ?', [$email]))
                ->exists();
            if ($alreadyMember) {
                $report['invitations']['skipped']++;

                continue;
            }

            $roleId = $roleMap[(string) ($data['role'] ?? 'member')] ?? $roleMap['member'] ?? null;
            if ($roleId === null) {
                $report['invitations']['skipped']++;
                $report['invitations']['errors'][] = ['index' => $index, 'error' => 'Invitation role was not found.'];

                continue;
            }

            $owner = OrganizationMember::query()
                ->where('organization_id', $organization->id)
                ->whereHas('role', fn ($query) => $query->where('is_owner', true))
                ->value('user_id');
            if ($owner === null) {
                $report['invitations']['skipped']++;
                $report['invitations']['errors'][] = ['index' => $index, 'error' => 'No organization owner is available to create the invitation.'];

                continue;
            }

            $invitation = OrganizationInvitation::query()
                ->where('organization_id', $organization->id)
                ->where('email', $email)
                ->first();

            OrganizationInvitation::query()->updateOrCreate(
                ['organization_id' => $organization->id, 'email' => $email],
                [
                    'invited_by' => $owner,
                    'role_id' => $roleId,
                    'token' => $invitation?->getRawOriginal('token') ?: Str::random(64),
                    'expires_at' => now()->addDays((int) config('authzio.invitations.expires_days', 7)),
                    'accepted_at' => null,
                    'revoked_at' => null,
                ],
            );
            $report['invitations'][$invitation === null ? 'created' : 'updated']++;
        }
    }

    /**
     * @param  array<int|string, mixed>  $applications
     * @param  array<string, mixed>  $report
     * @return array<string, OAuthClient>
     */
    private function importApplications(Organization $organization, array $applications, array &$report): array
    {
        $map = [];

        foreach ($applications as $index => $data) {
            if (! is_array($data)) {
                continue;
            }
            $name = trim((string) ($data['name'] ?? ''));
            if ($name === '') {
                $report['applications']['skipped']++;
                $report['applications']['errors'][] = ['index' => $index, 'error' => 'Application name is required.'];

                continue;
            }

            $type = ApplicationType::tryFrom((string) ($data['application_type'] ?? 'web')) ?? ApplicationType::Web;
            $isConfidential = (bool) ($data['is_confidential'] ?? $type->isConfidentialByDefault());
            $client = OAuthClient::query()->where('organization_id', $organization->id)->where('name', $name)->first();

            $fields = array_intersect_key($data, array_flip([
                'description', 'redirect_uris', 'post_logout_redirect_uris', 'grant_types', 'allowed_scopes',
                'claims', 'backchannel_logout_uri', 'frontchannel_logout_uri', 'dpop_required', 'jwks',
                'is_first_party', 'require_consent', 'logo_url', 'primary_color', 'background_color', 'login_background_image_url',
                'login_headline', 'login_description', 'login_button_label', 'show_signup_link',
                'show_forgot_password_link', 'default_locale', 'allow_locale_switch', 'allow_theme_switch', 'login_layout',
                'login_theme', 'login_theme_preset', 'login_theme_tokens', 'password_policy', 'security_policy', 'login_methods',
                'terms_url', 'privacy_url', 'require_legal_accept',
            ]));
            $fields['redirect_uris'] = is_array($fields['redirect_uris'] ?? null) ? $fields['redirect_uris'] : [];
            $fields['grant_types'] = is_array($fields['grant_types'] ?? null) && $fields['grant_types'] !== []
                ? $fields['grant_types']
                : $type->defaultGrantTypes();

            if ($client === null) {
                $client = OAuthClient::query()->create([
                    ...$fields,
                    'organization_id' => $organization->id,
                    'name' => $name,
                    'application_type' => $type,
                    'is_confidential' => $isConfidential,
                    'secret' => $isConfidential ? Hash::make(Str::random(64)) : null,
                    'login_methods' => is_array($fields['login_methods'] ?? null) ? $fields['login_methods'] : LoginMethods::defaults(),
                ]);
                $report['applications']['created']++;
            } else {
                $client->update($fields);
                $report['applications']['updated']++;
            }

            $map[$name] = $client;
        }

        return $map;
    }

    /**
     * @param  array<int|string, mixed>  $users
     * @param  array<string, OAuthClient>  $applicationMap
     * @param  array<string, mixed>  $report
     */
    private function importEndUsers(Organization $organization, array $users, array $applicationMap, array &$report): void
    {
        foreach ($users as $index => $data) {
            if (! is_array($data)) {
                continue;
            }
            $email = strtolower(trim((string) ($data['email'] ?? '')));
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $report['end_users']['skipped']++;
                $report['end_users']['errors'][] = ['index' => $index, 'error' => 'A valid end-user email is required.'];

                continue;
            }

            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
            if ($user === null) {
                $user = User::query()->create([
                    'name' => trim((string) ($data['name'] ?? Str::before($email, '@'))),
                    'email' => $email,
                    'password' => Str::password(32),
                    'email_verified_at' => ! empty($data['email_verified']) ? now() : null,
                    'is_active' => (bool) ($data['is_active'] ?? true),
                    'preferred_locale' => $data['preferred_locale'] ?? null,
                ]);
                $report['end_users']['created']++;
            } else {
                $user->fill(array_intersect_key($data, array_flip(['name', 'is_active', 'preferred_locale'])));
                if (array_key_exists('email_verified', $data)) {
                    $user->email_verified_at = $data['email_verified'] ? now() : null;
                }
                $user->save();
                $report['end_users']['updated']++;
            }

            foreach ((array) ($data['applications'] ?? []) as $applicationName) {
                $client = is_string($applicationName) ? ($applicationMap[$applicationName] ?? null) : null;
                if ($client === null) {
                    continue;
                }
                ApplicationUser::query()->firstOrCreate(
                    [
                        'organization_id' => $organization->id,
                        'oauth_client_id' => $client->id,
                        'user_id' => $user->id,
                    ],
                    [
                        'first_seen_at' => now(),
                        'last_seen_at' => now(),
                        'sign_in_count' => 1,
                    ],
                );
            }
        }
    }

    /**
     * @param  array<int|string, mixed>  $connections
     * @param  array<string, mixed>  $report
     */
    private function importSsoConnections(Organization $organization, array $connections, array &$report): void
    {
        foreach ($connections as $index => $data) {
            if (! is_array($data)) {
                continue;
            }
            $name = trim((string) ($data['name'] ?? ''));
            $slug = trim((string) ($data['slug'] ?? ''));
            if ($name === '' || $slug === '') {
                $report['sso_connections']['skipped']++;
                $report['sso_connections']['errors'][] = ['index' => $index, 'error' => 'SSO name and slug are required.'];

                continue;
            }

            $connection = OrganizationSsoConnection::query()
                ->where('organization_id', $organization->id)
                ->where('slug', $slug)
                ->first();

            $fields = array_intersect_key($data, array_flip([
                'protocol', 'issuer', 'client_id', 'authorization_endpoint', 'token_endpoint', 'userinfo_endpoint',
                'jwks_uri', 'scopes', 'email_domains', 'saml_entity_id', 'saml_sso_url', 'saml_slo_url',
                'saml_metadata_url', 'attribute_mappings', 'role_mappings', 'jit_enabled', 'enabled',
            ]));
            $fields['protocol'] = $fields['protocol'] ?? 'oidc';
            $fields['issuer'] = $fields['issuer'] ?? $fields['saml_entity_id'] ?? $name;
            $fields['client_id'] = $fields['client_id'] ?? $fields['saml_entity_id'] ?? $slug;

            if ($connection === null) {
                $fields['organization_id'] = $organization->id;
                $fields['name'] = $name;
                $fields['slug'] = $slug;
                $fields['client_secret'] = '';
                $fields['enabled'] = false;
                OrganizationSsoConnection::query()->create($fields);
                $report['sso_connections']['created']++;
                $report['sso_connections']['skipped']++;
                $report['sso_connections']['errors'][] = ['index' => $index, 'error' => 'Created disabled: configure the client secret before enabling.'];
            } else {
                $fields['name'] = $name;
                $connection->update($fields);
                $report['sso_connections']['updated']++;
            }
        }
    }

    /**
     * @param  array<int|string, mixed>  $providers
     * @param  array<string, mixed>  $report
     */
    private function importSocialProviders(Organization $organization, array $providers, array &$report): void
    {
        foreach ($providers as $index => $data) {
            if (! is_array($data)) {
                continue;
            }
            $providerName = (string) ($data['provider'] ?? '');
            if ($providerName === '') {
                $report['social_providers']['skipped']++;

                continue;
            }

            $existing = OrganizationSocialProvider::query()
                ->where('organization_id', $organization->id)
                ->where('provider', $providerName)
                ->first();

            if ($existing === null) {
                if (! isset($data['client_secret']) || ! is_string($data['client_secret']) || $data['client_secret'] === '') {
                    $report['social_providers']['skipped']++;
                    $report['social_providers']['errors'][] = ['index' => $index, 'error' => 'Social provider client_secret is required when creating a new provider.'];

                    continue;
                }
                OrganizationSocialProvider::query()->create([
                    'organization_id' => $organization->id,
                    'provider' => $providerName,
                    'client_id' => (string) ($data['client_id'] ?? ''),
                    'client_secret' => $data['client_secret'],
                    'enabled' => (bool) ($data['enabled'] ?? false),
                    'scopes' => $data['scopes'] ?? null,
                ]);
                $report['social_providers']['created']++;
            } else {
                $existing->update([
                    'client_id' => (string) ($data['client_id'] ?? $existing->client_id),
                    'enabled' => (bool) ($data['enabled'] ?? $existing->enabled),
                    'scopes' => $data['scopes'] ?? $existing->scopes,
                ]);
                $report['social_providers']['updated']++;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function importEmailProvider(Organization $organization, mixed $data, array &$report): void
    {
        if (! is_array($data)) {
            return;
        }

        $existing = OrganizationEmailProvider::query()->where('organization_id', $organization->id)->first();
        if ($existing === null) {
            $report['email_provider']['skipped'] = 1;
            $report['email_provider']['errors'][] = ['error' => 'Email provider credentials are excluded from exports; configure credentials after import.'];

            return;
        }

        $existing->update(array_intersect_key($data, array_flip(['from_address', 'from_name', 'is_active'])));
        $report['email_provider']['updated'] = 1;
    }

    /**
     * @param  array<int|string, mixed>  $templates
     * @param  array<string, mixed>  $report
     */
    private function importEmailTemplates(Organization $organization, array $templates, array &$report): void
    {
        foreach ($templates as $data) {
            if (! is_array($data)) {
                continue;
            }
            $slug = trim((string) ($data['slug'] ?? ''));
            if ($slug === '') {
                $report['email_templates']['errors'][] = ['error' => 'Email template slug is required.'];

                continue;
            }

            $template = EmailTemplate::query()->where('organization_id', $organization->id)->where('slug', $slug)->first();
            $fields = array_intersect_key($data, array_flip(['name', 'subject', 'body_html', 'body_text', 'is_active']));

            if ($template === null) {
                EmailTemplate::query()->create([
                    ...$fields,
                    'organization_id' => $organization->id,
                    'slug' => $slug,
                    'name' => (string) ($data['name'] ?? $slug),
                    'subject' => (string) ($data['subject'] ?? ''),
                    'body_html' => (string) ($data['body_html'] ?? ''),
                    'is_active' => (bool) ($data['is_active'] ?? true),
                ]);
                $report['email_templates']['created']++;
            } else {
                $template->update($fields);
                $report['email_templates']['updated']++;
            }
        }
    }

    /**
     * @param  array<int|string, mixed>  $webhooks
     * @param  array<string, mixed>  $report
     */
    private function importWebhooks(Organization $organization, array $webhooks, array &$report): void
    {
        foreach ($webhooks as $data) {
            if (! is_array($data)) {
                continue;
            }
            $url = trim((string) ($data['url'] ?? ''));
            if ($url === '') {
                $report['webhooks']['errors'][] = ['error' => 'Webhook URL is required.'];

                continue;
            }

            $webhook = WebhookEndpoint::query()->where('organization_id', $organization->id)->where('url', $url)->first();
            $fields = [
                'events' => is_array($data['events'] ?? null) ? $data['events'] : ['*'],
                'description' => $data['description'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ];

            if ($webhook === null) {
                WebhookEndpoint::query()->create([
                    ...$fields,
                    'organization_id' => $organization->id,
                    'url' => $url,
                    'secret' => Str::random(64),
                ]);
                $report['webhooks']['created']++;
            } else {
                $webhook->update($fields);
                $report['webhooks']['updated']++;
            }
        }
    }

    /**
     * @param  array<int|string, mixed>  $accounts
     * @param  array<string, mixed>  $report
     */
    private function importServiceAccounts(Organization $organization, array $accounts, array &$report): void
    {
        foreach ($accounts as $data) {
            if (! is_array($data)) {
                continue;
            }
            $name = trim((string) ($data['name'] ?? ''));
            if ($name === '') {
                $report['service_accounts']['errors'][] = ['error' => 'Service account name is required.'];

                continue;
            }

            $account = ServiceAccount::query()->where('organization_id', $organization->id)->where('name', $name)->first();
            if ($account === null) {
                ServiceAccount::query()->create([
                    'organization_id' => $organization->id,
                    'name' => $name,
                    'description' => $data['description'] ?? null,
                    'is_active' => (bool) ($data['is_active'] ?? true),
                ]);
                $report['service_accounts']['created']++;
            } else {
                $account->update([
                    'description' => $data['description'] ?? $account->description,
                    'is_active' => (bool) ($data['is_active'] ?? $account->is_active),
                ]);
                $report['service_accounts']['updated']++;
            }
        }
    }

    /**
     * @param  array<int|string, mixed>  $domains
     * @param  array<string, mixed>  $report
     */
    private function importDomains(Organization $organization, array $domains, array &$report): void
    {
        foreach ($domains as $data) {
            if (! is_array($data)) {
                continue;
            }
            $host = strtolower(trim((string) ($data['host'] ?? '')));
            if ($host === '') {
                $report['domains']['errors'][] = ['error' => 'Domain host is required.'];

                continue;
            }

            $domain = OrganizationDomain::query()->where('host', $host)->first();
            if ($domain !== null && $domain->organization_id !== $organization->id) {
                $report['domains']['errors'][] = ['host' => $host, 'error' => 'Domain belongs to another organization.'];

                continue;
            }

            $type = DomainType::tryFrom((string) ($data['type'] ?? '')) ?? DomainType::Custom;

            if ($domain === null) {
                OrganizationDomain::query()->create([
                    'organization_id' => $organization->id,
                    'host' => $host,
                    'type' => $type,
                    'is_primary' => (bool) ($data['is_primary'] ?? false),
                    'verification_token' => Str::random(32),
                ]);
                $report['domains']['created']++;
            } else {
                $domain->update(['is_primary' => (bool) ($data['is_primary'] ?? $domain->is_primary)]);
                $report['domains']['updated']++;
            }
        }
    }
}
