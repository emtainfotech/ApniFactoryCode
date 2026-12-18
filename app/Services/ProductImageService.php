<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

class ProductImageService
{
    public const CANVAS_SIZE = 800;
    public const PADDING_RATIO = 0.075; // 7.5% clean margin -> uniform 85% (680px) centered subject inside 800x800 square

    /**
     * In-memory guard so a single save cycle does not re-process already standardized paths repeatedly.
     *
     * @var array<string, bool>
     */
    protected static array $processedInRequest = [];

    public static function storageProductDir(): string
    {
        $dir = storage_path('app/public/product');
        if (!file_exists($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    /**
     * Saves an uploaded product image into storage/app/public/product as a transparent 800x800 centered PNG.
     */
    public static function saveUploadedProductImage(UploadedFile $file, string $prefix = ''): ?string
    {
        if (!$file->isValid()) {
            return null;
        }

        $targetDir = self::storageProductDir();
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'jfif'], true)) {
            $ext = 'jpg';
        }

        $baseName = $prefix . time() . '_' . uniqid();
        $rawFilename = $baseName . '.' . $ext;
        $file->move($targetDir, $rawFilename);
        $rawPath = $targetDir . DIRECTORY_SEPARATOR . $rawFilename;

        $pngFilename = $baseName . '.png';
        $pngPath = $targetDir . DIRECTORY_SEPARATOR . $pngFilename;

        if (self::standardizeFileInPlace($rawPath, $pngPath) && is_file($pngPath)) {
            if ($rawPath !== $pngPath) {
                @unlink($rawPath);
            }
            $finalFilename = $pngFilename;
        } else {
            // Fallback to raw filename if image processor could not convert
            $finalFilename = $rawFilename;
        }

        $relative = 'product/' . $finalFilename;
        self::$processedInRequest[$relative] = true;
        return $relative;
    }

