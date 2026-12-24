<?php

namespace Tests\Unit;

use App\Filament\Resources\BrandResource;
use App\Filament\Resources\BrandResource\Pages\EditBrand;
use App\Http\Controllers\BrandController;
use Illuminate\Support\Facades\Blade;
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

    public function test_missing_trademark_forces_unregistered_and_status_helper_normalizes_active(): void
    {
        $this->assertTrue(BrandResource::isMissingTrademark(null));
        $this->assertTrue(BrandResource::isMissingTrademark(''));
        $this->assertTrue(BrandResource::isMissingTrademark('N/A'));
        $this->assertTrue(BrandResource::isMissingTrademark('null'));
        $this->assertFalse(BrandResource::isMissingTrademark('TM-4812099'));

        $this->assertSame('Unregistred', BrandResource::resolveBrandTypeForRecord('Registered', null));
        $this->assertSame('Unregistred', BrandResource::resolveBrandTypeForRecord('Registered', ''));
        $this->assertSame('Registered', BrandResource::resolveBrandTypeForRecord('Registered', 'TM-4812099'));

        $this->assertTrue(BrandResource::isBrandActive(1));
        $this->assertTrue(BrandResource::isBrandActive('1'));
        $this->assertTrue(BrandResource::isBrandActive('Active'));
        $this->assertFalse(BrandResource::isBrandActive(0));
        $this->assertFalse(BrandResource::isBrandActive('0'));
        $this->assertFalse(BrandResource::isBrandActive(null));
    }

    public function test_admin_brand_bulk_and_inline_methods_exist(): void
    {
        $this->assertTrue(method_exists(BrandResource::class, 'applyBrandDecision'));
        $this->assertTrue(method_exists(EditBrand::class, 'bulkApproveSelectedBrands'));
        $this->assertTrue(method_exists(EditBrand::class, 'bulkActivateSelectedBrands'));
        $this->assertTrue(method_exists(EditBrand::class, 'bulkUnregisterSelectedBrands'));
        $this->assertTrue(method_exists(EditBrand::class, 'bulkUpdateSelectedBrandsStatus'));
        $this->assertTrue(method_exists(EditBrand::class, 'updatedSelectAllBrands'));

        $resourceCode = file_get_contents(app_path('Filament/Resources/BrandResource.php'));
        $this->assertNotFalse($resourceCode);
        $this->assertStringContainsString("Action::make('activateBrand')", $resourceCode);
        $this->assertStringContainsString("Action::make('unregisterBrand')", $resourceCode);
        $this->assertStringContainsString("BulkAction::make('activateSelected')", $resourceCode);
        $this->assertStringContainsString("BulkAction::make('unregisterSelected')", $resourceCode);
    }

    public function test_seller_brand_edit_route_and_controller_method_exist(): void
    {
        $route = app('router')->getRoutes()->getByName('seller.brand.edit');
        $this->assertNotNull($route);
        $this->assertSame('seller/brand/edit', $route->uri());
        $this->assertTrue(method_exists(BrandController::class, 'editDetails'));

        $toggleRoute = app('router')->getRoutes()->getByName('seller.brand.toggle-status');
        $this->assertNotNull($toggleRoute);
        $this->assertSame('seller/brand/toggle-status', $toggleRoute->uri());
        $this->assertTrue(method_exists(BrandController::class, 'toggleStatus'));

        $deleteRoute = app('router')->getRoutes()->getByName('seller.brand.delete');
        $this->assertNotNull($deleteRoute);
        $this->assertSame('seller/brand/delete', $deleteRoute->uri());
        $this->assertTrue(method_exists(BrandController::class, 'deleteGroup'));

        $ctrlCode = file_get_contents(app_path('Http/Controllers/BrandController.php'));
        $this->assertStringContainsString('isMissingTrademark', $ctrlCode);
        $this->assertStringContainsString('resolveSellerBrandRows', $ctrlCode);
        $this->assertStringContainsString('resolveSellerUserId', $ctrlCode);
        $this->assertStringContainsString("Product::whereIn('brand_id'", $ctrlCode);
        $this->assertStringContainsString("Cache::forget('admin_active_products_badge')", $ctrlCode);
    }

    public function test_blade_templates_include_bulk_approval_and_seller_edit_ui(): void
    {
        $adminTableView = file_get_contents(resource_path('views/filament/forms/components/company-brands-table.blade.php'));
        $this->assertStringContainsString('wire:model="selectAllBrands"', $adminTableView);
        $this->assertStringContainsString('wire:model="selectedBrandIds"', $adminTableView);
        $this->assertStringContainsString('wire:click="bulkApproveSelectedBrands"', $adminTableView);
        $this->assertStringContainsString('wire:click="bulkActivateSelectedBrands"', $adminTableView);
        $this->assertStringContainsString('wire:click="bulkUnregisterSelectedBrands"', $adminTableView);
        $this->assertStringContainsString('wire:click="bulkUpdateSelectedBrandsStatus"', $adminTableView);
        $this->assertNotEmpty(Blade::compileString($adminTableView));

        $sellerBrandView = file_get_contents(resource_path('views/seller/brand.blade.php'));
        $this->assertStringContainsString('btn-edit-brand', $sellerBrandView);
        $this->assertStringContainsString('id="editBrandModal"', $sellerBrandView);
        $this->assertStringContainsString("route('seller.brand.edit')", $sellerBrandView);
        $this->assertStringContainsString("route('seller.brand.toggle-status')", $sellerBrandView);
        $this->assertStringContainsString("route('seller.brand.delete')", $sellerBrandView);
        $this->assertStringContainsString('Deactivate', $sellerBrandView);
        $this->assertStringContainsString('Activate', $sellerBrandView);
        $this->assertStringContainsString('Delete', $sellerBrandView);
        $this->assertStringContainsString('Unregistered (No Trademark No.)', $sellerBrandView);
        $this->assertNotEmpty(Blade::compileString($sellerBrandView));
    }
}
