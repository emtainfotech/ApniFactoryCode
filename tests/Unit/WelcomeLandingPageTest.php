<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class WelcomeLandingPageTest extends TestCase
{
    public function test_welcome_blade_presents_apni_factory_usp_and_seller_portal_without_laravel_boilerplate(): void
    {
        $html = file_get_contents(resource_path('views/welcome.blade.php'));
        $this->assertNotFalse($html);

        // Brand & USPs present
        $this->assertStringContainsString('Apni Factory', $html);
        $this->assertStringContainsString('Bharat Jodo Network', $html);
        $this->assertStringContainsString('Shade Group &amp; Pack Matrix', $html);
        $this->assertStringContainsString('GSTIN Verification &amp; Tax Invoices', $html);
        $this->assertStringContainsString('21-Day Dispatch-to-Payout Cycle', $html);
        $this->assertStringContainsString('Apni Factory Buyer Application', $html);
        $this->assertStringContainsString('Manufacturer &amp; Seller Control Panel', $html);
        $this->assertStringContainsString("route('login')", $html);
        $this->assertStringContainsString("route('register')", $html);
        $this->assertStringContainsString("url('/app')", $html);

        // Default Laravel boilerplate and commission % absent
        $this->assertStringNotContainsString('Laracasts', $html);
        $this->assertStringNotContainsString('Laravel News', $html);
        $this->assertStringNotContainsString('<title>Laravel</title>', $html);
        $this->assertStringNotContainsString('33.33', $html);
        $this->assertStringNotContainsString('Commission:', $html);

        // Compiles cleanly
        $compiled = Blade::compileString($html);
        $this->assertNotEmpty($compiled);
    }
}
