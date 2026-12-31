<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\OrgPermission;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessOrganizationImportJob;
use App\Models\ImportJob;
use App\Models\Organization;
use App\Services\AuditLogger;
use App\Services\Organization\OrganizationTransferService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

#[Group('Import & export', description: 'Export and restore organization configuration, members, applications, end users, SSO, templates, and webhooks.', weight: 95)]
class OrganizationTransferController extends Controller
{
    use AuthorizesOrganization;

    public function __construct(
        private readonly OrganizationTransferService $transfer,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function export(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);

        $data = $this->transfer->export($organization);
        $filename = 'authzio-'.$organization->slug.'-'.now()->format('Ymd-His').'.json';

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function importSample(Request $request, Organization $org_id): JsonResponse
    {
        $this->authorizeOrg($request, $org_id, OrgPermission::SettingsWrite);

        return response()->json([
            'data' => [
                'format' => 'authzio.organization.export.v1',
                'organization' => ['name' => 'Acme Auth'],
                'roles' => [
                    ['name' => 'Support', 'slug' => 'support', 'permissions' => ['end_users.read']],
                ],
                'members' => [
                    ['email' => 'admin@example.com', 'name' => 'Admin User', 'role' => 'admin', 'status' => 'active'],
                ],
                'applications' => [
                    [
                        'name' => 'Internal App',
                        'application_type' => 'web',
                        'redirect_uris' => ['https://app.example.com/callback'],
                        'grant_types' => ['authorization_code', 'refresh_token'],
                        'is_confidential' => true,
                    ],
                ],
                'end_users' => [
                    [
                        'email' => 'user@example.com',
                        'name' => 'Example User',
                        'email_verified' => true,
                        'is_active' => true,
                        'applications' => ['Internal App'],
                    ],
                ],
            ],
        ]);
    }

    public function import(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);

        $payload = $this->payloadFromRequest($request);
        if (! isset($payload['organization']) && ! isset($payload['roles']) && ! isset($payload['applications']) && ! isset($payload['end_users']) && ! isset($payload['members'])) {
            throw ValidationException::withMessages(['data' => ['Import payload does not contain any recognized sections.']]);
        }

        $dryRun = $request->boolean('dry_run');
        $async = $request->boolean('async');

        if ($async && ! $dryRun) {
            $job = ImportJob::query()->create([
                'organization_id' => $organization->id,
                'user_id' => $request->user()?->id,
                'type' => 'organization',
                'status' => 'pending',
                'options' => ['payload' => $payload],
            ]);
            ProcessOrganizationImportJob::dispatch($job->id);

            return response()->json([
                'data' => $this->presentJob($job->fresh() ?? $job),
                'message' => __('Import queued.'),
            ], 202);
        }

        $report = $this->transfer->import($organization, $payload, $dryRun);
        $this->auditLogger->log(AuditAction::ImportCompleted, $request->user(), $organization, Organization::class, $organization->id, [
            'dry_run' => $dryRun,
            'report' => $report,
        ]);

        return response()->json([
            'data' => $report,
            'message' => $dryRun ? __('Dry run completed.') : __('Import completed.'),
        ]);
    }

    public function showImportJob(Request $request, Organization $org_id, ImportJob $job_id): JsonResponse
    {
        $organization = $org_id;
        $job = $job_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);
        abort_unless($job->organization_id === $organization->id, 404);

        return response()->json(['data' => $this->presentJob($job)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadFromRequest(Request $request): array
    {
        if ($request->hasFile('file')) {
            $request->validate([
                'file' => ['required', 'file', 'mimes:json,txt', 'max:5120'],
            ]);
            /** @var UploadedFile $file */
            $file = $request->file('file');
            $decoded = json_decode((string) file_get_contents($file->getRealPath()), true);
            if (! is_array($decoded)) {
                throw ValidationException::withMessages(['file' => ['The uploaded file is not valid JSON.']]);
            }

            return $decoded;
        }

        $data = $request->input('data');
        if (is_array($data)) {
            return $data;
        }

        return $request->except(['dry_run', 'async']);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentJob(ImportJob $job): array
    {
        return [
            'id' => $job->id,
            'status' => $job->status,
            'type' => $job->type,
            'report' => $job->report,
            'error' => $job->error,
            'started_at' => $job->started_at,
            'completed_at' => $job->completed_at,
            'created_at' => $job->created_at,
        ];
    }
}
