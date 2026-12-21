<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class SellerPanelCleanupTest extends TestCase
{
    public function test_seller_sidebar_and_order_list_remove_unnecessary_statuses_and_commission_links(): void
    {
        $sidebar = file_get_contents(resource_path('views/sidebar.blade.php'));
        $this->assertNotFalse($sidebar);

        $this->assertStringContainsString("['status' => 'Order Received']", $sidebar);
        $this->assertStringContainsString("['status' => 'Order Processing']", $sidebar);
        $this->assertStringContainsString("['status' => 'Out For Delivery']", $sidebar);
        $this->assertStringContainsString("['status' => 'Successfully Delivered']", $sidebar);
        $this->assertStringContainsString('Return Management', $sidebar);
        $this->assertStringContainsString('Settlements &amp; Statements', $sidebar);

        // Unnecessary statuses and commission agreement link removed from seller sidebar
        $this->assertStringNotContainsString("['status' => 'Order Processed']", $sidebar);
        $this->assertStringNotContainsString("['status' => 'In Transit']", $sidebar);
        $this->assertStringNotContainsString("['status' => 'Pending']", $sidebar);
        $this->assertStringNotContainsString("['status' => 'Returned']", $sidebar);
        $this->assertStringNotContainsString('Commission Agreements', $sidebar);
        $this->assertStringNotContainsString('Commission &amp; Settlements', $sidebar);

        $orderList = file_get_contents(resource_path('views/order/list.blade.php'));
        $this->assertNotFalse($orderList);
        $this->assertStringContainsString('value="Order Received"', $orderList);
        $this->assertStringContainsString('value="Order Processing"', $orderList);
        $this->assertStringContainsString('value="Out For Delivery"', $orderList);
        $this->assertStringContainsString('value="Successfully Delivered"', $orderList);
        $this->assertStringNotContainsString('value="In Transit"', $orderList);
        $this->assertStringNotContainsString('value="Returned"', $orderList);
        $this->assertStringNotContainsString('value="Pending"', $orderList);
    }

    public function test_order_controller_sellerorderlist_handles_streamlined_status_groups(): void
    {
        $ctrl = file_get_contents(app_path('Http/Controllers/OrderController.php'));
        $this->assertNotFalse($ctrl);

        $this->assertStringContainsString("['order processing', 'order processed']", $ctrl);
        $this->assertStringContainsString("['out for delivery', 'in transit']", $ctrl);
        $this->assertStringContainsString("['delivered', 'successfully delivered', 'completed']", $ctrl);
    }

    public function test_seller_ui_views_do_not_expose_commission_percentages_and_compile_cleanly(): void
    {
        $sellerViews = [
            'views/sidebar.blade.php',
            'views/seller/profile.blade.php',
            'views/order/detail.blade.php',
            'views/order/list.blade.php',
            'views/product/addnext.blade.php',
            'views/product/edit.blade.php',
            'views/product/category_pricing.blade.php',
            'views/product/paint_pricing.blade.php',
            'views/product/bulk-upload.blade.php',
            'views/seller/commissions/agreements.blade.php',
            'views/seller/commissions/order-snapshot.blade.php',
            'views/seller/creditnotedetail.blade.php',
            'views/creditcmsn_invoice.blade.php',
            'views/seller/catalogue/bulk.blade.php',
        ];

        $forbiddenUiStrings = [
            'Category Commission:',
            'Credit Rate',
            'Markup Rate',
            'Your Commission Rate:',
            'Commission %',
            'Standard Commission Rate',
            'default commission rate:',
            'Apnifactory Commission @',
            'comm. (Locked)',
            '% comm. (Auto)',
            'Category Commission Rate:',
            'Display Price (+',
            'Commission: {{',
        ];

        foreach ($sellerViews as $relPath) {
            $fullPath = resource_path($relPath);
            $this->assertFileExists($fullPath);
            $content = file_get_contents($fullPath);
            $this->assertNotFalse($content);

            foreach ($forbiddenUiStrings as $needle) {
                $this->assertStringNotContainsString(
                    $needle,
                    $content,
                    "Forbidden seller commission UI text [{$needle}] found in {$relPath}"
                );
            }

            $compiled = Blade::compileString($content);
            $this->assertNotEmpty($compiled, "Blade compilation failed for {$relPath}");
        }

        // Verify Paint Pricing & Bulk Upload do not render $company->comission directly in UI
        $paintPricing = file_get_contents(resource_path('views/product/paint_pricing.blade.php'));
        $this->assertStringNotContainsString('Platform adds {{ $company->comission', $paintPricing);

        $bulkUpload = file_get_contents(resource_path('views/product/bulk-upload.blade.php'));
        $this->assertStringNotContainsString('{{ $company->comission', $bulkUpload);

        // Verify Commission invoice percentage is gated behind Admin check
        $commInvoice = file_get_contents(resource_path('views/creditcmsn_invoice.blade.php'));
        $this->assertStringContainsString("auth()->user()->isAdmin()", $commInvoice);
    }
}
