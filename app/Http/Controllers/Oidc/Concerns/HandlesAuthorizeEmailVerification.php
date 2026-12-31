<?php

namespace App\Http\Controllers\Oidc\Concerns;

use App\Enums\EmailOtpPurpose;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

trait HandlesAuthorizeEmailVerification
{
    public function verifyEmailForm(Request $request): View|RedirectResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $context = $this->authorizeQueryFromSession($request);

        $validated = $this->authorization->validateAuthorizeRequest($context, $organization->id);

        if (! $request->session()->has('authzio_pending_email_verify')) {
            return redirect()->route('oauth.authorize', $context);
        }

        return view('auth.verify-email-otp', [
            'organization' => $organization,
            'client' => $validated['client'],
            'query' => $context,
            'email' => $request->session()->get('authzio_pending_email'),
            ...$this->hostedLogin->apply($request, $validated['client']),
        ]);
    }

    public function verifyEmail(Request $request): RedirectResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $context = $this->authorizeQueryFromSession($request);
        $validated = $this->authorization->validateAuthorizeRequest($context, $organization->id);

        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $email = Str::lower($data['email']);
        $this->otp->verify($email, $data['code'], EmailOtpPurpose::VerifyEmail);

        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            return redirect()->route('oauth.authorize', $context);
        }

        if (str_ends_with($user->email, '@users.authzio.local') || $user->email !== $email) {
            $existing = User::query()->where('email', $email)->where('id', '!=', $user->id)->exists();
            if ($existing) {
                return back()->withErrors(['email' => 'That email is already registered.']);
            }
            $user->email = $email;
        }

        $user->email_verified_at = now();
        $user->save();

        $request->session()->forget(['authzio_pending_email_verify', 'authzio_pending_email']);

        return $this->finishAuthorize($request, $validated);
    }

    public function resendVerifyEmail(Request $request): RedirectResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $context = $this->authorizeQueryFromSession($request);
        $validated = $this->authorization->validateAuthorizeRequest($context, $organization->id);

        $data = $request->validate(['email' => ['required', 'email']]);
        $email = Str::lower($data['email']);

        /** @var User|null $user */
        $user = Auth::user();

        $this->otp->send($email, EmailOtpPurpose::VerifyEmail, $organization, $validated['client'], $user);
        $request->session()->put('authzio_pending_email', $email);

        return back()->with('otp_sent', true);
    }
}
