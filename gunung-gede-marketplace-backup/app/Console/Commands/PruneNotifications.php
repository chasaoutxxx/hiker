<?php

namespace App\Console\Commands;

use App\Domain\Settings\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PruneNotifications extends Command
{
    protected $signature = 'notifications:prune
        {--months= : Number of months to retain (overrides config)}
        {--dry-run : Show what would be deleted without deleting}
        {--force : Skip confirmation prompt}
    ';

    protected $description = 'Delete notifications older than specified months';

    public function handle()
    {
        $months = (int)($this->option('months') ?? Setting::getValue('notification_retention_months', '6'));
        $dryRun = (bool)$this->option('dry-run');
        $force = (bool)$this->option('force');

        $cutoff = now()->subMonths($months);
        $this->info("Deleting notifications older than {$months} months (before {$cutoff->toDateTimeString()})");

        $query = DB::table('notifications')->where('created_at', '<', $cutoff);
        $total = $query->count();

        if ($total === 0) {
            $this->info('No old notifications to prune.');
            return 0;
        }

        $this->info("Found {$total} notification(s) to delete.");

        if ($dryRun) {
            $this->line("DRY-RUN: {$total} notifications would be deleted.");
            $this->writeLog("[DRY-RUN] Found {$total} notifications to prune cutoff={$cutoff->toDateTimeString()}");
            return 0;
        }

        if (!$force && !$this->confirm("Delete {$total} old notifications?")) {
            $this->info('Cancelled.');
            return 0;
        }

        $deleted = $query->delete();
        $this->info("Deleted {$deleted} old notification(s).");
        $this->writeLog("Pruned {$deleted} notifications older than {$months} months");

        return 0;
    }

    private function writeLog(string $line): void
    {
        $path = storage_path('logs/notifications-prune.log');
        $ts = now()->toDateTimeString();
        @file_put_contents($path, "[{$ts}] {$line}\n", FILE_APPEND | LOCK_EX);
    }
}
