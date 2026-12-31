<?php

namespace App\Services\Users;

use App\Enums\UsageEventType;
use App\Enums\WebhookEvent;
use App\Models\ApplicationUser;
use App\Models\OAuthAccessToken;
use App\Models\OAuthClient;
use App\Models\OAuthRefreshToken;
use App\Models\Organization;
use App\Models\User;
use App\Rules\NotCompromisedPassword;
use App\Services\Billing\UsageTracker;
use App\Services\Webhooks\WebhookDispatcher;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class EndUserManager
{
    public function __construct(
        private readonly UsageTracker $usageTracker,
        private readonly WebhookDispatcher $webhooks,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Organization $organization, OAuthClient $application, array $data): User
    {
        $this->validate($data, $application);

        $user = User::query()->create([
            'name' => trim((string) $data['name']),
            'email' => strtolower(trim((string) $data['email'])),
            'password' => isset($data['password']) && is_string($data['password']) && $data['password'] !== ''
                ? $data['password']
                : Str::password(32),
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            'email_verified_at' => ! empty($data['email_verified']) ? now() : null,
        ]);

        $this->link($organization, $application, $user);
        $this->usageTracker->record(
            $organization,
            UsageEventType::UserCreated,
            $user->uuid,
            $user,
            ['application_id' => $application->id],
        );
        $this->webhooks->dispatch($organization, WebhookEvent::EndUserCreated->value, [
            'user_id' => $user->uuid,
            'email' => $user->email,
            'name' => $user->name,
            'application_id' => $application->id,
        ]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): User
    {
        $validator = Validator::make($data, [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'is_active' => ['sometimes', 'boolean'],
            'email_verified' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        if (isset($data['name'])) {
            $user->name = trim((string) $data['name']);
        }

        if (isset($data['email'])) {
            $email = strtolower(trim((string) $data['email']));
            $emailChanged = $email !== $user->email;
            $user->email = $email;
            if ($emailChanged && ! array_key_exists('email_verified', $data)) {
                $user->email_verified_at = null;
            }
        }

        if (array_key_exists('is_active', $data)) {
            $user->is_active = (bool) $data['is_active'];
        }

        if (array_key_exists('email_verified', $data)) {
            $user->email_verified_at = $data['email_verified'] ? now() : null;
        }

        $user->save();

        return $user;
    }

    public function setPassword(
        Organization $organization,
        User $user,
        string $password,
        ?OAuthClient $application = null,
    ): void {
        $rules = ['password' => ['required', 'string', $this->passwordRule($application), new NotCompromisedPassword]];
        $validator = Validator::make(['password' => $password], $rules);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $user->forceFill([
            'password' => $password,
            'remember_token' => Str::random(60),
        ])->save();

        $clientIds = OAuthClient::query()
            ->where('organization_id', $organization->id)
            ->when($application !== null, fn ($query) => $query->whereKey($application->id))
            ->pluck('id');

        $accessIds = OAuthAccessToken::query()
            ->where('user_id', $user->id)
            ->whereIn('client_id', $clientIds)
            ->pluck('id');

        if ($accessIds->isNotEmpty()) {
            OAuthAccessToken::query()->whereIn('id', $accessIds)->update(['revoked' => true]);
            OAuthRefreshToken::query()->whereIn('access_token_id', $accessIds)->update(['revoked' => true]);
        }

        $this->webhooks->dispatch($organization, WebhookEvent::EndUserPasswordReset->value, [
            'user_id' => $user->uuid,
            'email' => $user->email,
            'application_id' => $application?->id,
        ]);
    }

    public function removeFromApplication(Organization $organization, User $user, ?OAuthClient $application = null): int
    {
        $query = ApplicationUser::query()
            ->where('organization_id', $organization->id)
            ->where('user_id', $user->id);

        if ($application !== null) {
            $query->where('oauth_client_id', $application->id);
        }

        return $query->delete();
    }

    /**
     * Import end users from normalized row data. Invalid rows are returned in
     * the errors list instead of aborting the whole batch.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array{created: int, updated: int, failed: int, errors: list<array{row: int, email: mixed, errors: list<string>}>}
     */
    public function import(Organization $organization, OAuthClient $application, array $rows): array
    {
        $result = ['created' => 0, 'updated' => 0, 'failed' => 0, 'errors' => []];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 1;
            $email = isset($row['email']) ? strtolower(trim((string) $row['email'])) : null;
            $existing = null;
            if (is_string($email) && $email !== '') {
                $existing = User::query()->where('email', $email)->first();
            }

            if ($existing === null) {
                try {
                    $this->create($organization, $application, $this->normalizeImportRow($row));
                    $result['created']++;
                } catch (ValidationException $exception) {
                    $result['failed']++;
                    $result['errors'][] = [
                        'row' => $rowNumber,
                        'email' => $email,
                        'errors' => collect($exception->errors())->flatten()->values()->all(),
                    ];
                }

                continue;
            }

            try {
                $normalizedRow = $this->normalizeImportRow($row);
                foreach (['name', 'email'] as $requiredField) {
                    if (! isset($normalizedRow[$requiredField]) || $normalizedRow[$requiredField] === '') {
                        unset($normalizedRow[$requiredField]);
                    }
                }
                $update = array_intersect_key(
                    $normalizedRow,
                    array_flip(['name', 'email', 'is_active', 'email_verified']),
                );

                if (isset($update['name']) || isset($update['email'])) {
                    $this->update($existing, $update);
                }

                if (isset($row['password']) && is_string($row['password']) && $row['password'] !== '') {
                    $this->setPassword($organization, $existing, $row['password'], $application);
                }

                $this->link($organization, $application, $existing);
                $result['updated']++;
            } catch (ValidationException $exception) {
                $result['failed']++;
                $result['errors'][] = [
                    'row' => $rowNumber,
                    'email' => $email,
                    'errors' => collect($exception->errors())->flatten()->values()->all(),
                ];
            }
        }

        return $result;
    }

    public function link(Organization $organization, OAuthClient $application, User $user): ApplicationUser
    {
        $now = now();

        return ApplicationUser::query()->firstOrCreate(
            [
                'organization_id' => $organization->id,
                'oauth_client_id' => $application->id,
                'user_id' => $user->id,
            ],
            [
                'first_seen_at' => $now,
                'last_seen_at' => $now,
                'last_login_at' => null,
                'sign_in_count' => 0,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function validate(array $data, OAuthClient $application): void
    {
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'string', $this->passwordRule($application), new NotCompromisedPassword],
            'is_active' => ['nullable', 'boolean'],
            'email_verified' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }

    public function passwordRule(?OAuthClient $application = null): Password
    {
        $policy = $application?->resolvedPasswordPolicy() ?? [
            'min_length' => (int) config('authzio.password.min_length', 12),
            'require_mixed_case' => (bool) config('authzio.password.require_mixed_case', true),
            'require_numbers' => (bool) config('authzio.password.require_numbers', true),
            'require_symbols' => (bool) config('authzio.password.require_symbols', true),
        ];

        $rule = Password::min(max(1, (int) $policy['min_length']));
        if ($policy['require_mixed_case']) {
            $rule->mixedCase();
        }
        if ($policy['require_numbers']) {
            $rule->numbers();
        }
        if ($policy['require_symbols']) {
            $rule->symbols();
        }

        return $rule;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalizeImportRow(array $row): array
    {
        /** @var array<string, mixed> $normalized */
        $normalized = [
            'name' => trim((string) ($row['name'] ?? '')),
            'email' => strtolower(trim((string) ($row['email'] ?? ''))),
        ];

        if (array_key_exists('password', $row) && is_string($row['password']) && $row['password'] !== '') {
            $normalized['password'] = $row['password'];
        }

        foreach (['is_active', 'email_verified'] as $boolean) {
            if (array_key_exists($boolean, $row) && $row[$boolean] !== '' && $row[$boolean] !== null) {
                $normalized[$boolean] = filter_var($row[$boolean], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
            }
        }

        return $normalized;
    }
}
