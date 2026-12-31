<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Enums\AuditAction;
use App\Enums\OrgPermission;
use App\Http\Requests\UploadApplicationBackgroundRequest;
use App\Http\Requests\UploadApplicationLogoRequest;
use App\Models\EmailTemplate;
use App\Models\OAuthClient;
use App\Models\Organization;
use App\Services\Demo\DemoCapability;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait HandlesOAuthClientBranding
{
    /**
     * Get an application.
     *
     * Returns an application configuration, client ID, redirect URIs, and login settings.
     */
    public function show(Request $request, Organization $org_id, OAuthClient $app_id): JsonResponse
    {
        $organization = $org_id;
        $oauthClient = $app_id;
        $this->authorizeOrg($request, $organization, OrgPermission::ApplicationsRead);
        $this->assertClientInOrganization($oauthClient, $organization);
        abort_if($oauthClient->isRevoked(), 404);

        $templates = $organization->emailTemplates()->orderBy('name')->get();
        $presented = $this->presentClient($request, $oauthClient);
        $this->applyOverlayToModel($request, $oauthClient);

        return response()->json([
            'organization' => $organization->only(['id', 'name', 'slug']),
            'data' => $presented,
            'entitlements' => $this->entitlements->forOrganization($organization, $request->user()),
            'preview_url' => route('login.preview', ['organization' => $oauthClient->organization_id, 'oauthClient' => $oauthClient]),
            'defaults' => [
                'password_policy' => $oauthClient->resolvedPasswordPolicy(),
                'security_policy' => $oauthClient->resolvedSecurityPolicy(),
                'login_methods' => $oauthClient->resolvedLoginMethods(),
            ],
            'email_templates' => $templates->map(function ($template) use ($request, $organization, $oauthClient) {
                $this->applyEmailTemplateOverlay($request, $template);
                $preview = $this->emailRenderer->preview($template, $organization, $oauthClient);

                return [
                    'id' => $template->id,
                    'slug' => $template->slug,
                    'name' => $template->name,
                    'subject' => $template->subject,
                    'preview_subject' => $preview['subject'],
                    'preview_html' => $preview['html'],
                ];
            }),
        ]);
    }

    /**
     * Upload application logo.
     *
     * Uploads a logo used on the hosted login screen for the application.
     */
    public function uploadLogo(
        UploadApplicationLogoRequest $request,
        Organization $org_id,
        OAuthClient $app_id,
    ): JsonResponse {
        $organization = $org_id;
        $oauthClient = $app_id;
        $this->authorizeOrg($request, $organization, OrgPermission::ApplicationsWrite);
        $this->assertClientInOrganization($oauthClient, $organization);
        abort_if($oauthClient->isRevoked(), 404);

        $this->entitlements->assertLoginCustomization($organization);

        $file = $request->file('logo');
        abort_unless($file !== null, 422);

        $previous = $this->presentClient($request, $oauthClient)['logo_url'] ?? $oauthClient->logo_url;

        $url = $this->assets->storePublicImage(
            $file,
            'logos/'.$organization->id.'/'.$oauthClient->id,
            is_string($previous) ? $previous : null,
        );

        if ($this->isDemoSoft($request, DemoCapability::ApplicationLogo)) {
            $this->demoOverlay->put($request, $this->demoOverlay->applicationKey($oauthClient->id), [
                'logo_url' => $url,
            ]);

            return $this->demoSoftResponse([
                'data' => $this->presentClient($request, $oauthClient),
                'preview_url' => route('login.preview', ['organization' => $oauthClient->organization_id, 'oauthClient' => $oauthClient]),
            ]);
        }

        $oauthClient->update(['logo_url' => $url]);

        $this->auditLogger->log(
            AuditAction::OauthClientUpdated,
            $request->user(),
            $organization,
            OAuthClient::class,
            $oauthClient->id,
            ['name' => $oauthClient->name, 'logo_uploaded' => true],
        );

        return response()->json([
            'data' => $oauthClient->fresh()?->makeHidden(['secret']),
            'preview_url' => route('login.preview', ['organization' => $oauthClient->organization_id, 'oauthClient' => $oauthClient]),
        ]);
    }

    /**
     * Delete application logo.
     *
     * Removes the uploaded logo from the application.
     */
    public function destroyLogo(
        Request $request,
        Organization $org_id,
        OAuthClient $app_id,
    ): JsonResponse {
        $organization = $org_id;
        $oauthClient = $app_id;
        $this->authorizeOrg($request, $organization, OrgPermission::ApplicationsWrite);
        $this->assertClientInOrganization($oauthClient, $organization);
        abort_if($oauthClient->isRevoked(), 404);

        $this->entitlements->assertLoginCustomization($organization);

        if ($this->isDemoSoft($request, DemoCapability::ApplicationLogo)) {
            $this->demoOverlay->put($request, $this->demoOverlay->applicationKey($oauthClient->id), [
                'logo_url' => null,
            ]);

            return $this->demoSoftResponse([
                'data' => $this->presentClient($request, $oauthClient),
                'preview_url' => route('login.preview', ['organization' => $oauthClient->organization_id, 'oauthClient' => $oauthClient]),
            ]);
        }

        $this->assets->deleteManagedUrl($oauthClient->logo_url);
        $oauthClient->update(['logo_url' => null]);

        $this->auditLogger->log(
            AuditAction::OauthClientUpdated,
            $request->user(),
            $organization,
            OAuthClient::class,
            $oauthClient->id,
            ['name' => $oauthClient->name, 'logo_removed' => true],
        );

        return response()->json([
            'data' => $oauthClient->fresh()?->makeHidden(['secret']),
            'preview_url' => route('login.preview', ['organization' => $oauthClient->organization_id, 'oauthClient' => $oauthClient]),
        ]);
    }

    /**
     * Upload application background image.
     *
     * Uploads a background image used on the hosted login side panel.
     */
    public function uploadBackgroundImage(
        UploadApplicationBackgroundRequest $request,
        Organization $org_id,
        OAuthClient $app_id,
    ): JsonResponse {
        $organization = $org_id;
        $oauthClient = $app_id;
        $this->authorizeOrg($request, $organization, OrgPermission::ApplicationsWrite);
        $this->assertClientInOrganization($oauthClient, $organization);
        abort_if($oauthClient->isRevoked(), 404);

        $this->entitlements->assertLoginCustomization($organization);

        $file = $request->file('background_image');
        abort_unless($file !== null, 422);

        $previous = $this->presentClient($request, $oauthClient)['login_background_image_url'] ?? $oauthClient->login_background_image_url;

        $url = $this->assets->storePublicImage(
            $file,
            'backgrounds/'.$organization->id.'/'.$oauthClient->id,
            is_string($previous) ? $previous : null,
        );

        if ($this->isDemoSoft($request, DemoCapability::ApplicationLogo)) {
            $this->demoOverlay->put($request, $this->demoOverlay->applicationKey($oauthClient->id), [
                'login_background_image_url' => $url,
            ]);

            return $this->demoSoftResponse([
                'data' => $this->presentClient($request, $oauthClient),
                'preview_url' => route('login.preview', ['organization' => $oauthClient->organization_id, 'oauthClient' => $oauthClient]),
            ]);
        }

        $oauthClient->update(['login_background_image_url' => $url]);

        $this->auditLogger->log(
            AuditAction::OauthClientUpdated,
            $request->user(),
            $organization,
            OAuthClient::class,
            $oauthClient->id,
            ['name' => $oauthClient->name, 'login_background_image_uploaded' => true],
        );

        return response()->json([
            'data' => $oauthClient->fresh()?->makeHidden(['secret']),
            'preview_url' => route('login.preview', ['organization' => $oauthClient->organization_id, 'oauthClient' => $oauthClient]),
        ]);
    }

    /**
     * Delete application background image.
     *
     * Removes the uploaded background image from the application.
     */
    public function destroyBackgroundImage(
        Request $request,
        Organization $org_id,
        OAuthClient $app_id,
    ): JsonResponse {
        $organization = $org_id;
        $oauthClient = $app_id;
        $this->authorizeOrg($request, $organization, OrgPermission::ApplicationsWrite);
        $this->assertClientInOrganization($oauthClient, $organization);
        abort_if($oauthClient->isRevoked(), 404);

        $this->entitlements->assertLoginCustomization($organization);

        if ($this->isDemoSoft($request, DemoCapability::ApplicationLogo)) {
            $this->demoOverlay->put($request, $this->demoOverlay->applicationKey($oauthClient->id), [
                'login_background_image_url' => null,
            ]);

            return $this->demoSoftResponse([
                'data' => $this->presentClient($request, $oauthClient),
                'preview_url' => route('login.preview', ['organization' => $oauthClient->organization_id, 'oauthClient' => $oauthClient]),
            ]);
        }

        $this->assets->deleteManagedUrl($oauthClient->login_background_image_url);
        $oauthClient->update(['login_background_image_url' => null]);

        $this->auditLogger->log(
            AuditAction::OauthClientUpdated,
            $request->user(),
            $organization,
            OAuthClient::class,
            $oauthClient->id,
            ['name' => $oauthClient->name, 'login_background_image_removed' => true],
        );

        return response()->json([
            'data' => $oauthClient->fresh()?->makeHidden(['secret']),
            'preview_url' => route('login.preview', ['organization' => $oauthClient->organization_id, 'oauthClient' => $oauthClient]),
        ]);
    }

    private function applyOverlayToModel(Request $request, OAuthClient $oauthClient): void
    {
        $overlay = $this->demoOverlay->get($request, $this->demoOverlay->applicationKey($oauthClient->id));
        if ($overlay === null) {
            return;
        }

        $oauthClient->fill($overlay);
    }

    private function applyEmailTemplateOverlay(Request $request, EmailTemplate $template): void
    {
        $overlay = $this->demoOverlay->get($request, $this->demoOverlay->emailTemplateKey((string) $template->id));
        if ($overlay === null) {
            return;
        }

        $template->fill($overlay);
    }
}
