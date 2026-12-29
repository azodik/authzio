<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\EmailTemplateSlug;
use App\Enums\OrgPermission;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Concerns\HandlesDemoSoftMutations;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateEmailTemplateRequest;
use App\Models\EmailTemplate;
use App\Models\OAuthClient;
use App\Models\Organization;
use App\Services\AuditLogger;
use App\Services\Billing\PlanEntitlements;
use App\Services\Demo\DemoCapability;
use App\Services\Demo\DemoOverlay;
use App\Services\EmailTemplateRenderer;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Email templates', description: 'Preview and customize transactional email templates.', weight: 160)]
class EmailTemplateController extends Controller
{
    use AuthorizesOrganization;
    use HandlesDemoSoftMutations;

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly PlanEntitlements $entitlements,
        private readonly EmailTemplateRenderer $renderer,
        private readonly DemoOverlay $demoOverlay,
    ) {}

    /**
     * List email templates.
     *
     * Returns customizable email templates with their subjects and default content.
     */
    public function index(Request $request): JsonResponse
    {
        $organization = $this->resolveOrganizationWithPermission($request, OrgPermission::EmailTemplatesRead);
        $customizableSlugs = array_map(
            static fn (EmailTemplateSlug $slug): string => $slug->value,
            EmailTemplateSlug::organizationCustomizable(),
        );

        $templates = $organization->emailTemplates()
            ->whereIn('slug', $customizableSlugs)
            ->orderBy('name')
            ->get()
            ->map(function (EmailTemplate $template) use ($request) {
                $this->applyOverlay($request, $template);

                return $template;
            });

        return response()->json([
            'organization' => $organization->only(['id', 'name', 'slug']),
            'data' => $templates,
            'entitlements' => $this->entitlements->forOrganization($organization, $request->user()),
            'variables' => collect(EmailTemplateSlug::organizationCustomizable())
                ->mapWithKeys(fn (EmailTemplateSlug $slug) => [$slug->value => $slug->variables()])
                ->all(),
            'previews' => $templates->mapWithKeys(function (EmailTemplate $template) use ($request, $organization) {
                $preview = $this->renderer->preview(
                    $template,
                    $organization,
                    $this->legalClient($request, $organization),
                );

                return [$template->id => $preview];
            }),
        ]);
    }

    /**
     * Preview an email template.
     *
     * Renders the email template with the supplied variables without saving it.
     */
    public function preview(
        Request $request,
        Organization $org_id,
        EmailTemplate $template_id,
    ): JsonResponse {
        $organization = $org_id;
        $emailTemplate = $template_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EmailTemplatesRead);
        abort_unless($emailTemplate->organization_id === $organization->id, 404);
        $slug = EmailTemplateSlug::tryFrom($emailTemplate->slug);
        abort_if($slug === null || ! $slug->isOrganizationCustomizable(), 404);

        $this->applyOverlay($request, $emailTemplate);

        $subject = (string) $request->input('subject', $emailTemplate->subject);
        $bodyHtml = (string) $request->input('body_html', $emailTemplate->body_html);

        $draft = $emailTemplate->replicate();
        $draft->subject = $subject;
        $draft->body_html = $bodyHtml;

        return response()->json([
            'data' => $this->renderer->preview(
                $draft,
                $organization,
                $this->legalClient($request, $organization),
            ),
        ]);
    }

    /**
     * Update an email template.
     *
     * Saves a custom subject and body for a customizable email template.
     */
    public function update(
        UpdateEmailTemplateRequest $request,
        Organization $org_id,
        EmailTemplate $template_id,
    ): JsonResponse {
        $organization = $org_id;
        $emailTemplate = $template_id;
        $this->authorizeOrg($request, $organization, OrgPermission::EmailTemplatesWrite);
        abort_unless($emailTemplate->organization_id === $organization->id, 404);
        $slug = EmailTemplateSlug::tryFrom($emailTemplate->slug);
        abort_if($slug === null || ! $slug->isOrganizationCustomizable(), 404);
        $this->entitlements->assertEmailCustomization($organization);

        $payload = $request->validated();

        if ($this->isDemoSoft($request, DemoCapability::EmailTemplateUpdate)) {
            $this->demoOverlay->put(
                $request,
                $this->demoOverlay->emailTemplateKey((string) $emailTemplate->id),
                $payload,
            );
            $this->applyOverlay($request, $emailTemplate);

            return $this->demoSoftResponse([
                'data' => $emailTemplate,
                'preview' => $this->renderer->preview($emailTemplate, $organization),
            ]);
        }

        $emailTemplate->update($payload);

        $this->auditLogger->log(
            AuditAction::EmailTemplateUpdated,
            $request->user(),
            $organization,
            EmailTemplate::class,
            $emailTemplate->id,
            ['slug' => $emailTemplate->slug],
        );

        $fresh = $emailTemplate->fresh() ?? $emailTemplate;

        return response()->json([
            'data' => $fresh,
            'preview' => $this->renderer->preview(
                $fresh,
                $organization,
                $this->legalClient($request, $organization),
            ),
        ]);
    }

    private function legalClient(Request $request, Organization $organization): ?OAuthClient
    {
        $client = $organization->oauthClients()
            ->whereNull('revoked_at')
            ->orderBy('created_at')
            ->first();

        if ($client === null) {
            return null;
        }

        $overlay = $this->demoOverlay->get(
            $request,
            $this->demoOverlay->applicationKey($client->id),
        );
        if ($overlay !== null) {
            $client->fill($overlay);
        }

        return $client;
    }

    private function applyOverlay(Request $request, EmailTemplate $template): void
    {
        $overlay = $this->demoOverlay->get(
            $request,
            $this->demoOverlay->emailTemplateKey((string) $template->id),
        );
        if ($overlay === null) {
            return;
        }

        $template->fill($overlay);
    }
}
