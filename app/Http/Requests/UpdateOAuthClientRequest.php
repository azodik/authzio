<?php

namespace App\Http\Requests;

use App\Enums\LoginLayout;
use App\Enums\LoginTheme;
use App\Enums\LoginThemePreset;
use App\Enums\SocialProvider;
use App\Enums\SupportedLocale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOAuthClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $socialRules = [];
        foreach (SocialProvider::values() as $provider) {
            $socialRules['login_methods.'.$provider] = ['sometimes', 'boolean'];
        }

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'redirect_uris' => ['sometimes', 'array', 'max:20'],
            'redirect_uris.*' => ['required', 'string', 'url', 'max:2048'],
            'post_logout_redirect_uris' => ['sometimes', 'array', 'max:20'],
            'post_logout_redirect_uris.*' => ['required', 'string', 'url', 'max:2048'],
            'require_consent' => ['sometimes', 'boolean'],
            'logo_url' => ['nullable', 'string', 'url', 'max:2048'],
            'primary_color' => ['sometimes', 'string', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'background_color' => ['sometimes', 'string', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'login_background_image_url' => ['nullable', 'string', 'url', 'max:2048'],
            'login_headline' => ['nullable', 'string', 'max:120'],
            'login_description' => ['nullable', 'string', 'max:500'],
            'login_button_label' => ['sometimes', 'string', 'max:60'],
            'show_signup_link' => ['sometimes', 'boolean'],
            'show_forgot_password_link' => ['sometimes', 'boolean'],
            'default_locale' => ['sometimes', 'string', 'max:5', Rule::in(SupportedLocale::values())],
            'allow_locale_switch' => ['sometimes', 'boolean'],
            'allow_theme_switch' => ['sometimes', 'boolean'],
            'login_layout' => ['sometimes', 'string', Rule::in(LoginLayout::values())],
            'login_theme' => ['sometimes', 'string', Rule::in(LoginTheme::values())],
            'login_theme_preset' => ['sometimes', 'string', Rule::in(LoginThemePreset::values())],
            'login_theme_tokens' => [
                'sometimes',
                'nullable',
                'array',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_array($value)) {
                        return;
                    }
                    foreach (array_keys($value) as $key) {
                        if (! is_string($key) || preg_match('/^[a-z][a-z0-9-]{0,31}$/', $key) !== 1) {
                            $fail('Theme token names must start with a letter and use lowercase letters, numbers, or hyphens.');

                            return;
                        }
                    }
                },
            ],
            'login_theme_tokens.*' => [
                'required',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $safe = static fn (mixed $candidate): bool => is_string($candidate)
                        && $candidate !== ''
                        && strlen($candidate) <= 120
                        && preg_match('/^[^;{}<>]*$/', $candidate) === 1;

                    if (is_string($value)) {
                        if (! $safe($value)) {
                            $fail('Theme token values must be plain CSS values without ; { } < >.');
                        }

                        return;
                    }

                    if (is_array($value)) {
                        foreach (array_keys($value) as $key) {
                            if (! in_array($key, ['light', 'dark'], true)) {
                                $fail('Theme token theme keys may only be light or dark.');

                                return;
                            }
                        }
                        foreach ($value as $candidate) {
                            if (! $safe($candidate)) {
                                $fail('Theme token values must be plain CSS values without ; { } < >.');

                                return;
                            }
                        }

                        return;
                    }

                    $fail('Theme token values must be strings or { light, dark } objects.');
                },
            ],
            'password_policy' => ['sometimes', 'array'],
            'password_policy.min_length' => ['sometimes', 'integer', 'min:8', 'max:128'],
            'password_policy.require_mixed_case' => ['sometimes', 'boolean'],
            'password_policy.require_numbers' => ['sometimes', 'boolean'],
            'password_policy.require_symbols' => ['sometimes', 'boolean'],
            'security_policy' => ['sometimes', 'array'],
            'security_policy.mfa_required' => ['sometimes', 'boolean'],
            'security_policy.session_lifetime_minutes' => ['sometimes', 'integer', 'min:5', 'max:10080'],
            'security_policy.single_device' => ['sometimes', 'boolean'],
            'login_methods' => ['sometimes', 'array'],
            'login_methods.password' => ['sometimes', 'boolean'],
            'login_methods.passkey' => ['sometimes', 'boolean'],
            'login_methods.email_otp' => ['sometimes', 'boolean'],
            'login_methods.sync_profile' => ['sometimes', 'boolean'],
            'login_methods.require_verified_email' => ['sometimes', 'boolean'],
            'login_methods.allow_unverified_email_with_otp' => ['sometimes', 'boolean'],
            ...$socialRules,
            'terms_url' => ['nullable', 'string', 'url', 'max:2048'],
            'privacy_url' => ['nullable', 'string', 'url', 'max:2048'],
            'require_legal_accept' => ['sometimes', 'boolean'],
            'allowed_scopes' => ['sometimes', 'nullable', 'array', 'max:50'],
            'allowed_scopes.*' => ['required', 'string', 'max:100'],
            'claims' => ['sometimes', 'nullable', 'array', 'max:50'],
            'backchannel_logout_uri' => ['nullable', 'url', 'max:2048'],
            'frontchannel_logout_uri' => ['nullable', 'url', 'max:2048'],
            'dpop_required' => ['sometimes', 'boolean'],
            'jwks' => ['sometimes', 'nullable', 'array'],
        ];
    }
}
