<?php

namespace App\Console\Commands;

use App\Services\ProductImageService;
use Illuminate\Console\Command;

class StandardizeProductImages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:standardize-images {--force : Re-process even images that are already 800x800}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Standardize all existing product images to 800x800 square with plain white background';

    public function handle(): int
    {
        $force = (bool) $this->option('force');

        $dirs = [
            storage_path('app/public/product'),
        ];

        $publicProductDir = public_path('storage/product');
        $storageReal = realpath($dirs[0]);
        $publicReal = realpath($publicProductDir);
        if ($publicReal && $publicReal !== $storageReal && is_dir($publicReal)) {
            $dirs[] = $publicReal;
        }

        if (!extension_loaded('gd') && !class_exists(\Imagick::class)) {
            $this->error('Neither GD nor Imagick PHP extension is enabled in this runtime.');
            return 1;
        }

        $processed = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                $this->warn("Directory not found: {$dir}");
                continue;
            }

            $files = glob($dir . DIRECTORY_SEPARATOR . '*') ?: [];
            $this->info("Scanning {$dir} (" . count($files) . " files)...");

            foreach ($files as $file) {
                if (!is_file($file)) {
                    continue;
                }
                if (!$force && ProductImageService::isAlreadyStandardized($file)) {
                    $skipped++;
                    continue;
                }
                if (ProductImageService::standardizeFileInPlace($file)) {
                    $processed++;
                } else {
                    $failed++;
                    $this->warn("Skipped/unreadable: " . basename($file));
                }
            }
        }

        $this->info("Done! Processed: {$processed}, Skipped (already 800x800): {$skipped}, Unreadable/Failed: {$failed}");
        return 0;
    }
}
