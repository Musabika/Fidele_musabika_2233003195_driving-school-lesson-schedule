<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;

/** Keeps the audit trail from growing forever. Runs daily from the scheduler. */
class PruneActivityLog extends Command
{
    protected $signature = 'activity:prune {--days=180 : Delete entries older than this many days}';

    protected $description = 'Delete old activity log entries';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $deleted = ActivityLog::where('created_at', '<', now()->subDays($days))->delete();

        $this->components->info("Deleted {$deleted} activity ".str('entry')->plural($deleted)." older than {$days} days.");

        return self::SUCCESS;
    }
}
