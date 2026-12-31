<?php

namespace App\Jobs;

use App\Models\ImportJob;
use App\Services\Organization\OrganizationTransferService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProcessOrganizationImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly string $importJobId) {}

    public function handle(OrganizationTransferService $transfer): void
    {
        $job = ImportJob::query()->with('organization')->find($this->importJobId);
        if ($job === null || $job->organization === null) {
            return;
        }

        $job->update(['status' => 'running', 'started_at' => now()]);

        try {
            $rawOptions = $job->getAttribute('options');
            $options = is_array($rawOptions) ? $rawOptions : [];
            $payload = isset($options['payload']) && is_array($options['payload']) ? $options['payload'] : [];
            $report = $transfer->import($job->organization, $payload, (bool) ($options['dry_run'] ?? false));
            $job->update([
                'status' => 'completed',
                'report' => $report,
                'completed_at' => now(),
            ]);
        } catch (Throwable $exception) {
            $job->update([
                'status' => 'failed',
                'error' => $exception->getMessage(),
                'completed_at' => now(),
            ]);
        }
    }
}
