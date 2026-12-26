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
        $this->assertNotNull($routes->getByName('seller.product.ajax-upload-image'));
        $this->assertNotNull($routes->getByName('seller.product.ajax-save-skus'));
        $this->assertNotNull($routes->getByName('seller.product.ajax-finalize'));

        $this->assertTrue(method_exists(ProductController::class, 'ajaxStoreInit'));
        $this->assertTrue(method_exists(ProductController::class, 'ajaxUploadImage'));
        $this->assertTrue(method_exists(ProductController::class, 'ajaxStoreSkus'));
        $this->assertTrue(method_exists(ProductController::class, 'ajaxStoreFinalize'));

        $addNextView = file_get_contents(resource_path('views/product/addnext.blade.php'));
        $this->assertStringContainsString('uploadProgressModal', $addNextView);
        $this->assertStringContainsString('uploadProgressEta', $addNextView);
        $this->assertStringContainsString('skuEstimateSummaryPill', $addNextView);
        $this->assertStringContainsString('parseApiJsonResponse', $addNextView);
        $this->assertStringContainsString('prepareImageFileForUpload', $addNextView);
        $this->assertStringContainsString('ajax-upload-image', $addNextView);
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

    public function test_pack_size_and_pcs_sort_high_to_low_for_seller_and_small_to_high_for_buyers(): void
    {
        $sample = collect([
            (object) ['id' => 1, 'name' => '20 Ltr', 'pcs' => 1],
            (object) ['id' => 2, 'name' => '500 ML', 'pcs' => 24],
            (object) ['id' => 3, 'name' => '1 Ltr', 'pcs' => 20],
            (object) ['id' => 4, 'name' => '1 Ltr', 'pcs' => 1],
            (object) ['id' => 5, 'name' => '10 Ltr', 'pcs' => 1],
            (object) ['id' => 6, 'name' => '4 Ltr', 'pcs' => 4],
            (object) ['id' => 7, 'name' => '1 Ltr', 'pcs' => 6],
            (object) ['id' => 8, 'name' => '50 ML', 'pcs' => 10],
            (object) ['id' => 9, 'name' => '500 ML', 'pcs' => 8],
        ]);

        // Seller Edit & Add Product default: High-to-Low size (e.g. 20 Ltr -> 10 Ltr -> 4 Ltr -> 1 Ltr -> 500 ML -> 50 ML)
        $sortedHighToLow = \App\Helper\Helper::sortBoxPackings($sample)
            ->map(fn ($p) => \App\Helper\Helper::formatBoxPackingWithPcs($p->name, $p->pcs))
            ->values()
            ->all();

        $this->assertSame([
            '20 Ltr (1 pc/ box)',
            '10 Ltr (1 pc/ box)',
            '4 Ltr (4 pcs/ box)',
            '1 Ltr (1 pc/ box)',
            '1 Ltr (6 pcs/ box)',
            '1 Ltr (20 pcs/ box)',
            '500 ML (8 pcs/ box)',
            '500 ML (24 pcs/ box)',
            '50 ML (10 pcs/ box)',
        ], $sortedHighToLow);

        // Pipe / fractional inches also sort numerically high-to-low for Edit & Add Product
        $pipeSample = collect([
            (object) ['id' => 10, 'name' => '2 Inch (50 mm)', 'pcs' => 5],
            (object) ['id' => 11, 'name' => '1/2 Inch (15MM)', 'pcs' => 50],
            (object) ['id' => 12, 'name' => '1 1/4 Inch (32 MM)', 'pcs' => 15],
            (object) ['id' => 13, 'name' => '3/4 Inch (20MM)', 'pcs' => 40],
        ]);
        $sortedPipe = \App\Helper\Helper::sortBoxPackings($pipeSample)->pluck('name')->all();
        $this->assertSame([
            '2 Inch (50 mm)',
            '1 1/4 Inch (32 MM)',
            '3/4 Inch (20MM)',
            '1/2 Inch (15MM)',
        ], $sortedPipe);

        // Optional ascending mode for buyer catalog
        $sortedAsc = \App\Helper\Helper::sortBoxPackings($sample, false)
            ->map(fn ($p) => \App\Helper\Helper::formatBoxPackingWithPcs($p->name, $p->pcs))
            ->values()
            ->all();
        $this->assertSame('50 ML (10 pcs/ box)', $sortedAsc[0]);
        $this->assertSame('20 Ltr (1 pc/ box)', end($sortedAsc));
    }

    public function test_recently_updated_shade_group_sorts_last(): void
    {
        $groups = [
            ['group_id' => 'group_1', 'name' => 'Group 1', 'updated_at' => '2026-12-24T16:10:00.000000+05:30'],
            ['group_id' => 'group_2', 'name' => 'Group 2', 'updated_at' => null],
            ['group_id' => 'group_3', 'name' => 'Group 3', 'updated_at' => '2026-12-24T16:05:00.000000+05:30'],
        ];

        $sorted = PaintPricingService::sortGroupsRecentlyUpdatedLast($groups);
        $this->assertSame(['Group 2', 'Group 3', 'Group 1'], array_column($sorted, 'name'));
    }

    public function test_product_edit_has_save_button_gst_near_price_shade_search_and_alphabetical_ordering(): void
    {
        $editView = file_get_contents(resource_path('views/product/edit.blade.php'));
        $this->assertStringContainsString('id="newGroupShadeSearch"', $editView);
        $this->assertStringContainsString('filterEditNewGroupShades', $editView);
        $this->assertStringContainsString('filterGroupAssignedShades', $editView);
        $this->assertStringContainsString('filterDropdownShades', $editView);
        $this->assertStringContainsString('filterSelectByText', $editView);
        $this->assertStringContainsString('<i class="fa-solid fa-floppy-disk me-1"></i> Save', $editView);
        $this->assertStringNotContainsString('> Create Group', $editView);

        // Verify GST button lives inside the Base Factory Prices header & Factory Price tier row
        $this->assertMatchesRegularExpression('/Base Factory Prices for Pack Sizes:.*new_grp_gst/s', $editView);
        $this->assertMatchesRegularExpression('/1\. Factory Price.*edit_gst_/s', $editView);

        $ctrlCode = file_get_contents(app_path('Http/Controllers/ProductController.php'));
        $this->assertStringContainsString("orderBy('name', 'asc')", $ctrlCode);
        $this->assertStringContainsString('serializeGroupsWithRecency', $ctrlCode);
        $this->assertStringContainsString('sortBoxPackings', $ctrlCode);

        $helperCode = file_get_contents(app_path('Helper/helper.php'));
        $this->assertStringContainsString("orderBy(\"name\", \"asc\")", $helperCode);
        $this->assertStringContainsString('sortBoxPackings', $helperCode);

        $addView = file_get_contents(resource_path('views/product/add.blade.php'));
        $this->assertStringContainsString('sortPackingsSmallToHighJs', $addView);
        $this->assertStringContainsString('sortShadesAlphaJs', $addView);

        $listView = file_get_contents(resource_path('views/product/list.blade.php'));
        $this->assertStringNotContainsString('strtotime($lt->created_at)', $listView);
        $this->assertStringContainsString("timezone('Asia/Kolkata')", $listView);
        $this->assertStringContainsString("'created_at'      => now()", file_get_contents(app_path('Http/Controllers/ProductController.php')));
    }
}
