<?php

namespace Tests\Unit;

use App\Http\Controllers\AdminCatalogueReviewWebController;
use Tests\TestCase;

class GstReviewBucketBulkApprovalTest extends TestCase
{
    public function test_bulk_approve_route_and_controller_method_exist(): void
    {
        $route = app('router')->getRoutes()->getByName('admin.catalogue.reviews.bulk-approve');
        $this->assertNotNull($route);
        $this->assertSame('admin/catalogue/reviews/bulk-approve', $route->uri());
        $this->assertTrue(method_exists(AdminCatalogueReviewWebController::class, 'bulkApprove'));
        $this->assertTrue(method_exists(AdminCatalogueReviewWebController::class, 'approve'));
        $this->assertTrue(method_exists(AdminCatalogueReviewWebController::class, 'updatePricing'));
    }

    public function test_controller_handles_save_and_approve_and_clears_badge_cache(): void
    {
        $controllerSource = file_get_contents(app_path('Http/Controllers/AdminCatalogueReviewWebController.php'));
        $this->assertStringContainsString('approve_after_save', $controllerSource);
        $this->assertStringContainsString("Cache::forget('admin_active_products_badge')", $controllerSource);
        $this->assertStringContainsString('function bulkApprove', $controllerSource);
    }

    public function test_product_review_bucket_blade_and_page_query_support_bulk_and_visible_approval(): void
    {
        $bladeSource = file_get_contents(resource_path('views/filament/pages/product-review-bucket.blade.php'));
        $this->assertStringContainsString('bulkApproveGstForm', $bladeSource);
        $this->assertStringContainsString('selectAllPendingGst', $bladeSource);
        $this->assertStringContainsString('gst-pending-checkbox', $bladeSource);
        $this->assertStringContainsString('approve_after_save', $bladeSource);
        $this->assertStringContainsString("session('success')", $bladeSource);
        $this->assertStringContainsString("session('error')", $bladeSource);
        $this->assertStringContainsString('#16a34a', $bladeSource);

        $pageSource = file_get_contents(app_path('Filament/Pages/ProductReviewBucket.php'));
        $this->assertStringContainsString("['pending_review', 'resubmitted']", $pageSource);
    }
}
