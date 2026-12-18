<?php

namespace Tests\Unit;

use App\Models\Company;
use Tests\TestCase;

class CompanyDeactivationVisibilityTest extends TestCase
{
    public function test_company_active_status_helpers_distinguish_active_and_deactive(): void
    {
        $this->assertContains('Active', Company::activeStatusValues());
        $this->assertContains('active', Company::activeStatusValues());
        $this->assertContains('1', Company::activeStatusValues());
        $this->assertContains(1, Company::activeStatusValues());

        $activeNumeric = new Company(['status' => '1']);
        $activeText = new Company(['status' => 'Active']);
        $deactiveZero = new Company(['status' => '0']);
        $deactiveText = new Company(['status' => 'Deactive']);

        $this->assertTrue($activeNumeric->isActiveStatus());
        $this->assertTrue($activeText->isActiveStatus());
        $this->assertFalse($deactiveZero->isActiveStatus());
        $this->assertFalse($deactiveText->isActiveStatus());
    }

    public function test_app_controller_filters_companies_brands_and_products_by_active_companies(): void
    {
        $source = file_get_contents(app_path('Http/Controllers/AppController.php'));

        $this->assertStringContainsString('Company::activeCompanyIds()', $source);
        $this->assertStringContainsString('Company::activeUserIds()', $source);
        $this->assertStringContainsString('Company::active()->where("id", $brrmn->company_id)', $source);
        $this->assertStringContainsString('Company::active()->where("id", $cmpid)', $source);
        $this->assertStringContainsString('Company is currently inactive or unavailable', $source);
        $this->assertGreaterThanOrEqual(4, substr_count($source, '->whereIn("user_id", $activeUserIds)') + substr_count($source, '->whereIn(\'user_id\', $activeUserIds)'));
        $this->assertGreaterThanOrEqual(3, substr_count($source, '->whereIn("company_id", $activeCompanyIds)'));
    }

    public function test_product_detail_and_cart_wishlist_enforce_active_company_guard(): void
    {
        $productCtrl = file_get_contents(app_path('Http/Controllers/ProductController.php'));
        $this->assertStringContainsString("Company::active()->where('user_id', \$rmn->user_id)->exists()", $productCtrl);
        $this->assertStringContainsString('This company or product is currently unavailable', $productCtrl);

        $cartCtrl = file_get_contents(app_path('Http/Controllers/CartController.php'));
        $this->assertStringContainsString("Company::active()->where('user_id', \$companyUserId)", $cartCtrl);
        $this->assertStringContainsString('!$company->isActiveStatus()', $cartCtrl);
        $this->assertStringContainsString('Company::activeUserIds()', $cartCtrl);
    }

    public function test_company_resource_clears_caches_and_notifies_seller_on_toggle(): void
    {
        $resource = file_get_contents(app_path('Filament/Resources/CompanyResource.php'));
        $this->assertStringContainsString("Cache::forget('admin_active_products_badge')", $resource);
        $this->assertStringContainsString("Cache::forget('admin_processing_brands_badge')", $resource);
        $this->assertStringContainsString("Company Store {\$statusLabel}", $resource);
    }
}
