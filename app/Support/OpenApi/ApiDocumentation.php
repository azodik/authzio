<?php

namespace App\Support\OpenApi;

use Dedoc\Scramble\Support\Generator\MediaType;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\RequestBodyObject;
use Dedoc\Scramble\Support\Generator\Combined\AnyOf;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\Generator\Types\BooleanType;
use Dedoc\Scramble\Support\Generator\Types\IntegerType;
use Dedoc\Scramble\Support\Generator\Types\MixedType;
use Dedoc\Scramble\Support\Generator\Types\NullType;
use Dedoc\Scramble\Support\Generator\Types\NumberType;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\Generator\Types\Type;
use Dedoc\Scramble\Support\Generator\Types\UnknownType;

class ApiDocumentation
{
    private const ORG_ID = '5f0d6a2e-8c3b-4c1d-9e6f-1a2b3c4d5e6f';

    private const ROLE_ID = '3f6c2a9d-8b1e-4f5a-9c7d-1a2b3c4d5e6f';

    private const CLIENT_ID = '9c1e7b3a-5d2f-4a90-b8c6-7e2f4a1b3c5d';

    public function __invoke(OpenApi $document): void
    {
        $requests = $this->requestExamples();
        $responses = $this->responseExamples();

        foreach ($document->paths as $path) {
            foreach ($path->operations as $operation) {
                $id = $operation->operationId;
                if (! is_string($id)) {
                    continue;
                }

                if (isset($requests[$id])) {
                    $this->setRequestExample($operation, $requests[$id]);
                }

                if (isset($responses[$id])) {
                    $this->setResponseExample($operation, $responses[$id]);
                }

                $this->fillResponseDescriptions($operation);
            }
        }
    }

    private function setRequestExample(Operation $operation, mixed $example): void
    {
        $body = $operation->requestBodyObject;
        if (! $body instanceof RequestBodyObject) {
            return;
        }

        foreach ($body->content as $mediaType => $content) {
            if ($content instanceof MediaType) {
                $content->setExample($example);
            } elseif ($content instanceof Schema || $content instanceof Reference) {
                $body->addContent($mediaType, new MediaType(schema: $content, example: $example));
            }
        }
    }

    private function setResponseExample(Operation $operation, mixed $example): void
    {
        foreach ($operation->responses ?? [] as $response) {
            if (! $response instanceof Response) {
                continue;
            }

            if (! in_array($response->code, [200, 201, 202], true)) {
                continue;
            }

            foreach ($response->content as $mediaType => $content) {
                if ($content instanceof MediaType) {
                    $content->setExample($example);
                    if ($content->schema instanceof Schema) {
                        $content->schema->type = $this->repairType($content->schema->type, $example);
                    }
                } elseif ($content instanceof Schema) {
                    $repaired = Schema::fromType($this->repairType($content->type, $example));
                    $response->addContent($mediaType, new MediaType(schema: $repaired, example: $example));
                } elseif ($content instanceof Reference) {
                    $response->addContent($mediaType, new MediaType(schema: $content, example: $example));
                }
            }
        }
    }

    private function repairType(Type $type, mixed $value): Type
    {
        if ($type instanceof AnyOf) {
            $items = array_values(array_filter(
                $type->items,
                fn (Type $item): bool => ! $this->isBareArray($item),
            ));

            if (count($items) === 1) {
                return $this->repairType($items[0], $value);
            }

            if (is_array($value) && ! array_is_list($value)) {
                foreach ($items as $item) {
                    if ($item instanceof ObjectType) {
                        return $this->repairType($item, $value);
                    }
                }
            }

            $type->setItems($items);

            return $type;
        }

        if (is_array($value) && ($type instanceof StringType || $type instanceof NullType || $type instanceof UnknownType || $type instanceof MixedType || $this->isBareArray($type))) {
            return $this->typeFromValue($value);
        }

        if ($type instanceof ObjectType && is_array($value) && ! array_is_list($value)) {
            foreach ($value as $key => $child) {
                if ($child === null) {
                    continue;
                }

                if (! $type->hasProperty($key)) {
                    $type->addProperty((string) $key, $this->typeFromValue($child));

                    continue;
                }

                $property = $type->getProperty($key);
                if ($property instanceof Type) {
                    $type->addProperty((string) $key, $this->repairType($property, $child));
                }
            }
        }

        return $type;
    }

