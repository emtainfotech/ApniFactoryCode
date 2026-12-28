<?php

namespace Tests\Unit;

use App\Models\Company;
use Tests\TestCase;

class CompanyPurchaseDemoModeTest extends TestCase
{
    public function test_company_purchase_allowed_and_is_purchasable_helpers(): void
    {
        $enabledActive = new Company(['status' => '1', 'allow_purchase' => true]);
        $demoActive = new Company(['status' => '1', 'allow_purchase' => false]);
        $defaultNull = new Company(['status' => 'Active']);
        $disabledInactive = new Company(['status' => '0', 'allow_purchase' => true]);

        $this->assertTrue($enabledActive->isPurchaseAllowed());
        $this->assertTrue($enabledActive->isPurchasable());

        $this->assertFalse($demoActive->isPurchaseAllowed());
        $this->assertFalse($demoActive->isPurchasable());

        // Null allow_purchase on pre-existing row stays purchasable, while default status is '0'
        $this->assertTrue($defaultNull->isPurchaseAllowed());
        $this->assertTrue($defaultNull->isPurchasable());

        $defaultNew = new Company();
        $this->assertFalse($defaultNew->isActiveStatus());

        $this->assertTrue($disabledInactive->isPurchaseAllowed());
        $this->assertFalse($disabledInactive->isPurchasable());
    }

    public function test_company_resource_and_migration_define_allow_purchase_control(): void
    {
        $migration = file_get_contents(database_path('migrations/2026_12_19_100002_add_allow_purchase_to_companies_table.php'));
        $this->assertStringContainsString('allow_purchase', $migration);
        $this->assertStringContainsString('->default(false)', $migration);

        $regCtrl = file_get_contents(app_path('Http/Controllers/Auth/RegisterController.php'));
        $this->assertStringContainsString("'status'          => '0'", $regCtrl);
        $this->assertStringContainsString("'allow_purchase'  => false", $regCtrl);

        $resource = file_get_contents(app_path('Filament/Resources/CompanyResource.php'));
        $this->assertStringContainsString("Toggle::make('allow_purchase')", $resource);
        $this->assertStringContainsString("ToggleColumn::make('allow_purchase')", $resource);
        $this->assertStringContainsString("SelectFilter::make('allow_purchase')", $resource);
        $this->assertStringContainsString('CompanyAuditLog::logChange', $resource);
    }

    public function test_api_controllers_expose_is_purchasable_and_block_demo_purchases(): void
    {
        $appCtrl = file_get_contents(app_path('Http/Controllers/AppController.php'));
        $this->assertGreaterThanOrEqual(4, substr_count($appCtrl, "'is_purchasable'"));
        $this->assertStringContainsString('isPurchaseAllowed()', $appCtrl);

        $productCtrl = file_get_contents(app_path('Http/Controllers/ProductController.php'));
        $productCount = substr_count($productCtrl, "'is_purchasable'") + substr_count($productCtrl, '"is_purchasable"');
        $this->assertGreaterThanOrEqual(3, $productCount);
        $this->assertStringContainsString('isPurchaseAllowed()', $productCtrl);

        $cartCtrl = file_get_contents(app_path('Http/Controllers/CartController.php'));
        $this->assertStringContainsString('!$company->isPurchaseAllowed()', $cartCtrl);
        $this->assertStringContainsString('This product is currently unavailable for purchase.', $cartCtrl);
        $this->assertTrue(
            str_contains($cartCtrl, "'is_purchasable'") || str_contains($cartCtrl, '"is_purchasable"')
        );

        $orderCtrl = file_get_contents(app_path('Http/Controllers/OrderController.php'));
        $this->assertStringContainsString('!$cmpnypin->isPurchaseAllowed()', $orderCtrl);
        $this->assertStringContainsString('currently unavailable for purchase', $orderCtrl);
    }
}
