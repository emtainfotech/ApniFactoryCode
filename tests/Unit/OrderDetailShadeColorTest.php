<?php

namespace Tests\Unit;

use App\Helper\Helper;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class OrderDetailShadeColorTest extends TestCase
{
    public function test_normalize_hex_color_formats_valid_colors_and_rejects_empty(): void
    {
        $this->assertSame('#1E90FF', Helper::normalizeHexColor('#1e90ff'));
        $this->assertSame('#AABBCC', Helper::normalizeHexColor('aabbcc'));
        $this->assertSame('#F0A', Helper::normalizeHexColor('f0a'));
        $this->assertSame('rgb(10, 20, 30)', Helper::normalizeHexColor('rgb(10, 20, 30)'));
        $this->assertNull(Helper::normalizeHexColor(''));
        $this->assertNull(Helper::normalizeHexColor('N/A'));
        $this->assertNull(Helper::normalizeHexColor('Citrus'));
    }

    public function test_resolve_order_shade_visual_reads_hex_image_and_named_fallback(): void
    {
        $direct = Helper::resolveOrderShadeVisual([
            'color'   => 'Citrus',
            'hexcode' => 'd9e021',
        ]);
        $this->assertSame('Citrus', $direct['name']);
        $this->assertSame('#D9E021', $direct['hex']);

        $named = Helper::resolveOrderShadeVisual([
            'color' => 'Blue',
        ]);
        $this->assertSame('Blue', $named['name']);
        $this->assertSame('blue', $named['hex']);

        $imgOnly = Helper::resolveOrderShadeVisual([
            'color'       => 'Metallic Silver',
            'shade_image' => 'shadecard/silver.png',
        ]);
        $this->assertSame('Metallic Silver', $imgOnly['name']);
        $this->assertNull($imgOnly['hex']);
        $this->assertNotNull($imgOnly['image_url']);
        $this->assertStringContainsString('shadecard/silver.png', $imgOnly['image_url']);

        $empty = Helper::resolveOrderShadeVisual([]);
        $this->assertSame('N/A', $empty['name']);
        $this->assertNull($empty['hex']);
    }

    public function test_format_indian_date_time_converts_utc_to_ist_and_guards_epoch_null(): void
    {
        $this->assertSame('21 Dec 2026, 02:59 PM IST', Helper::formatIndianDateTime('2026-12-21 09:29:00'));
        $this->assertSame('Timestamp not recorded', Helper::formatIndianDateTime(null, 'd M Y, h:i A', 'Timestamp not recorded'));
        $this->assertSame('Timestamp not recorded', Helper::formatIndianDateTime('', 'd M Y, h:i A', 'Timestamp not recorded'));
        $this->assertSame('Timestamp not recorded', Helper::formatIndianDateTime('1970-01-01 00:00:00', 'd M Y, h:i A', 'Timestamp not recorded'));
        $this->assertSame('—', Helper::formatIndianDateTime('0000-00-00 00:00:00'));
    }

    public function test_resolve_order_line_pricing_fixes_after_disc_and_infers_pcs(): void
    {
        // Legacy order row where amntaftrcoupn fell back to totalprice=0.20 while rate=0.01 and coupon=0
        $legacyNoDiscount = Helper::resolveOrderLinePricing([
            'qty'           => 1,
            'boxpacking'    => '1 Ltr',
            'prprice'       => 0.01,
            'coupon'        => 0,
            'amntaftrcoupn' => 0.20,
            'unitprice'     => 0.20,
            'totalprice'    => 0.20,
            'tax'           => 18,
        ]);
        $this->assertSame(1, $legacyNoDiscount['qty']);
        $this->assertSame(20, $legacyNoDiscount['box_pcs']);
        $this->assertSame(20, $legacyNoDiscount['total_pcs']);
        $this->assertSame(0.01, $legacyNoDiscount['rate']);
        $this->assertSame(0.01, $legacyNoDiscount['after_disc']);
        $this->assertSame(0.20, $legacyNoDiscount['box_price']);
        $this->assertSame(0.20, $legacyNoDiscount['subtotal']);

        // Discounted order row where coupon was applied
        $discounted = Helper::resolveOrderLinePricing([
            'qty'           => 2,
            'boxpcs'        => 10,
            'boxpacking'    => '1 Ltr',
            'prprice'       => 50.00,
            'coupon'        => 5.00,
            'amntaftrcoupn' => 45.00,
            'unitprice'     => 450.00,
            'totalprice'    => 900.00,
            'tax'           => 18,
        ]);
        $this->assertSame(10, $discounted['box_pcs']);
        $this->assertSame(20, $discounted['total_pcs']);
        $this->assertSame(45.00, $discounted['after_disc']);
        $this->assertSame(900.00, $discounted['subtotal']);
    }

    public function test_seller_and_admin_order_views_and_controller_contain_fixes_and_compile(): void
    {
        $sellerHtml = file_get_contents(resource_path('views/order/detail.blade.php'));
        $this->assertStringContainsString('resolveOrderShadeVisual', $sellerHtml);
        $this->assertStringContainsString('resolveOrderLinePricing', $sellerHtml);
        $this->assertStringContainsString('formatIndianDateTime', $sellerHtml);
        $this->assertStringContainsString('Date &amp; Time (IST)', $sellerHtml);
        $this->assertStringNotContainsString('strtotime($lt->created_at)', $sellerHtml);

        $listHtml = file_get_contents(resource_path('views/order/list.blade.php'));
        $this->assertStringContainsString('formatIndianDateTime', $listHtml);

        $adminHtml = file_get_contents(resource_path('views/filament/pages/view-order.blade.php'));
        $this->assertStringContainsString('resolveOrderShadeVisual', $adminHtml);
        $this->assertStringContainsString('resolveOrderLinePricing', $adminHtml);
        $this->assertStringContainsString('formatIndianDateTime', $adminHtml);

        $controllerSrc = file_get_contents(app_path('Http/Controllers/OrderController.php'));
        $this->assertStringContainsString('$attr["hexcode"]', $controllerSrc);
        $this->assertStringContainsString('"created_at" => $nowTs', $controllerSrc);
        $this->assertStringContainsString('"updated_at" => $nowTs', $controllerSrc);

        foreach (['resources/views/order/detail.blade.php', 'resources/views/order/list.blade.php', 'resources/views/filament/pages/view-order.blade.php'] as $viewFile) {
            $compiled = Blade::compileString(file_get_contents(base_path($viewFile)));
            $this->assertNotEmpty($compiled);
        }

        $snippet = Blade::render(
            '@php $v = \App\Helper\Helper::resolveOrderShadeVisual($row); @endphp<span class="color-dot" style="background-color: {{ $v[\'hex\'] }};"></span><span>{{ $v[\'name\'] }}</span>',
            ['row' => ['color' => 'Citrus', 'hexcode' => '#f59e0b']]
        );
        $this->assertStringContainsString('background-color: #F59E0B;', $snippet);
        $this->assertStringContainsString('Citrus', $snippet);
    }

    public function test_order_tracks_transname_migration_self_heal_and_document_extension_preservation(): void
    {
        $migrationSrc = file_get_contents(database_path('migrations/2026_12_21_110001_add_transname_to_order_tracks_table.php'));
        $this->assertStringContainsString("Schema::hasColumn('order_tracks', 'transname')", $migrationSrc);

        $providerSrc = file_get_contents(app_path('Providers/AppServiceProvider.php'));
        $this->assertMatchesRegularExpression('/schema_bootstrapped_\d+_v\d+\.flag/', $providerSrc);
        $this->assertStringContainsString('2026_12_21_110001_add_transname_to_order_tracks_table.php', $providerSrc);
        $this->assertStringContainsString('2026_12_21_120001_add_ewaybill_to_order_tracks_and_fulfilments.php', $providerSrc);

        foreach ([
            app_path('Http/Controllers/OrderController.php'),
            app_path('Http/Controllers/SellerDispatchWebController.php'),
            app_path('Http/Controllers/SellerInvoiceHubController.php'),
        ] as $ctrlPath) {
            $src = file_get_contents($ctrlPath);
            $this->assertStringContainsString('upsertOrderTrack(', $src);
            $this->assertStringNotContainsString("DB::table('order_tracks')->insert(", $src);
        }

        \Illuminate\Support\Facades\Storage::fake('public');
        $fakePdf = \Illuminate\Http\UploadedFile::fake()->create('billty-doc.pdf', 10, 'application/octet-stream');
        $storedPath = Helper::storeUploadedDocument($fakePdf, 'tracking');
        $this->assertStringEndsWith('.pdf', $storedPath);
        $this->assertStringStartsWith('tracking/', $storedPath);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($storedPath);
    }

    public function test_three_status_dropdown_separate_invoice_eway_bill_permanent_order_details_and_21d_delivery(): void
    {
        $detailHtml = file_get_contents(resource_path('views/order/detail.blade.php'));
        $this->assertStringContainsString("['Order Received','Order Processing','Out For Delivery']", $detailHtml);
        $this->assertStringNotContainsString("'In Transit','Out for Delivery','Delivered','Pending','Returned','Rejected','Completed'", $detailHtml);
        $this->assertStringContainsString('Order Details Receipt', $detailHtml);
        $this->assertStringContainsString('Invoice Format', $detailHtml);
        $this->assertStringContainsString('save_invoice_details', $detailHtml);
        $this->assertStringContainsString('ewaybillno', $detailHtml);
        $this->assertStringContainsString('ewaybill_file', $detailHtml);

        $invoiceHtml = file_get_contents(resource_path('views/order/orderinvoice.blade.php'));
        $this->assertStringNotContainsString('calculatekro', $invoiceHtml);
        $this->assertStringNotContainsString('generated invoice generated', $invoiceHtml);
        $this->assertStringContainsString('E-Way Bill Number', $invoiceHtml);
        $this->assertStringContainsString('$docHeading', $invoiceHtml);
        $this->assertStringContainsString('is_permanent_details', $invoiceHtml);

        $ctrlSrc = file_get_contents(app_path('Http/Controllers/OrderController.php'));
        $this->assertStringContainsString("allowedSellerStatuses = ['Order Received', 'Order Processing', 'Out For Delivery']", $ctrlSrc);
        $this->assertStringContainsString('save_invoice_details', $ctrlSrc);
        $this->assertStringContainsString("public function acknowledgeDelivery", $ctrlSrc);

        $payoutSrc = file_get_contents(app_path('Services/SellerPayoutService.php'));
        $this->assertStringContainsString('markOrderDeliveredAfterWindow', $payoutSrc);
        $this->assertStringContainsString('Successfully Delivered', $payoutSrc);

        $fulfilmentSrc = file_get_contents(app_path('Services/SellerFulfilmentService.php'));
        $this->assertStringContainsString('Successfully Delivered', $fulfilmentSrc);

        foreach ([
            'resources/views/order/detail.blade.php',
            'resources/views/order/orderinvoice.blade.php',
            'resources/views/seller/invoices/index.blade.php',
        ] as $viewFile) {
            $compiled = Blade::compileString(file_get_contents(base_path($viewFile)));
            $this->assertNotEmpty($compiled);
        }
    }
}
