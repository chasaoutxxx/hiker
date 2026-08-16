<?php

namespace App\Console\Commands;

use App\Domain\Booking\Models\Booking;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PruneBookings extends Command
{
    protected $signature = 'bookings:prune
        {--months= : Number of months to retain (overrides config)}
        {--scope=soft_deleted : Scope of bookings to prune (soft_deleted, cancelled_completed, all_old)}
        {--dry-run : Show what would be deleted without deleting}
        {--cascade : Also delete related records (payments, members, tickets, rentals, coupons, review, revenue)}
        {--anonymize : Remove PII from related records instead of deleting}
        {--limit= : Maximum items to process in one run}
    ';

    protected $description = 'Permanently prune old bookings (soft-deleted or by status)';

    public function handle()
    {
        $months = (int)($this->option('months') ?? config('cleanup.booking_retention_months', 12));
        $scope = $this->option('scope') ?? 'soft_deleted';
        $dryRun = (bool)$this->option('dry-run');
        $cascade = (bool)$this->option('cascade');
        $anonymize = (bool)$this->option('anonymize');
        $limit = $this->option('limit') ? (int)$this->option('limit') : null;

        $this->info("Prune bookings older than {$months} months. Scope: {$scope}. Dry-run: " . ($dryRun ? 'yes' : 'no'));

        $cutoff = now()->subMonths($months);

        if ($scope === 'cancelled_completed') {
            $query = Booking::withTrashed()
                ->whereIn('status', ['cancelled', 'dibatalkan', 'completed', 'selesai', 'ditolak', 'expired'])
                ->where('created_at', '<=', $cutoff)
                ->orderBy('created_at');
        } elseif ($scope === 'all_old') {
            $query = Booking::withTrashed()
                ->where('created_at', '<=', $cutoff)
                ->orderBy('created_at');
        } else { // default: soft_deleted
            $query = Booking::onlyTrashed()
                ->where('deleted_at', '<=', $cutoff)
                ->orderBy('deleted_at');
        }
        if ($limit) {
            $query->limit($limit);
        }

        $total = $query->count();

        if ($total === 0) {
            $this->info('No bookings found to prune.');
            return 0;
        }

        $this->info("Found {$total} booking(s) to prune.");

        // Dry-run: show sample IDs and exit
        if ($dryRun) {
            $sample = $query->pluck('id')->take(50)->all();
            $this->line('Sample IDs: ' . implode(', ', $sample));
            $this->writeLog("[DRY-RUN] Found {$total} bookings to prune. Sample IDs: " . implode(',', $sample));
            return 0;
        }

        $chunkSize = (int)config('cleanup.prune_chunk_size', 200);

        $processed = 0;

        $query->chunkById($chunkSize, function ($bookings) use (&$processed, $cascade, $anonymize) {
            foreach ($bookings as $booking) {
                DB::transaction(function () use ($booking, $cascade, $anonymize, &$processed) {
                    try {
                        if ($cascade) {
                            // Payments: delete files then force delete
                            foreach ($booking->payments as $payment) {
                                if (!empty($payment->proof_of_transfer)) {
                                    try {
                                        Storage::delete($payment->proof_of_transfer);
                                    } catch (\Exception $e) {
                                        Log::warning('Failed to delete payment file: ' . $e->getMessage());
                                    }
                                }
                                $payment->forceDelete();
                            }

                            // Members: delete files if any, then delete rows
                            foreach ($booking->members as $member) {
                                if (!empty($member->ktp_path)) {
                                    try { Storage::delete($member->ktp_path); } catch (\Exception $e) { Log::warning($e->getMessage()); }
                                }
                                if (!empty($member->health_certificate_path)) {
                                    try { Storage::delete($member->health_certificate_path); } catch (\Exception $e) { Log::warning($e->getMessage()); }
                                }
                                $member->forceDelete();
                            }

                            // Other related records
                            $booking->tickets()->forceDelete();
                            $booking->rentals()->forceDelete();
                            $booking->coupons()->forceDelete();
                            if ($booking->review) $booking->review()->forceDelete();
                            if ($booking->revenue) $booking->revenue()->forceDelete();

                            $booking->forceDelete();
                            $this->writeLog("Pruned booking id={$booking->id} (cascade)");
                        } elseif ($anonymize) {
                            // Remove PII from members and payments but keep records for audit
                            foreach ($booking->payments as $payment) {
                                if (!empty($payment->proof_of_transfer)) {
                                    try { Storage::delete($payment->proof_of_transfer); } catch (\Exception $e) { Log::warning($e->getMessage()); }
                                }
                                $payment->payment_details = null;
                                $payment->proof_of_transfer = null;
                                $payment->save();
                            }
                            foreach ($booking->members as $member) {
                                if (!empty($member->ktp_path)) {
                                    try { Storage::delete($member->ktp_path); } catch (\Exception $e) { Log::warning($e->getMessage()); }
                                }
                                if (!empty($member->health_certificate_path)) {
                                    try { Storage::delete($member->health_certificate_path); } catch (\Exception $e) { Log::warning($e->getMessage()); }
                                }
                                $member->name = null;
                                $member->nik = null;
                                $member->phone = null;
                                $member->address = null;
                                $member->ktp_path = null;
                                $member->health_certificate_path = null;
                                $member->save();
                            }

                            // Finally, force delete the booking row but keep anonymized related records? To retain audit, we keep booking but remove identifying fields
                            // We'll soft-delete permanently by forceDeleting booking while members/payments are anonymized above.
                            $booking->forceDelete();
                            $this->writeLog("Pruned booking id={$booking->id} (anonymized)");
                        } else {
                            // Default: delete booking row only (forceDelete)
                            $booking->forceDelete();
                            $this->writeLog("Pruned booking id={$booking->id}");
                        }

                        $processed++;
                    } catch (\Exception $e) {
                        Log::error('Failed to prune booking id=' . $booking->id . ' : ' . $e->getMessage());
                        $this->writeLog('ERROR pruning booking id=' . $booking->id . ' : ' . $e->getMessage());
                    }
                });
            }
        });

        $this->info("Prune complete. Processed {$processed} booking(s).");
        $this->writeLog("Prune complete. Processed {$processed} booking(s).");

        return 0;
    }

    private function writeLog(string $line): void
    {
        $path = storage_path('logs/bookings-prune.log');
        $ts = now()->toDateTimeString();
        @file_put_contents($path, "[{$ts}] {$line}\n", FILE_APPEND | LOCK_EX);
    }
}
