<?php

namespace App\Console\Commands;

use App\Services\ProductImageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StandardizeProductImages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:standardize-images
        {--force : Re-process even images that are already 800x800 RGBA PNGs}
        {--png : Convert non-PNG product images to centered transparent 800x800 PNGs and sync database paths}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Standardize all product images into dead-centered 800x800 transparent RGBA PNGs';

    private const SKIP_NAMES = [
        'default.jpg',
        'default.png',
        'logo.png',
        'man-user.png',
        'user.png',
    ];

    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $convertPng = (bool) $this->option('png');

        $dirs = [
            storage_path('app/public/product'),
        ];

        $publicProductDir = public_path('storage/product');
        $storageReal = realpath($dirs[0]);
        $publicReal = realpath($publicProductDir);
        if ($publicReal && $publicReal !== $storageReal && is_dir($publicReal)) {
            $dirs[] = $publicReal;
        }

        // Protect any non-product company/profile images that live in the same folder
        $excludedRelatives = $this->collectNonProductRelatives();

        $processed = 0;
        $converted = 0;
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

                $basename = basename($file);
                if (
                    in_array($basename, self::SKIP_NAMES, true)
                    || str_starts_with($basename, 'certificate')
                    || str_starts_with($basename, 'if_Google_Play')
                    || isset($excludedRelatives['product/' . $basename])
                ) {
                    $skipped++;
                    continue;
                }

                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'jfif'], true)) {
                    $skipped++;
                    continue;
                }

                if ($convertPng && $ext !== 'png') {
                    if (ProductImageService::convertFileToPng($file)) {
                        $converted++;
                        $processed++;
                    } else {
                        $failed++;
                        $this->warn("Failed PNG conversion: {$basename}");
                    }
                    continue;
                }

                if (!$force && ProductImageService::isAlreadyStandardizedPng($file)) {
                    $skipped++;
                    continue;
                }

                if ($convertPng) {
                    $ok = ProductImageService::convertFileToPng($file) !== null;
                } else {
                    $ok = ProductImageService::standardizeFileInPlace($file);
                }

                if ($ok) {
                    $processed++;
                } else {
                    $failed++;
                    $this->warn("Skipped/unreadable: {$basename}");
                }
            }
        }

        $dbUpdated = 0;
        if ($convertPng) {
            $dbUpdated = $this->syncDatabasePathsToPng($dirs[0]);
        }

        $this->info("Done! Processed: {$processed} (converted to PNG: {$converted}), Skipped: {$skipped}, DB rows synced: {$dbUpdated}, Failed: {$failed}");
        return 0;
    }

    /**
     * Collects company logos/banners and user profile photos stored inside product/ so they are never modified.
     *
     * @return array<string, bool>
     */
    protected function collectNonProductRelatives(): array
    {
        $skip = [];
        try {
            if (Schema::hasTable('companies')) {
                foreach (['photo', 'logo'] as $col) {
                    if (Schema::hasColumn('companies', $col)) {
                        $vals = DB::table('companies')->whereNotNull($col)->pluck($col);
                        foreach ($vals as $v) {
                            $norm = $this->normalizeRelative((string) $v);
                            if ($norm !== '') {
                                $skip[$norm] = true;
                            }
                        }
                    }
                }
            }
            if (Schema::hasTable('users') && Schema::hasColumn('users', 'profilephoto')) {
                $vals = DB::table('users')->whereNotNull('profilephoto')->pluck('profilephoto');
                foreach ($vals as $v) {
                    $norm = $this->normalizeRelative((string) $v);
                    if ($norm !== '') {
                        $skip[$norm] = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            // DB may not be reachable in offline builds; filename heuristics still protect defaults
        }
        return $skip;
    }

    protected function normalizeRelative(string $raw): string
    {
        $clean = ltrim(trim($raw), '/');
        if (str_starts_with($clean, 'storage/app/public/')) {
            $clean = substr($clean, strlen('storage/app/public/'));
        } elseif (str_starts_with($clean, 'storage/')) {
            $clean = substr($clean, strlen('storage/'));
        }
        return $clean;
    }

    protected function resolvePngReplacement(?string $rawPath, string $productDir): ?string
    {
        if (empty($rawPath)) {
            return null;
        }
        $clean = $this->normalizeRelative($rawPath);
        if (!str_starts_with($clean, 'product/')) {
            return null;
        }
        $filename = substr($clean, strlen('product/'));
        $info = pathinfo($filename);
        $ext = strtolower($info['extension'] ?? '');
        if ($ext === '' || $ext === 'png' || in_array($filename, self::SKIP_NAMES, true)) {
            return null;
        }
        $pngFilename = $info['filename'] . '.png';
        if (is_file($productDir . DIRECTORY_SEPARATOR . $pngFilename)) {
            return 'product/' . $pngFilename;
        }
        return null;
    }

    protected function syncDatabasePathsToPng(string $productDir): int
    {
        if (!is_dir($productDir)) {
            return 0;
        }

        $updated = 0;

        if (Schema::hasTable('products')) {
            $hasHome = Schema::hasColumn('products', 'home_image');
            $hasColor = Schema::hasColumn('products', 'colorimage');

            DB::table('products')->orderBy('id')->chunkById(200, function ($rows) use ($productDir, $hasHome, $hasColor, &$updated) {
                foreach ($rows as $row) {
                    $patch = [];
                    if ($newImg = $this->resolvePngReplacement($row->image ?? null, $productDir)) {
                        $patch['image'] = $newImg;
                    }
                    if ($hasHome && ($newHome = $this->resolvePngReplacement($row->home_image ?? null, $productDir))) {
                        $patch['home_image'] = $newHome;
                    }
                    if ($hasColor && ($newColor = $this->resolvePngReplacement($row->colorimage ?? null, $productDir))) {
                        $patch['colorimage'] = $newColor;
                    }
                    if (!empty($row->multipleimages)) {
                        $gallery = json_decode((string) $row->multipleimages, true);
                        if (is_array($gallery)) {
                            $changed = false;
                            $mapped = [];
                            foreach ($gallery as $item) {
                                if (is_string($item) && ($newItem = $this->resolvePngReplacement($item, $productDir))) {
                                    $mapped[] = $newItem;
                                    $changed = true;
                                } else {
                                    $mapped[] = $item;
                                }
                            }
                            if ($changed) {
                                $patch['multipleimages'] = json_encode($mapped);
                            }
                        }
                    }

                    if (!empty($patch)) {
                        DB::table('products')->where('id', $row->id)->update($patch);
                        $updated++;
                    }
                }
            });
        }

        foreach ([
            ['product_variants', 'image'],
            ['orderdetail', 'productimage'],
            ['wishlist', 'productimage'],
        ] as [$table, $col]) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $col)) {
                continue;
            }
            DB::table($table)->whereNotNull($col)->orderBy('id')->chunkById(200, function ($rows) use ($table, $col, $productDir, &$updated) {
                foreach ($rows as $row) {
                    if ($newVal = $this->resolvePngReplacement($row->{$col}, $productDir)) {
                        DB::table($table)->where('id', $row->id)->update([$col => $newVal]);
                        $updated++;
                    }
                }
            });
        }

        return $updated;
    }
}
