<?php

namespace Tests\Unit;

use App\Filament\Pages\AdminNotifications;
use App\Http\Controllers\NotificationController;
use App\Models\Brand;
use App\Models\Company;
use App\Services\NotificationService;
use Tests\TestCase;

class RoleTargetedNotificationTest extends TestCase
{
    public function test_customer_notification_feed_strictly_excludes_seller_and_admin_types(): void
    {
        foreach ([
            'seller',
            'admin',
            'agent',
            'claim_lodged',
            'approval_granted',
            'submission_confirmed',
            'resubmission_confirmed',
            'rejection_notified',
            'corrections_requested',
            'catalogue_approval',
        ] as $restrictedType) {
            $this->assertContains($restrictedType, NotificationController::NON_CUSTOMER_TYPES);
        }

        $this->assertContains('brand_registered', NotificationController::CUSTOMER_BROADCAST_TYPES);
        $this->assertContains('new_coupon', NotificationController::CUSTOMER_BROADCAST_TYPES);

        $controllerSource = file_get_contents(app_path('Http/Controllers/NotificationController.php'));
        $this->assertStringContainsString("whereNull('user_id')", $controllerSource);
        $this->assertStringContainsString("'target_url'", $controllerSource);
    }

    public function test_product_catalogue_approval_service_targets_seller_only(): void
    {
        $source = file_get_contents(app_path('Services/ProductCatalogueApprovalService.php'));
        $this->assertStringContainsString("'customer_id' => null", $source);
        $this->assertStringContainsString("'type'        => 'seller'", $source);
        $this->assertStringContainsString('notifyAdmins(', $source);
    }

    public function test_notification_service_has_admin_and_brand_logo_target_url_helpers(): void
    {
        $service = new NotificationService();
        $this->assertTrue(method_exists($service, 'notifyAdmins'));
        $this->assertTrue(method_exists($service, 'sendBrandRegisteredNotification'));
        $this->assertTrue(method_exists($service, 'resolveBrandLogoPath'));

        $brand = new Brand(['name' => 'Sky Paints', 'image' => 'brand/sky_logo.png']);
        $company = new Company(['name' => 'Sky Coatings Pvt Ltd', 'photo' => 'company/sky.png']);
        $this->assertSame('brand/sky_logo.png', $service->resolveBrandLogoPath($brand, $company));

        $defaultBrand = new Brand(['name' => 'Generic', 'image' => 'brand/default.png']);
        $this->assertSame('company/sky.png', $service->resolveBrandLogoPath($defaultBrand, $company));

        $serviceSource = file_get_contents(app_path('Services/NotificationService.php'));
        $this->assertStringContainsString("'type'       => 'brand_registered'", $serviceSource);
        $this->assertStringContainsString("'screen'   => 'branddetail'", $serviceSource);
    }

    public function test_admin_notifications_inbox_and_trait_delegation_exist(): void
    {
        $this->assertTrue(class_exists(AdminNotifications::class));
        $this->assertFileExists(resource_path('views/filament/pages/admin-notifications.blade.php'));

        $traitSource = file_get_contents(app_path('Traits/WhatsappTraits.php'));
        $this->assertStringContainsString('sendBrandRegisteredNotification', $traitSource);
    }
}
