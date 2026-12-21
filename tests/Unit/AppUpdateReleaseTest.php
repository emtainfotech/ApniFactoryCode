<?php

namespace Tests\Unit;

use App\Services\AppVersionService;
use Tests\TestCase;

class AppUpdateReleaseTest extends TestCase
{
    public function test_app_version_service_defaults_and_config_structure(): void
    {
        $cfg = AppVersionService::getConfig();

        $this->assertArrayHasKey('update_enabled', $cfg);
        $this->assertArrayHasKey('force_update', $cfg);
        $this->assertArrayHasKey('latest_version_code', $cfg);
        $this->assertArrayHasKey('latest_version_name', $cfg);
        $this->assertArrayHasKey('title', $cfg);
        $this->assertArrayHasKey('message', $cfg);
        $this->assertArrayHasKey('play_store_url', $cfg);
        $this->assertGreaterThanOrEqual(2031, $cfg['latest_version_code']);
        $this->assertSame('14.0.11', $cfg['latest_version_name']);
    }

    public function test_homescreen_and_app_version_routes_expose_app_update(): void
    {
        $ctrl = file_get_contents(app_path('Http/Controllers/AppController.php'));
        $this->assertStringContainsString("'app_update' => AppVersionService::getConfig()", str_replace('"', "'", $ctrl));
        $this->assertStringContainsString('AppVersionService::getConfig()', $ctrl);
    }
}
