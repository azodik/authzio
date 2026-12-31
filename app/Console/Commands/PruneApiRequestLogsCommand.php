<?php

namespace App\Console\Commands;

use App\Models\ApiRequestLog;
use Illuminate\Console\Command;

class PruneApiRequestLogsCommand extends Command
{
    protected $signature = 'authzio:prune-api-logs {--days=90 : Keep logs newer than this many days} {--dry-run : Report how many rows would be deleted}';

    protected $description = 'Delete expired API request trace logs';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);
        $query = ApiRequestLog::query()->where('created_at', '<', $cutoff);

        if ((bool) $this->option('dry-run')) {
            $this->info("Would delete {$query->count()} API request logs older than {$days} days.");

            return self::SUCCESS;
        }

        $deleted = $query->delete();
        $this->info("Deleted {$deleted} API request logs older than {$days} days.");

        return self::SUCCESS;
    }
}
