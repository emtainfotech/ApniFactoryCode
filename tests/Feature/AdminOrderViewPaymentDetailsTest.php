<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class AdminOrderViewPaymentDetailsTest extends TestCase
{
    public function test_view_order_blade_compiles_and_renders_full_structured_order_view(): void
    {
        $raw = file_get_contents(resource_path('views/filament/pages/view-order.blade.php'));
        $this->assertNotFalse($raw);

        $inner = preg_replace('/^<x-filament::page>|<\/x-filament::page>\s*$/', '', trim((string) $raw));
        $compiled = Blade::compileString($inner);
        $this->assertStringContainsString('Order Payment Details', $compiled);

        $record = new class {
            public $id = 56;
            public $orderno = 'AF2026121771053';
            public $created_at;
            public $address = '{"id":63,"address_id":null,"customer_id":30,"name":"Rasna","landmark1":"102","landmark2":"near golden gate hotel","city":"INDORE","state":"MADHYA PRADESH","pincode":"452010","country":"India","phoneno":"148523697","location":"NA","identityname":"Samiksha ka Office","type":"transport","created_at":null,"updated_at":null}';
            public $netamount = 20.00;
            public $taxamount = 3.60;
            public $grandtotal = 23.60;
            public $sellercouponamount = 0;
            public $admincouponamount = 0;
            public $customer;
            public function __construct()
            {
                $this->created_at = now();
                $this->customer = (object) ['name' => 'Samiksha', 'phone' => null, 'mobile' => '9876543210', 'email' => 'samikshachourey065@gmail.com'];
            }
            public function canEdit(): bool { return false; }
        };

        $orderdetail = collect([
            (object) [
                'productname' => 'Floor Cleaner',
                'hsn' => '34029099',
                'brdcmpcat' => 'SKY PRODUCTS/Floor Cleaner/Mr Shine',
                'quantity' => 1,
                'attribute' => json_encode([
                    (object) [
                        'color' => 'Citrus',
                        'qty' => 1,
                        'boxpacking' => '1 Ltr',
                        'prprice' => 1.00,
                        'coupon' => 0.00,
                        'amntaftrcoupn' => 20.00,
                        'unitprice' => 20.00,
                        'tax' => 18.00,
                        'totalprice' => 20.00,
                    ],
                ]),
            ],
        ]);

        $transections = (object) [
            'id' => 10,
            'order_id' => 56,
            'payment_ref' => null,
            'gateway_name' => 'payu',
            'gateway_order_id' => 'AF2026121771053',
            'gateway_payment_id' => '32372957287',
            'amount' => '23.60',
            'currency' => 'INR',
            'initiated_at' => '2026-12-17 05:23:00',
            'callback_received_at' => '2026-12-17 05:23:52',
            'verified_at' => '2026-12-17 05:23:52',
            'gateway_captured_at' => null,
            'verification_status' => 'verified',
            'reconciliation_status' => 'matched',
            'failure_code' => null,
            'failure_reason' => null,
            'order_no' => 'AF2026121771053',
            'status' => 'success',
            'txnid' => '32372957287',
            'txndetail' => json_encode([
                'field9' => 'Success|Completed Using Callback',
                'payment_source' => 'payuPureS2S',
                'PG_TYPE' => 'UPI-PG',
                'bank_ref_num' => '030420590309',
                'bankcode' => 'INTENT',
                'mode' => 'UPI',
                'error' => 'E000',
                'error_Message' => 'No Error',
                'net_amount_debit' => 23.6,
                'hash_verified' => true,
            ]),
            'txnresponse' => json_encode([
                'status' => 'success',
                'txnid' => 'AF2026121771053',
                'payuResponse' => json_encode([
                    'result' => [
                        'mihpayid' => 32372957287,
                        'mode' => 'UPI',
                        'bank_ref_num' => '030420590309',
                        'merchantVpa' => 'HBOSEE@payu',
                        'pgMerchantId' => 'INDB000010846510',
                    ],
                ]),
            ]),
        ];

        $html = Blade::render($inner, [
            'record' => $record,
            'orderdetail' => $orderdetail,
            'seller' => (object) ['name' => 'SKY PRODUCTS', 'gst' => '22GAUPM1417D1ZU', 'mobile' => '9806476715'],
            'track' => null,
            'status' => collect([
                (object) ['status' => 'pending', 'msg' => 'Wait For Confirmation', 'created_at' => '2026-12-17 05:23:52', 'updated_at' => '2026-12-17 05:23:52'],
            ]),
            'transections' => $transections,
            'rejection' => null,
            'totalSellerOrders' => 1,
            'rejectedSellerOrders' => 0,
            'rejectionRate' => 0,
        ]);

        // Top section assertions
        $this->assertStringContainsString('9876543210', $html);
        $this->assertStringContainsString('Samiksha ka Office', $html);
        $this->assertStringContainsString('102, near golden gate hotel, INDORE, MADHYA PRADESH', $html);
        $this->assertStringNotContainsString('Address Id', $html);
        $this->assertStringNotContainsString('Created At: null', $html);
        $this->assertStringContainsString('HSN 34029099', $html);
        $this->assertStringContainsString('Citrus', $html);

        // Payment section assertions
        $this->assertStringContainsString('Order Payment Details', $html);
        $this->assertStringContainsString('030420590309', $html);
        $this->assertStringContainsString('32372957287', $html);
        $this->assertStringContainsString('UPI', $html);
        $this->assertStringContainsString('Verification: Verified', $html);
        $this->assertStringContainsString('Reconciliation: Matched', $html);
        $this->assertStringContainsString('Yes (Verified)', $html);
        $this->assertStringContainsString('HBOSEE@payu', $html);
        $this->assertStringContainsString('View Formatted Gateway Payload', $html);
    }
}
