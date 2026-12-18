<?php

namespace Tests\Unit;

use App\Http\Controllers\BoxPackingController;
use App\Http\Controllers\ProductController;
use App\Services\PaintPricingService;
use Tests\TestCase;

class GstPricingAndSizeManagementTest extends TestCase
{
    public function test_proper_gst_deduction_and_commission_calculation(): void
    {
        $service = new PaintPricingService();

        // ₹118 incl. 18% GST -> ₹100.00 Ex-GST Base -> +33.33% comm = ₹133.33 Display Price
        $this->assertSame(100.0, $service->extractBaseFactoryPrice(118.0, true, 18.0));
        $this->assertSame(133.33, $service->calculateCustomerDisplayPrice(118.0, 33.33, true, 18.0));

        // ₹128 incl. 28% GST -> ₹100.00 Base -> +25% comm = ₹125.00 Display Price
        $this->assertSame(100.0, $service->extractBaseFactoryPrice(128.0, true, 28.0));
        $this->assertSame(125.0, $service->calculateCustomerDisplayPrice(128.0, 25.0, true, 28.0));

        // ₹112 incl. 12% GST -> ₹100.00 Base -> +20% comm = ₹120.00 Display Price
        $this->assertSame(100.0, $service->extractBaseFactoryPrice(112.0, true, 12.0));
        $this->assertSame(120.0, $service->calculateCustomerDisplayPrice(112.0, 20.0, true, 12.0));

        // ₹105 incl. 5% GST -> ₹100.00 Base -> +10% comm = ₹110.00 Display Price
        $this->assertSame(100.0, $service->extractBaseFactoryPrice(105.0, true, 5.0));
        $this->assertSame(110.0, $service->calculateCustomerDisplayPrice(105.0, 10.0, true, 5.0));

        // Non-GST price uses raw factory price + commission
        $this->assertSame(100.0, $service->extractBaseFactoryPrice(100.0, false, 18.0));
        $this->assertSame(133.33, $service->calculateCustomerDisplayPrice(100.0, 33.33, false, 18.0));
    }

    public function test_size_management_routes_and_controller_methods_exist(): void
    {
        $quickCreateRoute = app('router')->getRoutes()->getByName('seller.boxpacking.quick-create');
        $this->assertNotNull($quickCreateRoute);
        $this->assertSame('seller/boxpacking/quick-create', $quickCreateRoute->uri());
        $this->assertTrue(method_exists(BoxPackingController::class, 'quickStore'));

        $manageSizeRoute = app('router')->getRoutes()->getByName('seller.product.manage-group-size');
        $this->assertNotNull($manageSizeRoute);
        $this->assertTrue(method_exists(ProductController::class, 'manageGroupSize'));
    }

    public function test_product_views_contain_size_controls_and_gst_formula(): void
    {
        $addView = file_get_contents(resource_path('views/product/add.blade.php'));
        $this->assertStringContainsString('quickCreateSizeModal', $addView);
        $this->assertStringContainsString("route('seller.boxpacking.quick-create')", $addView);

        $addNextView = file_get_contents(resource_path('views/product/addnext.blade.php'));
        $this->assertStringContainsString('calcExGstBase', $addNextView);
        $this->assertStringContainsString('addPackSizeToGroupStep2', $addNextView);
        $this->assertStringContainsString('editPackSizeInGroupStep2', $addNextView);

        $editView = file_get_contents(resource_path('views/product/edit.blade.php'));
        $this->assertStringContainsString('computeGstAndCommissionPricing', $editView);
        $this->assertStringContainsString('openAddGroupSizeModal', $editView);
        $this->assertStringContainsString('openEditGroupSizeModal', $editView);
        $this->assertStringContainsString('packing_id', $editView);
    }

    public function test_chunked_product_upload_routes_and_progress_eta_ui_exist(): void
    {
        $routes = app('router')->getRoutes();
        $this->assertNotNull($routes->getByName('seller.product.ajax-init'));
        $this->assertNotNull($routes->getByName('seller.product.ajax-save-skus'));
        $this->assertNotNull($routes->getByName('seller.product.ajax-finalize'));

        $this->assertTrue(method_exists(ProductController::class, 'ajaxStoreInit'));
        $this->assertTrue(method_exists(ProductController::class, 'ajaxStoreSkus'));
        $this->assertTrue(method_exists(ProductController::class, 'ajaxStoreFinalize'));

        $addNextView = file_get_contents(resource_path('views/product/addnext.blade.php'));
        $this->assertStringContainsString('uploadProgressModal', $addNextView);
        $this->assertStringContainsString('uploadProgressEta', $addNextView);
        $this->assertStringContainsString('skuEstimateSummaryPill', $addNextView);
    }

    public function test_box_packing_pcs_label_formatting(): void
    {
        $this->assertSame('1 Ltr (6 pcs/ box)', \App\Helper\Helper::formatBoxPackingWithPcs('1 Ltr', 6));
        $this->assertSame('20 Ltr (1 pc/ box)', \App\Helper\Helper::formatBoxPackingWithPcs('20 Ltr', 1));
        $this->assertSame('1 Kg x 20 Pc', \App\Helper\Helper::formatBoxPackingWithPcs('1 Kg x 20 Pc', 20));
        $this->assertSame('Custom Pack', \App\Helper\Helper::formatBoxPackingWithPcs('Custom Pack', 0));
    }

    public function test_compiled_product_views_have_valid_php_syntax(): void
    {
        $compiler = app('blade.compiler');
        foreach (['product/add.blade.php', 'product/addnext.blade.php', 'product/edit.blade.php'] as $relPath) {
            $compiledPhp = $compiler->compileString(file_get_contents(resource_path('views/' . $relPath)));
            $tmpFile = tempnam(sys_get_temp_dir(), 'blade_lint_');
            file_put_contents($tmpFile, $compiledPhp);
            $output = [];
            $exitCode = 0;
            exec('php -l ' . escapeshellarg($tmpFile) . ' 2>&1', $output, $exitCode);
            @unlink($tmpFile);
            $this->assertSame(0, $exitCode, "Syntax error in compiled {$relPath}: " . implode("\n", $output));
        }
    }
}
