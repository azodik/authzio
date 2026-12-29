<?php

namespace App\Http\Controllers;

use App\Models\OAuthClient;
use App\Models\Organization;
use App\Services\Auth\HostedLoginPresentation;
use App\Services\Auth\LoginMethods;
use App\Services\Demo\DemoOverlay;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginPreviewController extends Controller
{
    public function __construct(
        private readonly HostedLoginPresentation $hostedLogin,
        private readonly DemoOverlay $demoOverlay,
    ) {}

    public function __invoke(Request $request, Organization $organization, OAuthClient $oauthClient): View
    {
        abort_if($oauthClient->isRevoked(), 404);
        abort_if($oauthClient->organization_id !== $organization->id, 404);

        $overlay = $this->demoOverlay->get(
            $request,
            $this->demoOverlay->applicationKey($oauthClient->id),
        );
        if ($overlay !== null) {
            $oauthClient->fill($overlay);
        }

        $methods = LoginMethods::forClient($oauthClient);
        $socialProviders = LoginMethods::availableSocialButtons(
            $oauthClient,
            $oauthClient->organization,
        );
        $view = (string) $request->query('view', 'login');
        if (! in_array($view, ['login', 'signup', 'forgot'], true)) {
            $view = 'login';
        }

        return view('auth.login-preview', [
            'client' => $oauthClient,
            'organization' => $oauthClient->organization,
            'methods' => $methods,
            'socialProviders' => $socialProviders,
            'preview_view' => $view,
            'sent' => $request->boolean('sent'),
            ...$this->hostedLogin->apply($request, $oauthClient),
        ]);
    }
}
