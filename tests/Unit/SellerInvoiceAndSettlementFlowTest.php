<?php

namespace Tests\Unit;

use App\Http\Controllers\FinancialSettlementWebController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SellerInvoiceHubController;
use App\Models\Order;
use App\Services\CommissionSettlementInvoiceService;
use App\Services\OrderWindowPolicyService;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class SellerInvoiceAndSettlementFlowTest extends TestCase
{
    public function test_extended_cancel_window_policy_holds_until_accept_and_invoice(): void
    {
        $service = app(OrderWindowPolicyService::class);
        $order = new Order(['orderno' => 'AF-UNIT-101']);
        $order->id = 101;
        $order->created_at = now()->subDays(3);

        // 1. Even after 72 hours, still cancellable if pending
        $pending = $service->computeCancelWindow(
            $order,
            collect([(object) ['status' => 'Pending', 'created_at' => now()->subDays(3)->toDateTimeString()]]),
            null,
            (object) ['status' => '0', 'invoiceno' => '', 'invoice' => 'NA']
        );
        $this->assertTrue($pending['eligible']);
        $this->assertFalse($pending['seller_accepted']);
        $this->assertFalse($pending['seller_invoice_uploaded']);

        // 2. Seller accepted, but no invoice uploaded yet -> STILL cancellable
        $acceptedOnly = $service->computeCancelWindow(
            $order,
            collect([(object) ['status' => 'Order Processed', 'created_at' => now()->subDay()->toDateTimeString()]]),
            null,
            (object) ['status' => '1', 'invoiceno' => '', 'invoice' => 'NA']
        );
        $this->assertTrue($acceptedOnly['eligible']);
        $this->assertTrue($acceptedOnly['seller_accepted']);
        $this->assertFalse($acceptedOnly['seller_invoice_uploaded']);

        // 3. Seller accepted AND uploaded invoice -> cancellation closes
        $locked = $service->computeCancelWindow(
            $order,
            collect([(object) ['status' => 'Order Processed', 'created_at' => now()->subDay()->toDateTimeString()]]),
            null,
            (object) ['status' => '1', 'invoiceno' => 'ABC/2026/001', 'invoice' => 'NA']
        );
        $this->assertFalse($locked['eligible']);
        $this->assertTrue($locked['seller_accepted']);
        $this->assertTrue($locked['seller_invoice_uploaded']);
        $this->assertSame('ABC/2026/001', $locked['seller_invoice_no']);
    }

    public function test_order_controller_sends_invoice_to_seller_and_gates_seller_invoice_on_delivery(): void
    {
        $this->assertTrue(method_exists(OrderController::class, 'OrderInvoiceForSeller'));
        $this->assertTrue(method_exists(OrderController::class, 'syncOrderInvoiceAndTrackingLinkage'));
        $this->assertTrue(method_exists(OrderController::class, 'renderOrderInvoicePdfBytes'));

        $ctrlSrc = file_get_contents(app_path('Http/Controllers/OrderController.php'));
        $this->assertStringContainsString('Order-Details-Receipt-', $ctrlSrc);
        $this->assertStringContainsString('$sellerEmail', $ctrlSrc);
        $this->assertStringContainsString("'seller_invoice_url'", $ctrlSrc);
        $this->assertStringContainsString("'order_details_receipt_url'", $ctrlSrc);
        $this->assertStringContainsString('save_invoice_details', $ctrlSrc);
        $this->assertStringContainsString('acknowledgeDelivery', $ctrlSrc);
    }

    public function test_commission_and_settlement_pdf_blade_matches_statement_format_without_accounting_guide(): void
    {
        $bladePath = resource_path('views/creditcmsn_invoice.blade.php');
        $this->assertFileExists($bladePath);
        $content = file_get_contents($bladePath);

        $this->assertStringContainsString('Apni Factory Commission Tax Invoice', $content);
        $this->assertStringContainsString('SELLER SETTLEMENT STATEMENT', $content);
        $this->assertStringContainsString('Linked Seller Invoice No.', $content);
        $this->assertStringContainsString('Total amount collected from buyer (invoice value)', $content);
        $this->assertStringContainsString('Less: Marketplace commission', $content);
        $this->assertStringContainsString('Less: GST on commission', $content);
        $this->assertStringContainsString('Less: GST TCS u/s 52', $content);
        $this->assertStringContainsString('Net amount payable to seller', $content);

        // User explicitly asked NOT to implement Seller Accounting Entries or GST Return Reporting Guide
        $this->assertStringNotContainsString('Apni Factory Clearing A/c', $content);
        $this->assertStringNotContainsString('GST Return Reporting Guide', $content);

        $compiled = Blade::compileString($content);
        $tmpFile = tempnam(sys_get_temp_dir(), 'blade_comm_settle_') . '.php';
        file_put_contents($tmpFile, $compiled);

        $output = [];
        $exitCode = 0;
        exec('php -l ' . escapeshellarg($tmpFile) . ' 2>&1', $output, $exitCode);
        @unlink($tmpFile);

        $this->assertSame(0, $exitCode, implode("\n", $output));
    }

    public function test_admin_only_commission_generation_and_payout_hook_exist(): void
    {
        $this->assertTrue(method_exists(CommissionSettlementInvoiceService::class, 'issueAndSendForSettlement'));
        $this->assertTrue(method_exists(FinancialSettlementWebController::class, 'downloadSettlementPdf'));
        $this->assertTrue(method_exists(FinancialSettlementWebController::class, 'issueAndSendCommissionInvoice'));

        $payoutSrc = file_get_contents(app_path('Services/SellerPayoutService.php'));
        $this->assertStringContainsString('CommissionSettlementInvoiceService', $payoutSrc);
        $this->assertStringContainsString('issueAndSendForSettlement', $payoutSrc);

        $pageSrc = file_get_contents(app_path('Http/Controllers/PageController.php'));
        $this->assertStringContainsString('Only Admin can generate Commission Invoices', $pageSrc);

        $finSrc = file_get_contents(app_path('Http/Controllers/FinancialSettlementWebController.php'));
        $this->assertStringContainsString('Only Apni Factory Admin can generate Commission Tax Invoices', $finSrc);
    }

    public function test_seller_invoices_hub_has_four_tabs_and_compiles_cleanly(): void
    {
        $this->assertTrue(method_exists(SellerInvoiceHubController::class, 'index'));
        $this->assertTrue(method_exists(SellerInvoiceHubController::class, 'uploadSellerInvoice'));

        $hubPath = resource_path('views/seller/invoices/index.blade.php');
        $this->assertFileExists($hubPath);
        $content = file_get_contents($hubPath);

        $this->assertStringContainsString('Order Details Receipts', $content);
        $this->assertStringContainsString('Commission &amp; Settlement', $content);
        $this->assertStringContainsString('Seller Invoices &amp; LR', $content);
        $this->assertStringContainsString('Marketing Invoices', $content);
        $this->assertStringContainsString('No Marketing Invoices Available', $content);
        $this->assertStringNotContainsString('Generate Credit Notes', $content);
        $this->assertStringNotContainsString("'INV-' . \$order->orderno", file_get_contents(app_path('Http/Controllers/SellerInvoiceHubController.php')));

        $compiled = Blade::compileString($content);
        $tmpFile = tempnam(sys_get_temp_dir(), 'blade_seller_hub_') . '.php';
        file_put_contents($tmpFile, $compiled);

        $output = [];
        $exitCode = 0;
        exec('php -l ' . escapeshellarg($tmpFile) . ' 2>&1', $output, $exitCode);
        @unlink($tmpFile);

        $this->assertSame(0, $exitCode, implode("\n", $output));
    }
}
