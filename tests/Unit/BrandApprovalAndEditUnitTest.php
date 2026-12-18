<?php

namespace Tests\Unit;

use App\Filament\Resources\BrandResource;
use App\Filament\Resources\BrandResource\Pages\EditBrand;
use App\Http\Controllers\BrandController;
use Tests\TestCase;

class BrandApprovalAndEditUnitTest extends TestCase
{
    public function test_brand_type_normalization_handles_variants(): void
    {
        $this->assertSame('Registered', BrandResource::normalizeBrandType('registered'));
        $this->assertSame('Processing', BrandResource::normalizeBrandType('Processing'));
        $this->assertSame('Unregistred', BrandResource::normalizeBrandType('Unregistered'));
        $this->assertSame('Unregistred', BrandResource::normalizeBrandType('Unregistred'));
    }

    public function test_admin_brand_bulk_and_inline_methods_exist(): void
    {
        $this->assertTrue(method_exists(BrandResource::class, 'applyBrandDecision'));
        $this->assertTrue(method_exists(EditBrand::class, 'bulkApproveSelectedBrands'));
        $this->assertTrue(method_exists(EditBrand::class, 'bulkUpdateSelectedBrandsStatus'));
        $this->assertTrue(method_exists(EditBrand::class, 'updatedSelectAllBrands'));
    }

    public function test_seller_brand_edit_route_and_controller_method_exist(): void
    {
        $route = app('router')->getRoutes()->getByName('seller.brand.edit');
        $this->assertNotNull($route);
        $this->assertSame('seller/brand/edit', $route->uri());
        $this->assertTrue(method_exists(BrandController::class, 'editDetails'));
    }

    public function test_blade_templates_include_bulk_approval_and_seller_edit_ui(): void
    {
        $adminTableView = file_get_contents(resource_path('views/filament/forms/components/company-brands-table.blade.php'));
        $this->assertStringContainsString('wire:model="selectAllBrands"', $adminTableView);
        $this->assertStringContainsString('wire:model="selectedBrandIds"', $adminTableView);
        $this->assertStringContainsString('wire:click="bulkApproveSelectedBrands"', $adminTableView);
        $this->assertStringContainsString('wire:click="bulkUpdateSelectedBrandsStatus"', $adminTableView);

        $sellerBrandView = file_get_contents(resource_path('views/seller/brand.blade.php'));
        $this->assertStringContainsString('btn-edit-brand', $sellerBrandView);
        $this->assertStringContainsString('id="editBrandModal"', $sellerBrandView);
        $this->assertStringContainsString("route('seller.brand.edit')", $sellerBrandView);
    }
}
