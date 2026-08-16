<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;

class ImagesRecompress extends Command
{
    protected $signature = 'images:recompress
        {--dry-run : Show what would be done without modifying}
        {--dir=* : Specific subdirectories to process (e.g. --dir=settings/gallery --dir=banners)}
        {--force : Recompress even if dimensions are already within target limits}';

    protected $description = 'Re-compress existing images with optimal quality & dimensions';

    protected array $configs = [
        'settings/gallery'    => [600, 600, 70],

        'basecamps/covers'    => [800, 800, 75],
        'basecamps/gallery'   => [800, 800, 75],
        'basecamps/logos'     => [400, 400, 80],
        'trails/covers'       => [800, 800, 75],
        'trails/gallery'      => [800, 800, 75],
        'articles'            => [800, 800, 75],
        'merchandise'         => [600, 600, 75],
        'merchandise/covers'  => [600, 600, 70],
        'payment-proofs'      => [800, 800, 70],
        'payments/proofs'     => [800, 800, 70],
        'uploads/health_certs'=> [600, 600, 65],
        'uploads/ktp'         => [600, 600, 65],
        'ktp'                 => [600, 600, 65],
    ];

    public function handle(): int
    {
        $dirs = $this->option('dir') ?: array_keys($this->configs);
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        $totalOrig = 0;
        $totalNew = 0;
        $totalFiles = 0;
        $skipped = 0;

        foreach ($dirs as $dir) {
            if (!isset($this->configs[$dir])) {
                $this->warn("Unknown directory: $dir, skipping.");
                continue;
            }
            [$maxW, $maxH, $quality] = $this->configs[$dir];

            if (!Storage::disk('public')->exists($dir)) {
                $this->warn("Directory does not exist: $dir");
                continue;
            }

            $files = Storage::disk('public')->files($dir);
            $files = array_filter($files, fn($f) => preg_match('/\.(webp|jpe?g|png)$/i', $f));
            $fileCount = count($files);

            if ($fileCount === 0) {
                $this->line("  $dir: no image files found.");
                continue;
            }

            $this->info("Processing $dir ($fileCount files, target: {$maxW}x{$maxH}, q{$quality})");

            $manager = ImageManager::gd();

            foreach ($files as $file) {
                $fullPath = Storage::disk('public')->path($file);
                $origSize = filesize($fullPath);

                try {
                    $image = $manager->read($fullPath);
                    $w = $image->width();
                    $h = $image->height();

                    // Skip if already within bounds, unless --force
                    if (!$force && $w <= $maxW && $h <= $maxH) {
                        $skipped++;
                        continue;
                    }

                    if ($image->width() > $maxW) {
                        $image->scale(width: $maxW);
                    }
                    if ($image->height() > $maxH) {
                        $image->scale(height: $maxH);
                    }

                    $encoded = $image->toWebp($quality);
                    $newSize = strlen($encoded);

                    $totalOrig += $origSize;
                    $totalNew += $newSize;
                    $totalFiles++;

                    if ($dryRun) {
                        $saved = $origSize - $newSize;
                        $pct = $origSize > 0 ? round(100 * $saved / $origSize) : 0;
                        $this->line("  [DRY-RUN] $file  {$this->fmt($origSize)} → {$this->fmt($newSize)} (-{$pct}%)");
                    } else {
                        Storage::disk('public')->put($file, $encoded);
                        $saved = $origSize - $newSize;
                        $pct = $origSize > 0 ? round(100 * $saved / $origSize) : 0;
                        $this->line("  OK $file  {$this->fmt($origSize)} → {$this->fmt($newSize)} (-{$pct}%)");
                    }
                } catch (\Exception $e) {
                    $this->warn("  FAIL $file: " . $e->getMessage());
                }
            }
        }

        $summary = "Processed: $totalFiles files";
        if ($dryRun) {
            $this->info("DRY-RUN: $summary. Skipped (already small): $skipped. Estimated savings: {$this->fmt($totalOrig - $totalNew)}");
        } else {
            $this->info("$summary. Skipped (already small): $skipped. Total savings: {$this->fmt($totalOrig - $totalNew)}");
        }

        return 0;
    }

    private function fmt(int $bytes): string
    {
        if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
        if ($bytes >= 1024) return round($bytes / 1024, 1) . ' KB';
        return $bytes . ' B';
    }
}