    private function isBareArray(Type $type): bool
    {
        if (! $type instanceof ArrayType) {
            return false;
        }

        $serialized = $type->serializeAs31();

        return is_array($serialized)
            && ($serialized['type'] ?? null) === 'array'
            && ! array_key_exists('items', $serialized);
    }

    private function typeFromValue(mixed $value): Type
    {
        if (is_array($value)) {
            if ($value === []) {
                $array = new ArrayType;
                $array->setItems(new MixedType);

                return $array;
            }

            if (array_is_list($value)) {
                $array = new ArrayType;
                $array->setItems($this->typeFromValue($value[0]));

                return $array;
            }

            $object = new ObjectType;
            foreach ($value as $key => $child) {
                $object->addProperty((string) $key, $this->typeFromValue($child));
            }
            $object->setRequired(array_map('strval', array_keys($value)));

            return $object;
        }

        if (is_bool($value)) {
            return new BooleanType;
        }

        if (is_int($value)) {
            return new IntegerType;
        }

        if (is_float($value)) {
            return new NumberType;
        }

        if ($value === null) {
            return new NullType;
        }

        return new StringType;
    }

    private function fillResponseDescriptions(Operation $operation): void
    {
        $defaults = [
            200 => 'OK',
            201 => 'Created',
            202 => 'Accepted',
            204 => 'No content',
            400 => 'Bad request',
            401 => 'Unauthenticated',
            403 => 'Forbidden',
            404 => 'Not found',
            409 => 'Conflict',
            422 => 'Validation error',
            429 => 'Too many requests',
            500 => 'Server error',
        ];

        foreach ($operation->responses ?? [] as $response) {
            if ($response instanceof Response && trim($response->description) === '') {
                $response->setDescription($defaults[$response->code] ?? 'Response');
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function requestExamples(): array
    {
        return [
            'auth.register' => [
                'name' => 'Ada Lovelace',
                'email' => 'ada@example.com',
                'password' => 'CorrectHorseBattery1!',
                'password_confirmation' => 'CorrectHorseBattery1!',
                'accepted_terms' => true,
            ],
            'auth.login' => [
                'email' => 'ada@example.com',
                'password' => 'CorrectHorseBattery1!',
                'remember' => true,
            ],
            'auth.forgotPassword' => ['email' => 'ada@example.com'],
            'auth.resetPassword' => [
                'token' => 'a1b2c3d4e5f6',
                'email' => 'ada@example.com',
                'password' => 'NewSecurePassword1!',
                'password_confirmation' => 'NewSecurePassword1!',
            ],
            'auth.verifyEmail' => ['code' => '123456'],
            'auth.updatePreferences' => ['preferred_locale' => 'en', 'theme' => 'system'],
            'mfa.challenge' => ['code' => '123456'],
            'mfa.confirmSetup' => ['code' => '123456'],
            'mfa.disable' => ['code' => '123456'],
            'mfa.regenerateRecoveryCodes' => ['code' => '123456'],
            'organizations.store' => [
                'name' => 'Acme Inc.',
                'slug' => 'acme',
                'billing_email' => 'billing@acme.test',
            ],
            'applications.store' => [
                'name' => 'Acme Dashboard',
                'application_type' => 'web',
                'description' => 'Customer portal',
                'redirect_uris' => ['https://app.acme.test/auth/callback'],
                'grant_types' => ['authorization_code', 'refresh_token'],
                'is_confidential' => true,
                'is_first_party' => true,
            ],
            'applications.update' => [
                'name' => 'Acme Dashboard',
                'description' => 'Customer portal',
                'redirect_uris' => ['https://app.acme.test/auth/callback'],
                'primary_color' => '#0F766E',
                'background_color' => '#F4F7F6',
                'login_headline' => 'Welcome back',
                'login_description' => 'Sign in to continue to Acme.',
                'login_button_label' => 'Continue',
                'show_signup_link' => true,
                'show_forgot_password_link' => true,
                'default_locale' => 'en',
                'allow_locale_switch' => true,
                'login_layout' => 'centered',
                'login_theme' => 'light',
                'password_policy' => [
                    'min_length' => 12,
                    'require_mixed_case' => true,
                    'require_numbers' => true,
                    'require_symbols' => true,
                ],
                'security_policy' => [
                    'mfa_required' => false,
                    'session_lifetime_minutes' => 120,
                    'single_device' => false,
                ],
                'login_methods' => [
                    'password' => true,
                    'passkey' => true,
                    'email_otp' => true,
                ],
                'terms_url' => 'https://acme.test/terms',
                'privacy_url' => 'https://acme.test/privacy',
                'require_legal_accept' => true,
            ],
            'member.invite' => ['email' => 'grace@acme.test', 'role_id' => self::ROLE_ID],
            'member.updateRole' => ['role_id' => self::ROLE_ID],
            'roles.store' => [
                'name' => 'Support',
                'description' => 'Read-only support agents',
                'permissions' => ['members.read', 'audit_logs.read'],
            ],
            'roles.update' => [
                'name' => 'Support lead',
                'description' => 'Support agents with invitation permissions',
                'permissions' => ['members.read', 'members.invite', 'audit_logs.read'],
            ],
            'domain.store' => [
                'organization_id' => self::ORG_ID,
                'host' => 'auth.acme.test',
            ],
            'organizations.update' => [
                'subdomain' => 'acme',
            ],
            'invitation.update' => [
                'status' => 'accepted',
            ],
            'emailProvider.upsert' => [
                'driver' => 'smtp',
                'from_address' => 'no-reply@acme.test',
                'from_name' => 'Acme',
                'is_active' => true,
                'credentials' => [
                    'host' => 'smtp.postmarkapp.com',
                    'port' => 587,
                    'username' => 'smtp-username',
                    'password' => 'smtp-password',
                    'encryption' => 'tls',
                ],
            ],
            'emailTemplate.update' => [
                'subject' => 'Welcome to {{ app_name }}',
                'body_html' => '<p>Welcome {{ user_name }}!</p>',
                'body_text' => 'Welcome {{ user_name }}!',
                'is_active' => true,
            ],
            'billing.checkout' => ['plan_slug' => 'growth'],
            'billing.previewChange' => ['plan_slug' => 'scale'],
            'oidcSettings.storeSigningKey' => [
                'private_key' => "-----BEGIN PRIVATE KEY-----\nMIIEv...\n-----END PRIVATE KEY-----",
                'kid' => 'key-2026-01',
            ],
            'socialProvider.upsert' => [
                'organization_id' => self::ORG_ID,
                'provider' => 'google',
                'client_id' => '1234567890.apps.googleusercontent.com',
                'client_secret' => 'google-client-secret',
                'enabled' => true,
                'scopes' => ['openid', 'email', 'profile'],
            ],
            'ssoConnection.store' => [
                'organization_id' => self::ORG_ID,
                'name' => 'Acme Okta',
                'issuer' => 'https://acme.okta.com',
                'client_id' => 'okta-client-id',
                'client_secret' => 'okta-client-secret',
                'scopes' => ['openid', 'email', 'profile'],
                'email_domains' => ['acme.test'],
                'enabled' => true,
                'discover' => true,
            ],
            'ssoConnection.update' => [
                'name' => 'Acme Okta',
                'issuer' => 'https://acme.okta.com',
                'client_id' => 'okta-client-id',
                'client_secret' => 'okta-client-secret',
                'scopes' => ['openid', 'email', 'profile'],
                'email_domains' => ['acme.test'],
                'enabled' => true,
            ],
            'ssoConnection.discover' => [
                'organization_id' => self::ORG_ID,
                'issuer' => 'https://acme.okta.com',
            ],
            'apiKey.store' => [
                'name' => 'CI deployment',
                'scope' => 'organization',
                'expires_at' => '2026-12-31T23:59:59Z',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function responseExamples(): array
    {
        $user = $this->userExample();
        $organization = $this->organizationExample();
        $application = $this->applicationExample();
        $member = [
            'id' => '7a2c4e6f-1b3d-4f5a-8c9e-2b4d6f8a1c3e',
            'organization_id' => self::ORG_ID,
            'user_id' => 1,
            'role_id' => self::ROLE_ID,
            'role' => $this->roleExample(),
            'user' => $user,
            'status' => 'active',
            'created_at' => '2026-01-15T10:30:00Z',
            'updated_at' => '2026-01-15T10:30:00Z',
        ];
        $applicationList = [
            'organization' => ['id' => self::ORG_ID, 'name' => 'Acme Inc.', 'slug' => 'acme'],
            'data' => [$application],
            'entitlements' => $this->entitlementsExample(),
        ];
        $ssoConnection = [
            'id' => '6b1d3f5a-7c9e-4b2d-8f1a-3c5e7b9d2f4a',
            'organization_id' => self::ORG_ID,
            'name' => 'Acme Okta',
            'slug' => 'acme-okta',
            'issuer' => 'https://acme.okta.com',
            'client_id' => 'okta-client-id',
            'scopes' => ['openid', 'email', 'profile'],
            'email_domains' => ['acme.test'],
            'enabled' => true,
            'created_at' => '2026-01-15T10:30:00Z',
            'updated_at' => '2026-01-15T10:30:00Z',
        ];

        return [
            'auth.register' => ['user' => $user],
            'auth.login' => ['user' => $user],
            'auth.socialProviders' => ['providers' => ['google' => true, 'github' => false]],
            'auth.linkedAccounts' => [
                'providers' => ['google' => true, 'github' => false],
                'accounts' => [
                    [
                        'provider' => 'google',
                        'label' => 'Google',
                        'linked' => true,
                        'provider_email' => 'ada@example.com',
                        'can_unlink' => true,
                        'enabled' => '1',
                    ],
                ],
            ],
            'auth.unlinkAccount' => [
                'message' => 'Google disconnected.',
                'accounts' => [
                    [
                        'provider' => 'google',
                        'label' => 'Google',
                        'linked' => false,
                        'provider_email' => null,
                        'can_unlink' => true,
                        'enabled' => '1',
                    ],
                ],
            ],
            'auth.forgotPassword' => [
                'message' => 'If an account exists for that email, we sent password reset instructions.',
            ],
            'auth.resetPassword' => ['message' => 'Your password has been reset. You can sign in now.'],
            'auth.logout' => ['message' => 'Logged out successfully.'],
            'auth.me' => [
                'user' => $user,
                'locales' => ['en', 'de', 'fr', 'es', 'hi', 'ja'],
                'linked_accounts' => [
                    [
                        'provider' => 'google',
                        'label' => 'Google',
                        'linked' => false,
                        'provider_email' => null,
                        'can_unlink' => true,
                        'enabled' => '1',
                    ],
                ],
                'social_providers' => ['google' => true, 'github' => false],
            ],
            'auth.updatePreferences' => ['user' => $user],
            'auth.uploadAvatar' => ['user' => $user],
            'auth.destroyAvatar' => ['user' => $user],
            'auth.resendConfirmation' => ['message' => 'Confirmation email sent.'],
            'auth.verifyEmail' => ['message' => 'Email verified.', 'user' => $user],
            'mfa.status' => [
                'enabled' => true,
                'confirmed_at' => '2026-01-15T10:30:00Z',
                'recovery_codes_remaining' => 8,
            ],
            'mfa.beginSetup' => [
                'secret' => 'JBSWY3DPEHPK3PXP',
                'otpauth_url' => 'otpauth://totp/Authzio:ada@example.com?secret=JBSWY3DPEHPK3PXP&issuer=Authzio',
                'qr_svg' => '<svg xmlns="http://www.w3.org/2000/svg">...</svg>',
            ],
            'mfa.confirmSetup' => [
                'enabled' => true,
                'recovery_codes' => ['ABCDE-12345', 'FGHIJ-67890'],
                'warning' => 'Store these recovery codes now. They will not be shown again.',
            ],
            'mfa.disable' => ['enabled' => false, 'user' => $user],
            'mfa.regenerateRecoveryCodes' => [
                'recovery_codes' => ['KLMNO-12345', 'PQRST-67890'],
                'warning' => 'Store these recovery codes now. Previous codes no longer work.',
                'recovery_codes_remaining' => 2,
            ],
            'mfa.challenge' => ['user' => $user],
            'workspace.show' => [
                'organizations' => [$organization],
                'organization' => $organization,
                'applications' => [$application],
                'application' => $application,
                'entitlements' => $this->entitlementsExample(),
                'permissions' => ['members.read', 'members.invite', 'applications.read', 'applications.write'],
                'locales' => ['en', 'de', 'fr', 'es', 'hi', 'ja'],
                'domain_root' => 'authzio.test',
                'user_preferences' => ['preferred_locale' => 'en', 'theme' => 'system'],
            ],
            'invitation.index' => [
                'data' => [
                    [
                        'id' => '8c2e4a6b-1d3f-4a5c-9e7b-2d4f6a8c1e3b',
                        'email' => 'ada@example.com',
                        'organization' => $organization,
                        'role' => $this->roleExample(),
                        'expires_at' => '2026-02-01T10:30:00Z',
                        'created_at' => '2026-01-15T10:30:00Z',
                    ],
                ],
            ],
            'invitation.show' => [
                'data' => [
                    'email' => 'ada@example.com',
                    'organization' => $organization,
                    'role' => $this->roleExample(),
                    'expires_at' => '2026-02-01T10:30:00Z',
                    'is_pending' => true,
                ],
            ],
            'invitation.update' => [
                'data' => $member,
                'organization_id' => self::ORG_ID,
            ],
            'organizations.index' => ['data' => [$organization]],
            'organizations.store' => ['data' => $organization],
            'organizations.show' => ['data' => $organization],
            'organizations.update' => ['data' => $organization],
            'overview.stats' => [
                'data' => [
                    'users' => 24,
                    'organizations' => 1,
                    'applications' => 2,
                    'mfa_enabled_users' => 6,
                ],
            ],
            'overview.analytics' => [
                'data' => [
                    'daily' => [
                        ['date' => '2026-01-14', 'sign_ins' => 12, 'active_users' => 8],
                        ['date' => '2026-01-15', 'sign_ins' => 18, 'active_users' => 11],
                    ],
                    'active_users' => ['dau' => 11, 'wau' => 18, 'mau' => 21],
                ],
            ],
            'member.index' => [
                'organization' => [
                    'id' => self::ORG_ID,
                    'name' => 'Acme Inc.',
                    'slug' => 'acme',
                    'subdomain' => 'acme',
                    'primary_domain' => 'auth.acme.test',
                ],
                'members' => [$member],
                'invitations' => [],
                'invitation_history' => [],
            ],
            'member.invite' => [
                'data' => [
                    'id' => '8c2e4a6b-1d3f-4a5c-9e7b-2d4f6a8c1e3b',
                    'email' => 'grace@acme.test',
                    'role_id' => self::ROLE_ID,
                    'organization_id' => self::ORG_ID,
                    'expires_at' => '2026-02-01T10:30:00Z',
                ],
            ],
            'member.updateRole' => ['data' => $member],
            'member.resendInvitation' => [
                'message' => 'Invitation resent.',
                'data' => [
                    'id' => '8c2e4a6b-1d3f-4a5c-9e7b-2d4f6a8c1e3b',
                    'email' => 'grace@acme.test',
                    'role_id' => self::ROLE_ID,
                    'organization_id' => self::ORG_ID,
                ],
            ],
            'member.revokeInvitation' => ['message' => 'Invitation revoked.'],
            'member.destroy' => ['message' => 'Member removed.'],
            'role.index' => [
                'data' => [$this->roleExample()],
                'permissions' => [
                    ['id' => 1, 'slug' => 'members.read', 'name' => 'View members', 'group' => 'members', 'description' => 'View organization members and invitations.'],
                ],
                'groups' => [
                    ['slug' => 'members', 'name' => 'Members'],
                ],
            ],
            'role.store' => ['data' => $this->roleExample()],
            'role.update' => ['data' => $this->roleExample()],
            'role.destroy' => ['message' => 'Role deleted.'],
            'endUser.index' => [
                'data' => [
                    [
                        'id' => 101,
                        'uuid' => 'd1e2f3a4-b5c6-4d7e-8f9a-0b1c2d3e4f5a',
                        'name' => 'Grace Hopper',
                        'email' => 'grace@acme.test',
                        'email_verified_at' => '2026-01-10T09:00:00Z',
                        'last_login_at' => '2026-01-15T09:45:00Z',
                        'created_at' => '2026-01-10T09:00:00Z',
                    ],
                ],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 20, 'total' => 1],
            ],
            'applications.index' => $applicationList,
            'applications.store' => [
                'data' => $application,
                'client_id' => self::CLIENT_ID,
                'client_secret' => 'secret_once_shown_here',
                'warning' => 'Copy the client secret now. It will not be shown again.',
            ],
            'applications.show' => $applicationList,
            'applications.update' => [
                'data' => $application,
                'preview_url' => 'http://127.0.0.1:8000/preview/org/'.self::ORG_ID.'/apps/'.self::CLIENT_ID,
            ],
            'oAuthClient.uploadLogo' => [
                'data' => $application,
                'preview_url' => 'http://127.0.0.1:8000/preview/org/'.self::ORG_ID.'/apps/'.self::CLIENT_ID,
            ],
            'oAuthClient.destroyLogo' => [
                'data' => $application,
                'preview_url' => 'http://127.0.0.1:8000/preview/org/'.self::ORG_ID.'/apps/'.self::CLIENT_ID,
            ],
            'applications.destroy' => ['message' => 'OAuth client revoked successfully.'],
            'domain.index' => [
                'organization' => [
                    'id' => self::ORG_ID,
                    'name' => 'Acme Inc.',
                    'slug' => 'acme',
                    'subdomain' => 'acme',
                    'primary_domain' => 'auth.acme.test',
                ],
                'root_domain' => 'authzio.test',
                'cname_target' => 'cname.authzio.test',
                'platform_cname_target' => 'platform.authzio.test',
                'cloudflare_saas' => false,
                'data' => [
                    [
                        'id' => '1a2b3c4d-5e6f-4a7b-8c9d-0e1f2a3b4c5d',
                        'host' => 'auth.acme.test',
                        'verified_at' => null,
                        'verification_token' => 'authzio-verify=abc123',
                    ],
                ],
            ],
            'domain.store' => [
                'data' => [
                    'id' => '1a2b3c4d-5e6f-4a7b-8c9d-0e1f2a3b4c5d',
                    'host' => 'auth.acme.test',
                    'verified_at' => null,
                    'verification_token' => 'authzio-verify=abc123',
                ],
                'instructions' => [
                    'dns' => [
                        ['type' => 'CNAME', 'name' => 'auth.acme.test', 'value' => 'cname.authzio.test'],
                    ],
                    'steps' => ['Add the DNS records above at your domain provider.'],
                ],
            ],
            'domain.verify' => [
                'data' => [
                    'id' => '1a2b3c4d-5e6f-4a7b-8c9d-0e1f2a3b4c5d',
                    'host' => 'auth.acme.test',
                    'verified_at' => '2026-01-15T11:00:00Z',
                ],
            ],
            'domain.destroy' => ['message' => 'Domain removed.'],
            'emailTemplate.index' => [
                'organization' => ['id' => self::ORG_ID, 'name' => 'Acme Inc.', 'slug' => 'acme'],
                'data' => [
                    [
                        'slug' => 'welcome',
                        'name' => 'Welcome email',
                        'subject' => 'Welcome to {{ app_name }}',
                        'is_active' => true,
                    ],
                ],
                'entitlements' => $this->entitlementsExample(),
                'variables' => ['welcome' => ['app_name', 'user_name']],
            ],
            'emailTemplate.preview' => [
                'data' => [
                    'subject' => 'Welcome to Acme',
                    'html' => '<p>Welcome Ada!</p>',
                    'text' => 'Welcome Ada!',
                ],
            ],
            'emailTemplate.update' => [
                'data' => [
                    'slug' => 'welcome',
                    'subject' => 'Welcome to {{ app_name }}',
                    'body_html' => '<p>Welcome {{ user_name }}!</p>',
                    'body_text' => 'Welcome {{ user_name }}!',
                    'is_active' => true,
                ],
                'preview' => ['subject' => 'Welcome to Acme', 'html' => '<p>Welcome Ada!</p>', 'text' => 'Welcome Ada!'],
            ],
            'emailProvider.show' => [
                'entitlements' => [
                    'allows_custom_email_provider' => true,
                    'email_daily_limit' => 500,
                    'email_monthly_limit' => 10000,
                ],
                'data' => [
                    'driver' => 'smtp',
                    'from_address' => 'no-reply@acme.test',
                    'from_name' => 'Acme',
                    'is_active' => true,
                    'last_error' => null,
                ],
            ],
            'emailProvider.upsert' => ['message' => 'Email provider saved.', 'id' => '2b3c4d5e-6f7a-4b8c-9d0e-1f2a3b4c5d6e'],
            'emailProvider.test' => ['message' => 'Test email sent to ada@example.com.'],
            'billing.show' => [
                'organization' => ['id' => self::ORG_ID, 'name' => 'Acme Inc.', 'slug' => 'acme', 'billing_email' => 'billing@acme.test'],
                'data' => [
                    'plan' => ['slug' => 'growth', 'name' => 'Growth', 'mau_limit' => 5000],
                    'subscription' => ['status' => 'active', 'current_period_end' => '2026-02-15T00:00:00Z'],
                    'usage' => ['mau' => 1240, 'limit' => 5000],
                ],
            ],
            'billing.checkout' => [
                'checkout_url' => 'https://checkout.dodopayments.com/session/abc123',
                'session_id' => 'session_abc123',
                'mode' => 'checkout',
            ],
            'billing.previewChange' => [
                'data' => [
                    'plan_slug' => 'scale',
                    'amount_due' => 4900,
                    'currency' => 'USD',
                    'proration' => true,
                ],
            ],
            'billing.invoices' => [
                'data' => [
                    [
                        'id' => 'pay_abc123',
                        'amount' => 4900,
                        'currency' => 'USD',
                        'status' => 'paid',
                        'paid_at' => '2026-01-15T00:00:00Z',
                        'invoice_url' => 'https://example.test/invoices/pay_abc123.pdf',
                    ],
                ],
            ],
            'oidcSettings.show' => [
                'organization' => ['id' => self::ORG_ID, 'name' => 'Acme Inc.', 'slug' => 'acme', 'subdomain' => 'acme', 'primary_domain' => 'auth.acme.test'],
                'entitlements' => $this->entitlementsExample(),
                'issuer' => 'https://acme.authzio.test',
                'endpoints' => [
                    'issuer' => 'https://acme.authzio.test',
                    'authorization_endpoint' => 'https://acme.authzio.test/oauth/authorize',
                    'token_endpoint' => 'https://acme.authzio.test/api/oauth/token',
                    'userinfo_endpoint' => 'https://acme.authzio.test/api/oauth/userinfo',
                    'jwks_uri' => 'https://acme.authzio.test/api/oauth/jwks',
                ],
                'discovery_url' => 'https://acme.authzio.test/.well-known/openid-configuration',
            ],
            'oidcSettings.storeSigningKey' => [
                'message' => 'New RS256 signing key activated.',
                'key' => ['id' => 12, 'kid' => 'key-2026-01', 'alg' => 'RS256', 'is_active' => true, 'is_custom' => false, 'public_jwk' => ['kty' => 'RSA', 'kid' => 'key-2026-01']],
                'keys' => [],
            ],
            'socialProvider.index' => [
                'organization' => ['id' => self::ORG_ID, 'name' => 'Acme Inc.', 'slug' => 'acme'],
                'entitlements' => $this->entitlementsExample(),
                'data' => [
                    ['provider' => 'google', 'label' => 'Google', 'configured' => true, 'enabled' => true],
                ],
            ],
            'socialProvider.upsert' => [
                'data' => [
                    'provider' => 'google',
                    'label' => 'Google',
                    'configured' => true,
                    'enabled' => true,
                ],
            ],
            'ssoConnection.index' => [
                'organization' => ['id' => self::ORG_ID, 'name' => 'Acme Inc.', 'slug' => 'acme'],
                'entitlements' => $this->entitlementsExample(),
                'data' => [$ssoConnection],
            ],
            'ssoConnection.store' => ['data' => $ssoConnection],
            'ssoConnection.update' => ['data' => $ssoConnection],
            'ssoConnection.destroy' => ['message' => 'SSO connection deleted.'],
            'ssoConnection.discover' => [
                'data' => [
                    'issuer' => 'https://acme.okta.com',
                    'authorization_endpoint' => 'https://acme.okta.com/oauth2/default/v1/authorize',
                    'token_endpoint' => 'https://acme.okta.com/oauth2/default/v1/token',
                    'userinfo_endpoint' => 'https://acme.okta.com/oauth2/default/v1/userinfo',
                    'jwks_uri' => 'https://acme.okta.com/oauth2/default/v1/keys',
                ],
            ],
            'apiKey.index' => [
                'data' => [
                    [
                        'id' => 42,
                        'name' => 'CI deployment',
                        'scope' => 'organization',
                        'application_id' => null,
                        'abilities' => ['api:org:'.self::ORG_ID],
                        'last_used_at' => '2026-01-15T10:30:00Z',
                        'expires_at' => '2026-12-31T23:59:59Z',
                        'created_at' => '2026-01-15T10:30:00Z',
                    ],
                ],
            ],
            'apiKey.store' => [
                'data' => [
                    'id' => 42,
                    'name' => 'CI deployment',
                    'scope' => 'organization',
                    'application_id' => null,
                    'abilities' => ['api:org:'.self::ORG_ID],
                    'last_used_at' => null,
                    'expires_at' => '2026-12-31T23:59:59Z',
                    'created_at' => '2026-01-15T10:30:00Z',
                ],
                'token' => '42|azk_abcdefghijklmnopqrstuvwxyz1234567890',
                'warning' => 'Store this token now. It will not be shown again.',
            ],
            'apiKey.destroy' => ['message' => 'API key revoked.'],
            'auditLog.index' => [
                'data' => [
                    [
                        'id' => 501,
                        'action' => 'oauth_client.created',
                        'actor' => ['id' => 1, 'name' => 'Ada Lovelace', 'email' => 'ada@example.com'],
                        'resource_type' => 'App\\Models\\OAuthClient',
                        'resource_id' => self::CLIENT_ID,
                        'created_at' => '2026-01-15T10:30:00Z',
                    ],
                ],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 25, 'total' => 1],
            ],
            'meta.show' => [
                'name' => 'Authzio',
                'version' => '0.0.2',
                'build' => 'local',
                'commit' => 'abc1234',
                'display' => 'Authzio 0.0.2',
            ],
            'locale.show' => [
                'locale' => 'en',
                'messages' => ['Sign in' => 'Sign in', 'Email' => 'Email'],
            ],
            'dodoWebhook' => ['received' => true],
            'oauth.token' => [
                'access_token' => 'authz_oat_abc123',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
                'refresh_token' => 'authz_ort_def456',
                'scope' => 'openid email profile',
            ],
            'oauth.userinfo' => [
                'sub' => 'd1e2f3a4-b5c6-4d7e-8f9a-0b1c2d3e4f5a',
                'email' => 'grace@acme.test',
                'email_verified' => true,
                'name' => 'Grace Hopper',
            ],
            'oauth.revoke' => [],
            'oauth.introspect' => [
                'active' => true,
                'scope' => 'openid email profile',
                'client_id' => self::CLIENT_ID,
                'token_type' => 'Bearer',
                'exp' => 1768473000,
                'iat' => 1768470000,
                'sub' => 'd1e2f3a4-b5c6-4d7e-8f9a-0b1c2d3e4f5a',
                'username' => 'grace@acme.test',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function userExample(): array
    {
        return [
            'id' => 1,
            'uuid' => 'd1e2f3a4-b5c6-4d7e-8f9a-0b1c2d3e4f5a',
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'avatar_url' => null,
            'email_verified_at' => '2026-01-15T10:30:00Z',
            'preferred_locale' => 'en',
            'theme' => 'system',
            'is_active' => true,
            'is_demo' => false,
            'mfa_enabled' => true,
            'mfa_confirmed_at' => '2026-01-15T10:30:00Z',
            'last_login_at' => '2026-01-15T10:30:00Z',
            'last_login_ip' => '203.0.113.10',
            'created_at' => '2026-01-01T09:00:00Z',
            'updated_at' => '2026-01-15T10:30:00Z',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function organizationExample(): array
    {
        return [
            'id' => self::ORG_ID,
            'name' => 'Acme Inc.',
            'slug' => 'acme',
            'subdomain' => 'acme',
            'primary_domain' => 'auth.acme.test',
            'billing_email' => 'billing@acme.test',
            'is_demo' => false,
            'settings' => [],
            'created_at' => '2026-01-01T09:00:00Z',
            'updated_at' => '2026-01-15T10:30:00Z',
            'deleted_at' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function roleExample(): array
    {
        return [
            'id' => self::ROLE_ID,
            'organization_id' => self::ORG_ID,
            'name' => 'Admin',
            'slug' => 'admin',
            'description' => 'Full access to the organization',
            'is_owner' => false,
            'is_system' => true,
            'created_at' => '2026-01-01T09:00:00Z',
            'updated_at' => '2026-01-01T09:00:00Z',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function applicationExample(): array
    {
        return [
            'id' => self::CLIENT_ID,
            'organization_id' => self::ORG_ID,
            'user_id' => 1,
            'name' => 'Acme Dashboard',
            'application_type' => 'web',
            'description' => 'Customer portal',
            'logo_url' => null,
            'primary_color' => '#0F766E',
            'background_color' => '#F4F7F6',
            'login_headline' => 'Welcome back',
            'login_description' => 'Sign in to continue to Acme.',
            'login_button_label' => 'Continue',
            'show_signup_link' => true,
            'show_forgot_password_link' => true,
            'default_locale' => 'en',
            'allow_locale_switch' => true,
            'login_layout' => 'centered',
            'login_theme' => 'light',
            'redirect_uris' => ['https://app.acme.test/auth/callback'],
            'grant_types' => ['authorization_code', 'refresh_token'],
            'is_confidential' => true,
            'is_first_party' => true,
            'revoked_at' => null,
            'created_at' => '2026-01-15T10:30:00Z',
            'updated_at' => '2026-01-15T10:30:00Z',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function entitlementsExample(): array
    {
        return [
            'plan_slug' => 'growth',
            'plan_name' => 'Growth',
            'is_free' => false,
            'application_limit' => 10,
            'application_count' => 1,
            'can_create_application' => true,
            'allows_custom_domains' => true,
            'allows_email_customization' => true,
            'allows_login_customization' => true,
            'allows_custom_jwks' => false,
            'allows_custom_email_provider' => true,
            'allows_sso' => true,
        ];
    }
}
