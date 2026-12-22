<?php

namespace Tests\Unit;

use App\Services\SellerDashboardService;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class SellerDashboardTest extends TestCase
{
    public function test_normalize_pipeline_bucket_maps_statuses_cleanly(): void
    {
        $this->assertSame('order_received', SellerDashboardService::normalizePipelineBucket(null));
        $this->assertSame('order_received', SellerDashboardService::normalizePipelineBucket('pending'));
        $this->assertSame('order_received', SellerDashboardService::normalizePipelineBucket('Wait For Confirmation'));
        $this->assertSame('order_received', SellerDashboardService::normalizePipelineBucket('Order Received'));

        $this->assertSame('order_processing', SellerDashboardService::normalizePipelineBucket('Order Processing'));
        $this->assertSame('order_processing', SellerDashboardService::normalizePipelineBucket('Order Processed'));

        $this->assertSame('out_for_delivery', SellerDashboardService::normalizePipelineBucket('Out For Delivery'));
        $this->assertSame('out_for_delivery', SellerDashboardService::normalizePipelineBucket('In Transit'));

        $this->assertSame('delivered', SellerDashboardService::normalizePipelineBucket('Successfully Delivered'));
        $this->assertSame('delivered', SellerDashboardService::normalizePipelineBucket('Delivered'));
        $this->assertSame('delivered', SellerDashboardService::normalizePipelineBucket('completed'));

        $this->assertSame('cancelled', SellerDashboardService::normalizePipelineBucket('Cancelled by Buyer'));
        $this->assertSame('cancelled', SellerDashboardService::normalizePipelineBucket('Rejected'));
        $this->assertSame('returned', SellerDashboardService::normalizePipelineBucket('Return Requested'));
    }

    public function test_admin_controller_passes_seller_dashboard_metrics(): void
    {
        $ctrl = file_get_contents(app_path('Http/Controllers/AdminController.php'));
        $this->assertNotFalse($ctrl);

        $this->assertStringContainsString('SellerDashboardService $dashboardService', $ctrl);
        $this->assertStringContainsString('resolveSellerUserId()', $ctrl);
        $this->assertStringContainsString('buildForSeller($sellerUserId)', $ctrl);
        $this->assertStringContainsString("view('seller.dashboard', compact('dashboard'))", $ctrl);
    }

    public function test_seller_dashboard_blade_shows_business_figures_removes_clutter_and_compiles(): void
    {
        $blade = file_get_contents(resource_path('views/seller/dashboard.blade.php'));
        $this->assertNotFalse($blade);

        // Key seller figures & sections present
        $this->assertStringContainsString('Total Paid Revenue', $blade);
        $this->assertStringContainsString('Total Paid Orders', $blade);
        $this->assertStringContainsString('Pending Dispatch / Action', $blade);
        $this->assertStringContainsString('Catalogue &amp; SKUs', $blade);
        $this->assertStringContainsString('Order Fulfilment Pipeline', $blade);
        $this->assertStringContainsString('21-Day Payout &amp; Return Overview', $blade);
        $this->assertStringContainsString('Recent Paid Orders', $blade);
        $this->assertStringContainsString('Top Ordered Products', $blade);
        $this->assertStringContainsString('Catalogue &amp; Account Health', $blade);

        // Unnecessary widgets and commission % removed
        $this->assertStringNotContainsString('Thought of the Day', $blade);
        $this->assertStringNotContainsString('Albert Schweitzer', $blade);
        $this->assertStringNotContainsString('Getting Started with Apni Factory', $blade);
        $this->assertStringNotContainsString('Successfully registered to', $blade);
        $this->assertStringNotContainsString('Update Banner', $blade);
        $this->assertStringNotContainsString('33.33', $blade);
        $this->assertStringNotContainsString('Commission:', $blade);

        // Compiles cleanly as valid Blade/PHP
        $compiled = Blade::compileString($blade);
        $this->assertNotEmpty($compiled);
    }
}
