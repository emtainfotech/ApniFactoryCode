<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class ImageContactModerationService
{
    public const LOGO_WIDTH = 500;
    public const LOGO_HEIGHT = 500;

    public const BANNER_WIDTH = 1000;
    public const BANNER_HEIGHT = 500;

    /**
     * Whether sellers are allowed to upload Store Banners directly from /seller/profile.
     * Defaults to false (Admin Panel only) unless enabled in Integration Settings.
     */
    public function isSellerBannerUploadEnabled(): bool
    {
        return $this->getProfileBool('allow_seller_banner_upload', false);
    }

    /**
     * Whether uploaded logos/banners are screened for phone numbers, emails, and addresses.
     */
    public function isContactModerationEnabled(): bool
    {
        return $this->getProfileBool('image_contact_moderation_enabled', true);
    }

    /**
     * Resolve exact required dimensions for 'logo' (500x500) or 'banner' (1000x500).
     */
    public function requiredDimensionsFor(string $kind): array
    {
        return strtolower($kind) === 'banner'
            ? ['width' => self::BANNER_WIDTH, 'height' => self::BANNER_HEIGHT, 'label' => '1000 × 500 px']
            : ['width' => self::LOGO_WIDTH, 'height' => self::LOGO_HEIGHT, 'label' => '500 × 500 px'];
    }

    /**
     * Validate image dimensions cleanly using PHP core getimagesize().
     */
    public function validateDimensions(string $filePath, string $kind): array
    {
        $spec = $this->requiredDimensionsFor($kind);
        $title = strtolower($kind) === 'banner' ? 'Company Store Banner' : 'Company Logo / Profile Photo';

        if (!is_file($filePath)) {
            return ['valid' => false, 'width' => 0, 'height' => 0, 'message' => "{$title} file could not be read."];
        }

        $info = @getimagesize($filePath);
        if (!$info || empty($info[0]) || empty($info[1])) {
            return [
                'valid'   => false,
                'width'   => 0,
                'height'  => 0,
                'message' => "{$title} must be a valid JPG, PNG, or WEBP image.",
            ];
        }

        $w = (int) $info[0];
        $h = (int) $info[1];

        if ($w !== $spec['width'] || $h !== $spec['height']) {
            return [
                'valid'   => false,
                'width'   => $w,
                'height'  => $h,
                'message' => "{$title} must be strictly {$spec['label']} (uploaded image is {$w} × {$h} px).",
            ];
        }

        return ['valid' => true, 'width' => $w, 'height' => $h, 'message' => 'OK'];
    }

    /**
     * Inspect an uploaded or temporary image file for dimensions AND prohibited contact details
     * (phone numbers, email addresses, physical addresses).
     */
    public function inspectImage(string $filePath, string $kind = 'logo', ?string $clientOcrText = null, ?string $originalFilename = null): array
    {
        $dim = $this->validateDimensions($filePath, $kind);
        if (!$dim['valid']) {
            return [
                'allowed'        => false,
                'reason'         => 'invalid_dimensions',
                'message'        => $dim['message'],
                'detected_types' => [],
                'dimensions'     => $dim,
            ];
        }

        if (!$this->isContactModerationEnabled()) {
            return [
                'allowed'        => true,
                'reason'         => 'moderation_disabled',
                'message'        => 'Image accepted.',
                'detected_types' => [],
                'dimensions'     => $dim,
            ];
        }

        $textSources = [];
        if ($clientOcrText !== null && trim($clientOcrText) !== '') {
            $textSources[] = trim($clientOcrText);
        }
        if ($originalFilename !== null && trim($originalFilename) !== '') {
            $textSources[] = pathinfo($originalFilename, PATHINFO_FILENAME);
        }

        $metadataText = $this->extractEmbeddedMetadataStrings($filePath);
        if ($metadataText !== '') {
            $textSources[] = $metadataText;
        }

        $serverOcrText = $this->extractTextViaServerOcr($filePath);
        if ($serverOcrText !== '') {
            $textSources[] = $serverOcrText;
        }

        $combinedText = trim(implode("\n", $textSources));
        $detection = $this->detectProhibitedContactDetails($combinedText);

        if ($detection['has_prohibited']) {
            $list = implode(', ', $detection['types']);
            return [
                'allowed'        => false,
                'reason'         => 'contact_info_detected',
                'message'        => "Image rejected because {$list} detected. Please upload a clean photo without any phone number, email address, or physical address.",
                'detected_types' => $detection['types'],
                'matches'        => $detection['matches'],
                'dimensions'     => $dim,
            ];
        }

        return [
            'allowed'        => true,
            'reason'         => 'clean',
            'message'        => 'Image verified cleanly.',
            'detected_types' => [],
            'dimensions'     => $dim,
        ];
    }

    public function inspectUploadedFile(UploadedFile $file, string $kind = 'logo', ?string $clientOcrText = null): array
    {
        return $this->inspectImage(
            $file->getRealPath() ?: $file->getPathname(),
            $kind,
            $clientOcrText,
            $file->getClientOriginalName()
        );
    }

    /**
     * Detect phone numbers, email addresses, and street/postal addresses in extracted text.
     */
    public function detectProhibitedContactDetails(string $text): array
    {
        $clean = trim($text);
        if ($clean === '') {
            return ['has_prohibited' => false, 'types' => [], 'matches' => []];
        }

        $types = [];
        $matches = [];

        // 1. Email address detection (including basic spaced/obfuscated forms)
        if (preg_match_all('/[A-Z0-9._%+\-]+\s*(?:@|\(at\)|\[at\])\s*[A-Z0-9.\-]+\s*(?:\.|\(dot\)|\[dot\])\s*[A-Z]{2,}/i', $clean, $emailMatches)) {
            $types[] = 'email address';
            $matches['emails'] = array_values(array_unique(array_map('trim', $emailMatches[0])));
        }

        // 2. Phone / WhatsApp / Toll-Free number detection
        $phoneCandidates = [];
        // Indian mobile (+91 / 91 / 0 optional + 10 digits starting 6-9 with optional separators)
        if (preg_match_all('/(?:\+?\b91[\s.\-]*)?(?<!\d)(?:0[\s.\-]*)?[6-9](?:[\s.\-]*\d){9}(?!\d)/', $clean, $mobMatches)) {
            foreach ($mobMatches[0] as $m) {
                $digits = preg_replace('/\D+/', '', $m);
                if (strlen($digits) >= 10 && strlen($digits) <= 13) {
                    $phoneCandidates[] = trim($m);
                }
            }
        }
        // Toll-free 1800 / 1860 or STD landline (e.g., 0731-4001234, +91-11-23456789)
        if (preg_match_all('/(?:\b1800|\b1860|(?<!\d)0\d{2,4})[\s.\-]*\d{3,4}[\s.\-]*\d{3,4}(?!\d)/', $clean, $landMatches)) {
            foreach ($landMatches[0] as $m) {
                $phoneCandidates[] = trim($m);
            }
        }
        // Explicit phone prefixes followed by 7+ digits
        if (preg_match_all('/(?:phone|mobile|mob|call|whatsapp|contact|tel|helpline)\s*[:.\-#]?\s*[+\d][\d\s.\-]{6,}/i', $clean, $labelPhoneMatches)) {
            foreach ($labelPhoneMatches[0] as $m) {
                $phoneCandidates[] = trim($m);
            }
        }

        if (!empty($phoneCandidates)) {
            $types[] = 'phone number';
            $matches['phones'] = array_values(array_unique($phoneCandidates));
        }

        // 3. Physical / postal address detection (6-digit Indian PIN code or explicit street/shop markers)
        $addressIndicators = [];
        if (preg_match('/\b(?:pin\s*(?:code)?\s*[:.\-]?\s*)?[1-9]\d{2}\s?\d{3}\b/i', $clean, $pinMatch)) {
            // Only flag bare 6-digit PIN if paired with address context or explicit PIN label
            if (preg_match('/(?:pin|road|marg|nagar|sector|plot|shop|street|lane|colony|industrial|phase|block|floor|opp|near|chowk|bazar|bazaar|market|dist|state|india|address)/i', $clean)) {
                $addressIndicators[] = trim($pinMatch[0]);
            }
        }
        if (preg_match('/(?:address|registered office|factory address|corporate office|plot\s*no\.?|shop\s*no\.?|survey\s*no\.?|gali\s*no\.?|industrial\s*area|industrial\s*estate|phase[\s\-]*\d+|sector[\s\-]*\d+|near\s+[A-Z0-9])/i', $clean, $addrKeywordMatch)) {
            $addressIndicators[] = trim($addrKeywordMatch[0]);
        }

        if (!empty($addressIndicators)) {
            $types[] = 'address';
            $matches['addresses'] = array_values(array_unique($addressIndicators));
        }

        return [
            'has_prohibited' => !empty($types),
            'types'          => array_values(array_unique($types)),
            'matches'        => $matches,
        ];
    }

    /**
     * Extract embedded ASCII strings from EXIF/XMP/PNG metadata chunks as a zero-dependency baseline.
     */
    protected function extractEmbeddedMetadataStrings(string $filePath): string
    {
        try {
            $chunks = [];
            if (function_exists('exif_read_data')) {
                $exif = @exif_read_data($filePath, null, true);
                if (is_array($exif)) {
                    array_walk_recursive($exif, static function ($val) use (&$chunks) {
                        if (is_string($val) && trim($val) !== '') {
                            $chunks[] = trim($val);
                        }
                    });
                }
            }

            $raw = @file_get_contents($filePath, false, null, 0, 131072);
            if (is_string($raw) && $raw !== '') {
                // Capture printable ASCII sequences of length >= 5 embedded in metadata/text chunks
                if (preg_match_all('/[\x20-\x7E]{5,}/', $raw, $ascii)) {
                    foreach ($ascii[0] as $str) {
                        // Ignore purely random compressed binary noise without common delimiters
                        if (preg_match('/[@\s.:\/\-]/', $str) || preg_match('/\d{6,}/', $str)) {
                            $chunks[] = $str;
                        }
                    }
                }
            }

            return implode("\n", array_slice($chunks, 0, 200));
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Run server-side OCR when Gemini Vision, OpenAI Vision, OCR.space, Google Vision, or local tesseract is configured.
     */
    protected function extractTextViaServerOcr(string $filePath): string
    {
        $mime = @mime_content_type($filePath) ?: 'image/jpeg';
        $bytes = @file_get_contents($filePath);
        if (!is_string($bytes) || $bytes === '') {
            return '';
        }

        // 1. Gemini Vision API (if configured)
        $geminiKey = $this->resolveSetting('gemini_api_key', 'GEMINI_API_KEY');
        if ($geminiKey !== '') {
            try {
                $resp = Http::timeout(12)->post(
                    'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . urlencode($geminiKey),
                    [
                        'contents' => [[
                            'parts' => [
                                ['text' => 'Extract ALL visible text from this image verbatim, especially any phone numbers, mobile numbers, email addresses, websites, or physical street addresses/pincodes. Return plain text only.'],
                                ['inline_data' => ['mime_type' => $mime, 'data' => base64_encode($bytes)]],
                            ],
                        ]],
                    ]
                );
                if ($resp->ok()) {
                    $txt = (string) data_get($resp->json(), 'candidates.0.content.parts.0.text', '');
                    if (trim($txt) !== '') {
                        return trim($txt);
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        // 2. OCR.space API (if configured)
        $ocrSpaceKey = $this->resolveSetting('ocr_space_api_key', 'OCR_SPACE_API_KEY');
        if ($ocrSpaceKey !== '') {
            try {
                $resp = Http::timeout(12)
                    ->withHeaders(['apikey' => $ocrSpaceKey])
                    ->attach('file', $bytes, basename($filePath))
                    ->post('https://api.ocr.space/parse/image', [
                        'language'   => 'eng',
                        'OCREngine'  => '2',
                    ]);
                if ($resp->ok()) {
                    $txt = (string) data_get($resp->json(), 'ParsedResults.0.ParsedText', '');
                    if (trim($txt) !== '') {
                        return trim($txt);
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        // 3. Google Cloud Vision API (if configured)
        $googleVisionKey = $this->resolveSetting('google_vision_api_key', 'GOOGLE_VISION_API_KEY');
        if ($googleVisionKey !== '') {
            try {
                $resp = Http::timeout(12)->post(
                    'https://vision.googleapis.com/v1/images:annotate?key=' . urlencode($googleVisionKey),
                    [
                        'requests' => [[
                            'image'    => ['content' => base64_encode($bytes)],
                            'features' => [['type' => 'TEXT_DETECTION']],
                        ]],
                    ]
                );
                if ($resp->ok()) {
                    $txt = (string) data_get($resp->json(), 'responses.0.fullTextAnnotation.text', '');
                    if (trim($txt) !== '') {
                        return trim($txt);
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        // 4. Local tesseract binary if installed on host OS
        if (function_exists('exec')) {
            try {
                $whichCmd = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' ? 'where tesseract 2>nul' : 'which tesseract 2>/dev/null';
                $binOut = [];
                $binExit = 1;
                @exec($whichCmd, $binOut, $binExit);
                if ($binExit === 0 && !empty($binOut[0])) {
                    $tessOut = [];
                    $tessExit = 1;
                    @exec(escapeshellcmd(trim($binOut[0])) . ' ' . escapeshellarg($filePath) . ' stdout 2>/dev/null', $tessOut, $tessExit);
                    if ($tessExit === 0 && !empty($tessOut)) {
                        return trim(implode("\n", $tessOut));
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return '';
    }

    public function resolveSetting(string $profileAttr, string $envKey): string
    {
        try {
            if (Schema::hasTable('profiles')) {
                $val = DB::table('profiles')->where('attribute', $profileAttr)->value('value');
                if (is_string($val) && trim($val) !== '') {
                    return trim($val);
                }
            }
        } catch (\Throwable $e) {
        }

        return trim((string) env($envKey, ''));
    }

    protected function getProfileBool(string $profileAttr, bool $default): bool
    {
        try {
            if (Schema::hasTable('profiles')) {
                $val = DB::table('profiles')->where('attribute', $profileAttr)->value('value');
                if ($val !== null && $val !== '') {
                    return in_array(strtolower(trim((string) $val)), ['1', 'true', 'yes', 'on'], true);
                }
            }
        } catch (\Throwable $e) {
        }

        return $default;
    }
}
