<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ClearExpiredOtps extends Command
{
    protected $signature = 'otp:cleanup
        {--hours=1 : Max age in hours before OTP is considered expired}
        {--dry-run : Show what would be deleted without deleting}
    ';

    protected $description = 'Delete expired OTP entries from password_reset_tokens and phone_otps';

    public function handle()
    {
        $hours = (int)($this->option('hours') ?? 1);
        $dryRun = (bool)$this->option('dry-run');

        $cutoff = now()->subHours($hours);
        $this->info("Deleting OTP tokens older than {$hours} hours (before {$cutoff->toDateTimeString()})");

        $prtQuery = DB::table('password_reset_tokens')->where('created_at', '<', $cutoff);
        $prtTotal = $prtQuery->count();

        // phone_otps rows carry an explicit expires_at (TTL 60 minutes).
        $poQuery = DB::table('phone_otps')->where('expires_at', '<', now());
        $poTotal = $poQuery->count();

        $total = $prtTotal + $poTotal;

        if ($total === 0) {
            $this->info('No expired OTP tokens to clean up.');
            return 0;
        }

        $this->info("Found {$total} expired OTP token(s) to delete ({$prtTotal} reset tokens, {$poTotal} phone OTPs).");

        if ($dryRun) {
            $this->line("DRY-RUN: {$total} expired OTP token(s) would be deleted.");
            return 0;
        }

        $prtDeleted = $prtQuery->delete();
        $poDeleted = $poQuery->delete();
        $this->info("Deleted {$prtDeleted} reset token(s) and {$poDeleted} phone OTP(s).");

        Log::info('Cleaned up expired OTP tokens', ['password_reset_tokens' => $prtDeleted, 'phone_otps' => $poDeleted]);

        return 0;
    }
}