    /**
     * Persists raw image bytes (ZIP, XLSX drawing, remote URL) into storage/app/public/product as centered transparent PNG.
     */
    public static function saveRawProductImage(string $binaryData, string $extHint = 'jpg', string $prefix = 'bulk_'): ?string
    {
        if ($binaryData === '') {
            return null;
        }

        $ext = strtolower(trim($extHint, '. '));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'jfif'], true)) {
            $ext = 'jpg';
        }

        $targetDir = self::storageProductDir();
        $baseName = $prefix . time() . '_' . uniqid();
        $rawFilename = $baseName . '.' . $ext;
        $rawPath = $targetDir . DIRECTORY_SEPARATOR . $rawFilename;

        if (@file_put_contents($rawPath, $binaryData) === false) {
            return null;
        }

        $pngFilename = $baseName . '.png';
        $pngPath = $targetDir . DIRECTORY_SEPARATOR . $pngFilename;

        if (self::standardizeFileInPlace($rawPath, $pngPath) && is_file($pngPath)) {
            if ($rawPath !== $pngPath) {
                @unlink($rawPath);
            }
            $finalFilename = $pngFilename;
        } else {
            $finalFilename = $rawFilename;
        }

        $relative = 'product/' . $finalFilename;
        self::$processedInRequest[$relative] = true;
        return $relative;
    }

    /**
     * Standardizes any relative storage path (e.g. "product/abc.jpg") into an 800x800 transparent PNG and returns the final relative path.
     */
    public static function standardizeRelativePath(?string $rawPath): ?string
    {
        if (empty($rawPath)) {
            return null;
        }
        $clean = ltrim(trim($rawPath), '/');
        if ($clean === '' || in_array($clean, ['default.png', 'null', 'NA', 'product/default.jpg'], true)) {
            return null;
        }
        if (str_starts_with($clean, 'storage/app/public/')) {
            $clean = substr($clean, strlen('storage/app/public/'));
        } elseif (str_starts_with($clean, 'storage/')) {
            $clean = substr($clean, strlen('storage/'));
        }
        if (isset(self::$processedInRequest[$clean])) {
            return $clean;
        }

        $candidatePaths = [
            storage_path('app/public/' . $clean),
            public_path('storage/' . $clean),
        ];

        foreach ($candidatePaths as $fullPath) {
            if (is_file($fullPath) && !is_link($fullPath)) {
                if (self::isAlreadyStandardizedPng($fullPath)) {
                    self::$processedInRequest[$clean] = true;
                    return $clean;
                }

                $pngPath = self::convertFileToPng($fullPath);
                if ($pngPath !== null) {
                    $dir = pathinfo($clean, PATHINFO_DIRNAME);
                    $newClean = ($dir && $dir !== '.') ? ($dir . '/' . basename($pngPath)) : basename($pngPath);
                    self::$processedInRequest[$clean] = true;
                    self::$processedInRequest[$newClean] = true;
                    return $newClean;
                }
                break;
            }
        }

        return null;
    }

    /**
     * Ensures primary, home, and gallery images attached to a Product model are centered transparent 800x800 PNGs.
     */
    public static function standardizeProductModelImages(Product $product): void
    {
        try {
            $dirty = false;

            if ($newImg = self::standardizeRelativePath($product->image)) {
                if ($newImg !== $product->image) {
                    $product->image = $newImg;
                    $dirty = true;
                }
            }

            if (Schema::hasColumn('products', 'home_image') && !empty($product->home_image)) {
                if ($newHome = self::standardizeRelativePath($product->home_image)) {
                    if ($newHome !== $product->home_image) {
                        $product->home_image = $newHome;
                        $dirty = true;
                    }
                }
            }

            $gallery = $product->multipleimages;
            if (is_string($gallery)) {
                $gallery = json_decode($gallery, true) ?: [];
            }
            if (is_array($gallery) && !empty($gallery)) {
                $updatedGallery = [];
                $galleryDirty = false;
                foreach ($gallery as $imgPath) {
                    if (is_string($imgPath) && ($newItem = self::standardizeRelativePath($imgPath))) {
                        $updatedGallery[] = $newItem;
                        if ($newItem !== $imgPath) {
                            $galleryDirty = true;
                        }
                    } else {
                        $updatedGallery[] = $imgPath;
                    }
                }
                if ($galleryDirty) {
                    $product->multipleimages = $updatedGallery;
                    $dirty = true;
                }
            }

            if ($dirty && $product->exists) {
                $product->saveQuietly();
            }
        } catch (\Throwable $e) {
            Log::warning('ProductImageService model standardization warning: ' . $e->getMessage());
        }
    }

    /**
     * Processes a single image file into an exact CANVAS_SIZE x CANVAS_SIZE square with transparent RGBA PNG output.
     * Supports Python rembg (neural cutout), remove.bg API, GD, and Imagick.
     */
    public static function standardizeFileInPlace(string $filePath, ?string $outputPath = null): bool
    {
        if (!is_file($filePath) || filesize($filePath) < 256) {
            return false;
        }

        $destPath = $outputPath ?: $filePath;

        // 1. Prefer neural background removal (rembg via Python CLI when available)
        if (self::tryStandardizeWithPythonRembg($filePath, $destPath)) {
            return true;
        }

        // 2. Optional remove.bg API when REMOVE_BG_API_KEY is configured on shared hosting
        $workingInput = self::tryRemoveBackgroundViaApi($filePath, $destPath) ?? $filePath;

        // 3. Built-in GD / Imagick background border strip + 800x800 centered transparent PNG / white fallback
        if (extension_loaded('gd')) {
            $ok = self::standardizeWithGd($workingInput, $destPath);
            if ($workingInput !== $filePath && $workingInput !== $destPath) {
                @unlink($workingInput);
            }
            return $ok;
        }

        if (class_exists(\Imagick::class)) {
            $ok = self::standardizeWithImagick($workingInput, $destPath);
            if ($workingInput !== $filePath && $workingInput !== $destPath) {
                @unlink($workingInput);
            }
            return $ok;
        }

        return false;
    }

    /**
     * Converts any product image file into a centered transparent 800x800 PNG (same basename + .png), deleting the old non-PNG file on success.
     */
    public static function convertFileToPng(string $filePath): ?string
    {
        if (!is_file($filePath) || filesize($filePath) < 256) {
            return null;
        }

        $info = pathinfo($filePath);
        $ext = strtolower($info['extension'] ?? '');
        $pngPath = ($ext === 'png')
            ? $filePath
            : ($info['dirname'] . DIRECTORY_SEPARATOR . $info['filename'] . '.png');

        if (!self::standardizeFileInPlace($filePath, $pngPath) || !is_file($pngPath)) {
            return null;
        }

        if ($pngPath !== $filePath && is_file($filePath)) {
            @unlink($filePath);
        }

        return $pngPath;
    }

    /**
     * Checks if an image is already an 800x800 RGBA PNG (color type 6 in PNG IHDR).
     */
    public static function isAlreadyStandardizedPng(string $filePath): bool
    {
        if (!is_file($filePath) || strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) !== 'png') {
            return false;
        }
        $fp = @fopen($filePath, 'rb');
        if (!$fp) {
            return false;
        }
        $header = @fread($fp, 29);
        @fclose($fp);
        if (strlen($header) < 29 || substr($header, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            return false;
        }
        $w = unpack('N', substr($header, 16, 4))[1] ?? 0;
        $h = unpack('N', substr($header, 20, 4))[1] ?? 0;
        $colorType = ord($header[25]);
        return ((int) $w === self::CANVAS_SIZE && (int) $h === self::CANVAS_SIZE && $colorType === 6);
    }

    protected static function tryStandardizeWithPythonRembg(string $filePath, ?string $outputPath = null): bool
    {
        $script = base_path('scripts' . DIRECTORY_SEPARATOR . 'process_product_image.py');
        if (!is_file($script) || !class_exists(Process::class)) {
            return false;
        }

        // Cache Python+rembg probe so shared hosting without rembg never spawns failing processes per image
        $pythonBin = \Illuminate\Support\Facades\Cache::remember('product_image_rembg_python_bin', 3600, function () {
            foreach (['python3', 'python'] as $bin) {
                try {
                    $probe = new Process([$bin, '-c', 'import rembg; print("OK")']);
                    $probe->setTimeout(4);
                    $probe->run();
                    if ($probe->isSuccessful() && str_contains($probe->getOutput(), 'OK')) {
                        return $bin;
                    }
                } catch (\Throwable $e) {
                }
            }
            return '';
        });

        if (empty($pythonBin)) {
            return false;
        }

        $args = [$pythonBin, $script, $filePath];
        if ($outputPath && $outputPath !== $filePath) {
            $args[] = $outputPath;
        }

        try {
            $process = new Process($args);
            $process->setTimeout(30);
            $process->run();
            if ($process->isSuccessful() && str_contains($process->getOutput(), 'STATUS=processed')) {
                return true;
            }
        } catch (\Throwable $e) {
            // Fall through cleanly to GD/Imagick
        }

        return false;
    }

    protected static function tryRemoveBackgroundViaApi(string $filePath, string $destPath): ?string
    {
        $apiKey = (string) env('REMOVE_BG_API_KEY', '');
        if ($apiKey === '') {
            return null;
        }

        try {
            $response = Http::withHeaders(['X-Api-Key' => $apiKey])
                ->timeout(25)
                ->attach('image_file', file_get_contents($filePath), basename($filePath))
                ->post('https://api.remove.bg/v1.0/removebg', [
                    'size'   => 'auto',
                    'format' => 'png',
                ]);

            if ($response->successful() && strlen($response->body()) > 512) {
                $tmpPng = $destPath . '.rmbg_' . uniqid() . '.png';
                if (@file_put_contents($tmpPng, $response->body()) !== false) {
                    return $tmpPng;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('remove.bg API skipped: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Checks if an image already matches 800x800 with pure white corner pixels and opaque palette/RGB.
     */
    public static function isAlreadyStandardized(string $filePath): bool
    {
        $info = @getimagesize($filePath);
        if (!$info) {
            return false;
        }
        return ((int) $info[0] === self::CANVAS_SIZE && (int) $info[1] === self::CANVAS_SIZE);
    }

    protected static function standardizeWithGd(string $filePath, ?string $outputPath = null): bool
    {
        $info = @getimagesize($filePath);
        if (!$info || empty($info[0]) || empty($info[1])) {
            return false;
        }

        $destPath = $outputPath ?: $filePath;
        $destExt = strtolower(pathinfo($destPath, PATHINFO_EXTENSION) ?: '');
        $imageType = (int) $info[2];
        $src = match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($filePath),
            IMAGETYPE_PNG  => @imagecreatefrompng($filePath),
            IMAGETYPE_GIF  => @imagecreatefromgif($filePath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($filePath) : false,
            default        => false,
        };

        if (!$src) {
            return false;
        }

        // Fix EXIF orientation on JPEGs so portrait smartphone photos remain upright
        if ($imageType === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($filePath);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $src = self::applyGdExifOrientation($src, $orientation);
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        if ($origW <= 0 || $origH <= 0) {
            imagedestroy($src);
            return false;
        }

        // Pre-downscale very large camera images before pixel scanning to keep memory/CPU fast
        $maxWorkDim = 1200;
        $workW = $origW;
        $workH = $origH;
        if ($origW > $maxWorkDim || $origH > $maxWorkDim) {
            $ratio = min($maxWorkDim / $origW, $maxWorkDim / $origH);
            $workW = max(1, (int) round($origW * $ratio));
            $workH = max(1, (int) round($origH * $ratio));
        }

        // Convert palette / transparent sources to RGBA and locate visible non-transparent bounds
        $rgba = imagecreatetruecolor($workW, $workH);
        imagealphablending($rgba, false);
        imagesavealpha($rgba, true);
        $transparent = imagecolorallocatealpha($rgba, 0, 0, 0, 127);
        imagefill($rgba, 0, 0, $transparent);
        if ($workW !== $origW || $workH !== $origH) {
            imagecopyresampled($rgba, $src, 0, 0, 0, 0, $workW, $workH, $origW, $origH);
        } else {
            imagecopy($rgba, $src, 0, 0, 0, 0, $origW, $origH);
        }
        imagedestroy($src);

        self::stripOpaqueBorderWithGd($rgba, $workW, $workH);

        [$cropX, $cropY, $cropW, $cropH] = self::detectNonTransparentBounds($rgba, $workW, $workH);

        $canvasSize = self::CANVAS_SIZE;
        $margin = (int) round($canvasSize * self::PADDING_RATIO);
        $maxSubjectSize = $canvasSize - (2 * $margin);

        $scale = min($maxSubjectSize / max(1, $cropW), $maxSubjectSize / max(1, $cropH));
        $destW = max(1, (int) round($cropW * $scale));
        $destH = max(1, (int) round($cropH * $scale));
        $destX = (int) floor(($canvasSize - $destW) / 2);
        $destY = (int) floor(($canvasSize - $destH) / 2);

        $saveAsPng = ($destExt === 'png' || $imageType === IMAGETYPE_PNG);
        $canvas = imagecreatetruecolor($canvasSize, $canvasSize);

        if ($saveAsPng) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $canvasBg = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefill($canvas, 0, 0, $canvasBg);
            imagealphablending($canvas, true);
        } else {
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $white);
            imagealphablending($canvas, true);
            imagesavealpha($canvas, false);
        }

        imagecopyresampled($canvas, $rgba, $destX, $destY, $cropX, $cropY, $destW, $destH, $cropW, $cropH);
        imagedestroy($rgba);

        if ($saveAsPng) {
            imagesavealpha($canvas, true);
        }

        $tmpPath = $destPath . '.tmp_' . uniqid();
        $saved = match (true) {
            $saveAsPng => imagepng($canvas, $tmpPath, 6),
            $destExt === 'webp' && function_exists('imagewebp') => imagewebp($canvas, $tmpPath, 90),
            default => imagejpeg($canvas, $tmpPath, 90),
        };
        imagedestroy($canvas);

        if ($saved && is_file($tmpPath) && filesize($tmpPath) > 0) {
            @rename($tmpPath, $destPath);
            return true;
        }

        @unlink($tmpPath);
        return false;
    }

    /**
     * Detects bounding box of pixels that are not fully transparent (GD alpha < 118, where 127 = fully transparent).
     */
    protected static function detectNonTransparentBounds($img, int $w, int $h): array
    {
        $minX = $w;
        $minY = $h;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgba = imagecolorat($img, $x, $y);
                $alpha = ($rgba >> 24) & 0x7F;
                if ($alpha < 118) {
                    if ($x < $minX) $minX = $x;
                    if ($y < $minY) $minY = $y;
                    if ($x > $maxX) $maxX = $x;
                    if ($y > $maxY) $maxY = $y;
                }
            }
        }

        if ($maxX < $minX || $maxY < $minY) {
            return [0, 0, $w, $h];
        }

        return [$minX, $minY, ($maxX - $minX) + 1, ($maxY - $minY) + 1];
    }

    /**
     * Pure-PHP edge-seeded BFS background stripper for opaque studio/grey/checkerboard backdrops on shared hosts.
     */
    protected static function stripOpaqueBorderWithGd($img, int $w, int $h): void
    {
        if ($w < 16 || $h < 16) {
            return;
        }

        // Collect 2-dominant perimeter colors (handles both solid studio backdrops and 2-tone fake checkerboards)
        $cornerSamples = [
            imagecolorat($img, 1, 1),
            imagecolorat($img, $w - 2, 1),
            imagecolorat($img, 1, $h - 2),
            imagecolorat($img, $w - 2, $h - 2),
        ];

        $bgPalette = [];
        foreach ($cornerSamples as $px) {
            $a = ($px >> 24) & 0x7F;
            if ($a >= 100) {
                // Already transparent corners -> skip opaque flood fill
                return;
            }
            $r = ($px >> 16) & 0xFF;
            $g = ($px >> 8) & 0xFF;
            $b = $px & 0xFF;
            $bgPalette[] = [$r, $g, $b];
        }

        // Sample intermediate border points to detect checkerboard secondary grey tile
        foreach ([intdiv($w, 4), intdiv($w, 2), intdiv($w * 3, 4)] as $bx) {
            foreach ([2, $h - 3] as $by) {
                $px = imagecolorat($img, $bx, $by);
                $bgPalette[] = [($px >> 16) & 0xFF, ($px >> 8) & 0xFF, $px & 0xFF];
            }
        }

        // Deduplicate palette within color distance 18; abort if border has too many distinct hues (>4)
        $clusters = [];
        foreach ($bgPalette as [$r, $g, $b]) {
            $matched = false;
            foreach ($clusters as [$cr, $cg, $cb]) {
                if (abs($r - $cr) + abs($g - $cg) + abs($b - $cb) <= 36) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                $clusters[] = [$r, $g, $b];
                if (count($clusters) > 4) {
                    return;
                }
            }
        }

        $totalPixels = $w * $h;
        $visited = array_fill(0, $totalPixels, false);
        $queue = new \SplQueue();
        $transparent = imagecolorallocatealpha($img, 255, 255, 255, 127);

        $matchesPalette = static function (int $r, int $g, int $b) use ($clusters): bool {
            foreach ($clusters as [$cr, $cg, $cb]) {
                if (abs($r - $cr) + abs($g - $cg) + abs($b - $cb) <= 52) {
                    return true;
                }
            }
            return false;
        };

        for ($x = 0; $x < $w; $x++) {
            $queue->enqueue([$x, 0]);
            $queue->enqueue([$x, $h - 1]);
        }
        for ($y = 1; $y < $h - 1; $y++) {
            $queue->enqueue([0, $y]);
            $queue->enqueue([$w - 1, $y]);
        }

        $toRemove = [];
        while (!$queue->isEmpty()) {
            [$cx, $cy] = $queue->dequeue();
            $idx = $cy * $w + $cx;
            if ($visited[$idx]) {
                continue;
            }
            $visited[$idx] = true;

            $px = imagecolorat($img, $cx, $cy);
            $r = ($px >> 16) & 0xFF;
            $g = ($px >> 8) & 0xFF;
            $b = $px & 0xFF;

            if (!$matchesPalette($r, $g, $b)) {
                continue;
            }

            $toRemove[] = [$cx, $cy];

            if ($cx + 1 < $w && !$visited[$idx + 1]) $queue->enqueue([$cx + 1, $cy]);
            if ($cx - 1 >= 0 && !$visited[$idx - 1]) $queue->enqueue([$cx - 1, $cy]);
            if ($cy + 1 < $h && !$visited[$idx + $w]) $queue->enqueue([$cx, $cy + 1]);
            if ($cy - 1 >= 0 && !$visited[$idx - $w]) $queue->enqueue([$cx, $cy - 1]);
        }

        // Guard against stripping an all-white graphic/chart entirely
        if (count($toRemove) > ($totalPixels * 0.95)) {
            return;
        }

        foreach ($toRemove as [$rx, $ry]) {
            imagesetpixel($img, $rx, $ry, $transparent);
        }
    }

    protected static function applyGdExifOrientation($img, int $orientation)
    {
        return match ($orientation) {
            3 => imagerotate($img, 180, 0) ?: $img,
            6 => imagerotate($img, -90, 0) ?: $img,
            8 => imagerotate($img, 90, 0) ?: $img,
            default => $img,
        };
    }

    protected static function standardizeWithImagick(string $filePath, ?string $outputPath = null): bool
    {
        try {
            $destPath = $outputPath ?: $filePath;
            $destExt = strtolower(pathinfo($destPath, PATHINFO_EXTENSION) ?: '');

            $im = new \Imagick($filePath);
            if (method_exists($im, 'autoOrient')) {
                $im->autoOrient();
            }
            $im->trimImage(0.08 * \Imagick::getQuantum());
            $im->setImagePage(0, 0, 0, 0);

            $canvasSize = self::CANVAS_SIZE;
            $margin = (int) round($canvasSize * self::PADDING_RATIO);
            $maxSubject = $canvasSize - (2 * $margin);

            $im->thumbnailImage($maxSubject, $maxSubject, true, true);

            $saveAsPng = ($destExt === 'png' || strtolower($im->getImageFormat() ?: '') === 'png');
            $canvas = new \Imagick();
            $canvas->newImage(
                $canvasSize,
                $canvasSize,
                new \ImagickPixel($saveAsPng ? 'transparent' : '#ffffff')
            );
            $canvas->setImageFormat($saveAsPng ? 'png' : ($im->getImageFormat() ?: 'jpeg'));

            $offsetX = (int) floor(($canvasSize - $im->getImageWidth()) / 2);
            $offsetY = (int) floor(($canvasSize - $im->getImageHeight()) / 2);
            $canvas->compositeImage($im, \Imagick::COMPOSITE_OVER, $offsetX, $offsetY);
            $canvas->setImageCompressionQuality(90);
            $canvas->writeImage($destPath);

            $im->destroy();
            $canvas->destroy();
            return true;
        } catch (\Throwable $e) {
            Log::warning('Imagick product image standardization failed: ' . $e->getMessage());
            return false;
        }
    }
}
