<?php

namespace Tests\Unit;

use App\Filament\Resources\ProductResource\Pages\EditProduct;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class AdminGroupWiseProductMatrixTest extends TestCase
{
    public function test_product_resource_mounts_group_wise_matrix_view_field(): void
    {
        $source = file_get_contents(app_path('Filament/Resources/ProductResource.php'));

        $this->assertStringContainsString("ViewField::make('shade_groups_matrix')", $source);
        $this->assertStringContainsString("->view('filament.forms.components.product-shade-groups-matrix')", $source);
        $this->assertStringNotContainsString("Repeater::make('product_attributes')", $source);
    }

    public function test_edit_product_page_exposes_all_seller_style_group_actions(): void
    {
        $expectedMethods = [
            'refreshShadeGroupsState',
            'updateGroupPricingAdmin',
            'recalculateGroupDisplayPricesAdmin',
            'addShadeToGroupAdmin',
            'removeShadeFromGroupAdmin',
            'addSizeToGroupAdmin',
            'swapGroupSizeAdmin',
            'removeSizeFromGroupAdmin',
            'createQuickBoxPackingAdmin',
            'createShadeGroupAdmin',
            'deleteShadeGroupAdmin',
        ];

        foreach ($expectedMethods as $method) {
            $this->assertTrue(
                method_exists(EditProduct::class, $method),
                "Missing EditProduct group matrix method: {$method}"
            );
        }

        $editSource = file_get_contents(app_path('Filament/Resources/ProductResource/Pages/EditProduct.php'));
        $this->assertStringContainsString('getEffectiveCommissionRate(', $editSource);
        $this->assertStringNotContainsString('getEffectiveCommissionRate(Auth::id()', $editSource);
    }

    public function test_product_controller_group_methods_scope_commission_to_product_owner(): void
    {
        $controllerSource = file_get_contents(app_path('Http/Controllers/ProductController.php'));

        $this->assertGreaterThanOrEqual(
            3,
            substr_count($controllerSource, 'getEffectiveCommissionRate($product->user_id'),
            'Group pricing endpoints should calculate commission using $product->user_id so Admin edits match seller company commission.'
        );
    }

    public function test_admin_group_matrix_blade_compiles_with_valid_php_and_contains_tiers(): void
    {
        $bladePath = resource_path('views/filament/forms/components/product-shade-groups-matrix.blade.php');
        $this->assertFileExists($bladePath);

        $content = file_get_contents($bladePath);
        $this->assertStringContainsString('1. Factory Price', $content);
        $this->assertStringContainsString('2. Display Price', $content);
        $this->assertStringContainsString('3. MRP Price', $content);
        $this->assertStringContainsString('GST Included?', $content);
        $this->assertStringContainsString('Update Group Pricing', $content);
        $this->assertStringContainsString('Add New Shade Group', $content);

        $compiled = Blade::compileString($content);
        $tmpFile = tempnam(sys_get_temp_dir(), 'blade_admin_matrix_') . '.php';
        file_put_contents($tmpFile, $compiled);

        $output = [];
        $exitCode = 0;
        exec('php -l ' . escapeshellarg($tmpFile) . ' 2>&1', $output, $exitCode);
        @unlink($tmpFile);

        $this->assertSame(0, $exitCode, "Blade compiled PHP lint failed:\n" . implode("\n", $output));
    }

    public function test_format_shade_groups_reconciles_extra_groups_from_product_attributes(): void
    {
        $serviceSource = file_get_contents(app_path('Services/PaintPricingService.php'));
        $this->assertStringContainsString('$uncoveredAttrs', $serviceSource);
        $this->assertStringContainsString('$coveredGroupNames', $serviceSource);

        $controllerSource = file_get_contents(app_path('Http/Controllers/ProductController.php'));
        $this->assertStringContainsString("\$product->unsetRelation('product_attributes')", $controllerSource);
        $this->assertStringContainsString('Please enter a valid Factory Price (> 0)', $controllerSource);
    }
}
