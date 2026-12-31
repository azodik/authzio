<?php

namespace App\Http\Controllers\Oidc\Concerns;

use App\Enums\EmailOtpPurpose;
use App\Exceptions\DemoBoundaryException;
use App\Models\OAuthClient;
use App\Models\User;
use App\Services\Auth\LoginMethods;
use App\Services\Demo\DemoCapability;
use App\Services\Users\EndUserManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

trait CompletesAuthorizeRequests
{
    public function store(Request $request): RedirectResponse|View
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $methods = null;

        $validated = $this->authorization->validateAuthorizeRequest(
            $request->except(['email', 'password', '_token', 'accept_legal', 'mode', 'code']),
            $organization->id,
        );
        $methods = LoginMethods::forClient($validated['client']);
        $this->storeAuthorizeContext($request, $organization->id);

        $mode = (string) $request->input('mode', 'password');

        if ($mode === 'signup') {
            if (! $validated['client']->show_signup_link) {
                return back()->withErrors(['email' => 'Self-service signup is disabled for this application.']);
            }

            $payload = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', 'string'],
            ]);

            if ($validated['client']->require_legal_accept && ! $request->boolean('accept_legal')) {
                return back()
                    ->withErrors(['accept_legal' => 'You must accept the terms to continue.'])
                    ->withInput($request->except('password'));
            }

            $user = app(EndUserManager::class)->create($organization, $validated['client'], [
                'name' => $payload['name'],
                'email' => $payload['email'],
                'password' => $payload['password'],
                'email_verified' => false,
            ]);

            Auth::login($user);

            return $this->afterIdentityResolved($request, $validated, $user, $methods, $user->email, false);
        }

        if ($mode === 'password') {
            if (! $methods['password']) {
                return back()->withErrors(['email' => 'Password login is disabled for this application.']);
            }

            $credentials = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ]);

            if (! Auth::attempt($credentials, false)) {
                return back()->withErrors(['email' => 'Invalid email or password.'])->withInput($request->except('password'));
            }

            /** @var User $user */
            $user = Auth::user();

            return $this->afterIdentityResolved($request, $validated, $user, $methods, $user->email, $user->email_verified_at !== null);
        }

        if ($mode === 'email_otp_send') {
            if (! $methods['email_otp']) {
                return back()->withErrors(['email' => 'Email OTP login is disabled.']);
            }

            $data = $request->validate(['email' => ['required', 'email']]);
            $email = Str::lower($data['email']);

            $this->otp->send($email, EmailOtpPurpose::Login, $organization, $validated['client']);
            $request->session()->put('authzio_otp_login_email', $email);

            return back()->with('otp_sent', true)->withInput(['email' => $email, 'mode' => 'email_otp_verify']);
        }

        if ($mode === 'email_otp_verify') {
            if (! $methods['email_otp']) {
                return back()->withErrors(['code' => 'Email OTP login is disabled.']);
            }

            $data = $request->validate([
                'email' => ['required', 'email'],
                'code' => ['required', 'string', 'size:6'],
            ]);

            $email = Str::lower($data['email']);
            $this->otp->verify($email, $data['code'], EmailOtpPurpose::Login);

            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => Str::before($email, '@'),
                    'password' => null,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );

            if ($user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            if (! $user->is_active) {
                return back()->withErrors(['email' => 'This account has been deactivated.']);
            }

            $this->social->login($user);
            $request->session()->forget('authzio_otp_login_email');

            return $this->afterIdentityResolved($request, $validated, $user, $methods, $email, true);
        }

        return back()->withErrors(['email' => 'Unknown login mode.']);
    }

    /**
     * @param  array{client: OAuthClient, scopes: list<string>, redirect_uri: string, state: string|null, nonce: string|null, code_challenge: string|null, code_challenge_method: string|null, response_mode: string}  $validated
     * @param  array<string, bool>  $methods
     */
    private function afterIdentityResolved(
        Request $request,
        array $validated,
        User $user,
        array $methods,
        ?string $email,
        bool $emailVerified,
    ): RedirectResponse {
        if ($user->isDemo()) {
            Auth::logout();

            throw new DemoBoundaryException(DemoCapability::OAuthHosted);
        }

        if (! $user->is_active) {
            Auth::logout();

            return back()->withErrors(['email' => 'This account has been deactivated.']);
        }

        if ($validated['client']->require_legal_accept && ! $request->boolean('accept_legal') && ! $request->session()->get('authzio_legal_accepted')) {
            // Social/passkey paths may not post checkbox; require session flag from authorize form only for password.
            if ($request->has('accept_legal') || $request->isMethod('post') && $request->input('mode') === 'password') {
                Auth::logout();

                return back()->withErrors(['accept_legal' => 'You must accept the terms to continue.']);
            }
        }

        if ($request->boolean('accept_legal')) {
            $request->session()->put('authzio_legal_accepted', true);
        }

        if ($methods['require_verified_email'] && ! $emailVerified) {
            if (! $methods['allow_unverified_email_with_otp']) {
                Auth::logout();

                return back()->withErrors(['email' => 'A verified email is required to continue.']);
            }

            $pendingEmail = $email && ! str_ends_with($email, '@users.authzio.local') ? $email : '';
            $request->session()->put('authzio_pending_email_verify', true);
            $request->session()->put('authzio_pending_email', $pendingEmail);

            if ($pendingEmail !== '') {
                $this->otp->send(
                    $pendingEmail,
                    EmailOtpPurpose::VerifyEmail,
                    $validated['client']->organization,
                    $validated['client'],
                    $user,
                );
            }

            return redirect()->route('oauth.verify-email', $this->authorizeQueryFromSession($request));
        }

        return $this->ensureMfaThenComplete($request, $validated);
    }

    /**
     * @param  array{client: OAuthClient, scopes: list<string>, redirect_uri: string, state: string|null, nonce: string|null, code_challenge: string|null, code_challenge_method: string|null, response_mode: string}  $validated
     */
    private function complete(Request $request, array $validated): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $code = $this->authorization->createAuthorizationCode(
            $validated['client'],
            $user,
            $validated['scopes'],
            $validated['redirect_uri'],
            $validated['nonce'],
            $validated['code_challenge'],
            $validated['code_challenge_method'],
        );

        $request->session()->forget([
            'authzio_pending_email_verify',
            'authzio_pending_email',
            'authzio_pending_mfa',
            'authzio_mfa_verified',
            'authzio_legal_accepted',
            'authzio_authorize_query',
        ]);

        if ($validated['response_mode'] === 'jwt') {
            return redirect()->away(
                $this->authorization->redirectWithJwt(
                    $validated['redirect_uri'],
                    ['code' => $code->id, 'state' => $validated['state']],
                    $validated['client'],
                ),
            );
        }

        return redirect()->away(
            $this->authorization->redirectWithCode(
                $validated['redirect_uri'],
                $code->id,
                $validated['state'],
            ),
        );
    }
}
