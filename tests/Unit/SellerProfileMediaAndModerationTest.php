<?php

namespace Tests\Unit;

use App\Services\ImageContactModerationService;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class SellerProfileMediaAndModerationTest extends TestCase
{
    private function createMinimalPng(int $width, int $height, ?string $embeddedText = null): string
    {
        $signature = "\x89PNG\r\n\x1a\n";
        $ihdrData = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);
        $ihdrChunk = pack('N', 13) . 'IHDR' . $ihdrData . pack('N', crc32('IHDR' . $ihdrData));

        $textChunk = '';
        if ($embeddedText !== null && $embeddedText !== '') {
            $payload = "Comment\0" . $embeddedText;
            $textChunk = pack('N', strlen($payload)) . 'tEXt' . $payload . pack('N', crc32('tEXt' . $payload));
        }

        $idatData = gzcompress("\x00\xFF\xFF\xFF");
        $idatChunk = pack('N', strlen($idatData)) . 'IDAT' . $idatData . pack('N', crc32('IDAT' . $idatData));
        $iendChunk = pack('N', 0) . 'IEND' . pack('N', crc32('IEND'));

        $tmp = tempnam(sys_get_temp_dir(), 'af_png_') . '.png';
        file_put_contents($tmp, $signature . $ihdrChunk . $textChunk . $idatChunk . $iendChunk);
        return $tmp;
    }

    public function test_validate_dimensions_enforces_500x500_logo_and_1000x500_banner(): void
    {
        $service = app(ImageContactModerationService::class);

        $logoOk = $this->createMinimalPng(500, 500);
        $logoBad = $this->createMinimalPng(600, 400);
        $bannerOk = $this->createMinimalPng(1000, 500);
        $bannerBad = $this->createMinimalPng(500, 500);

        try {
            $this->assertTrue($service->validateDimensions($logoOk, 'logo')['valid']);
            $badLogoRes = $service->validateDimensions($logoBad, 'logo');
            $this->assertFalse($badLogoRes['valid']);
            $this->assertStringContainsString('500 × 500 px', $badLogoRes['message']);

            $this->assertTrue($service->validateDimensions($bannerOk, 'banner')['valid']);
            $badBannerRes = $service->validateDimensions($bannerBad, 'banner');
            $this->assertFalse($badBannerRes['valid']);
            $this->assertStringContainsString('1000 × 500 px', $badBannerRes['message']);
        } finally {
            @unlink($logoOk);
            @unlink($logoBad);
            @unlink($bannerOk);
            @unlink($bannerBad);
        }
    }

    public function test_contact_detection_rejects_phone_email_and_address_and_allows_clean_text(): void
    {
        $service = app(ImageContactModerationService::class);

        $phone = $service->detectProhibitedContactDetails('Call us +91 98064 76715 for factory rates');
        $this->assertTrue($phone['has_prohibited']);
        $this->assertContains('phone number', $phone['types']);

        $email = $service->detectProhibitedContactDetails('Reach out at sales@skypaints.co.in today');
        $this->assertTrue($email['has_prohibited']);
        $this->assertContains('email address', $email['types']);

        $addr = $service->detectProhibitedContactDetails('Plot No 42 Industrial Area Indore 452010');
        $this->assertTrue($addr['has_prohibited']);
        $this->assertContains('address', $addr['types']);

        $clean = $service->detectProhibitedContactDetails('SKY PAINTS PREMIUM ACRYLIC EMULSION');
        $this->assertFalse($clean['has_prohibited']);
        $this->assertEmpty($clean['types']);
    }

    public function test_inspect_image_rejects_embedded_contact_details_and_accepts_clean_logo(): void
    {
        $service = app(ImageContactModerationService::class);

        $cleanLogo = $this->createMinimalPng(500, 500);
        $badLogoChunk = $this->createMinimalPng(500, 500, 'Contact 9876543210 or info@test.com');

        try {
            $cleanRes = $service->inspectImage($cleanLogo, 'logo');
            $this->assertTrue($cleanRes['allowed']);

            $ocrBlocked = $service->inspectImage($cleanLogo, 'logo', 'Phone: 9806476715 email: juzer@gmail.com');
            $this->assertFalse($ocrBlocked['allowed']);
            $this->assertSame('contact_info_detected', $ocrBlocked['reason']);

            $chunkBlocked = $service->inspectImage($badLogoChunk, 'logo');
            $this->assertFalse($chunkBlocked['allowed']);
            $this->assertSame('contact_info_detected', $chunkBlocked['reason']);
        } finally {
            @unlink($cleanLogo);
            @unlink($badLogoChunk);
        }
    }

    public function test_admin_company_resource_and_redesigned_seller_profile_compile_cleanly(): void
    {
        $companyResourceSrc = file_get_contents(app_path('Filament/Resources/CompanyResource.php'));
        $this->assertStringContainsString("ImageColumn::make('logo')", $companyResourceSrc);
        $this->assertStringContainsString("FileUpload::make('logo')", $companyResourceSrc);
        $this->assertStringContainsString("FileUpload::make('photo')", $companyResourceSrc);
        $this->assertStringContainsString('500 × 500 px', $companyResourceSrc);
        $this->assertStringContainsString('1000 × 500 px', $companyResourceSrc);

        $ctrlSrc = file_get_contents(app_path('Http/Controllers/CompanyController.php'));
        $this->assertStringContainsString('ImageContactModerationService', $ctrlSrc);
        $this->assertStringContainsString('isSellerBannerUploadEnabled()', $ctrlSrc);

        $profileHtml = file_get_contents(resource_path('views/seller/profile.blade.php'));
        $this->assertStringContainsString('500 &times; 500 px', $profileHtml);
        $this->assertStringContainsString('1000 &times; 500 px', $profileHtml);
        $this->assertStringContainsString('Admin Panel Only Upload', $profileHtml);
        $this->assertStringNotContainsString('value="Old Password"', $profileHtml);

        foreach ([
            'resources/views/seller/profile.blade.php',
            'resources/views/sidebar.blade.php',
            'resources/views/filament/pages/integration-settings.blade.php',
        ] as $viewFile) {
            $compiled = Blade::compileString(file_get_contents(base_path($viewFile)));
            $this->assertNotEmpty($compiled);
        }
    }
}
