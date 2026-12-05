<?php

namespace Tests\Feature;

use App\Models\BankDetails;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ReturnFinancialLedger;
use App\Models\ReturnRefund;
use App\Models\ReturnRequest;
use App\Models\SellerFulfilment;
use App\Models\SellerSettlement;
use App\Models\Transection;
use App\Models\User;
use App\Services\FinancialLedgerService;
use App\Services\ReturnManagementService;
use App\Services\SellerPayoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SellerPayoutAndReturnManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $seller;
    protected Company $company;
    protected Customer $customer;
    protected Order $order;
    protected int $detailId1;
    protected int $detailId2;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->admin = User::create([
            'name'     => 'Admin Ops',
            'email'    => 'admin@apnifactory.com',
            'password' => bcrypt('secret123'),
            'role'     => 'admin',
        ]);

        $this->seller = User::create([
            'name'     => 'Asian Paints Demo Seller',
            'email'    => 'seller.payout@apnifactory.com',
            'password' => bcrypt('secret123'),
            'role'     => 'seller',
        ]);

        $this->company = Company::create([
            'name'      => 'Asian Paints Factory',
            'user_id'   => $this->seller->id,
            'email'     => 'factory@apnifactory.com',
            'mobile'    => '9876500001',
            'city'      => 'Mumbai',
            'state'     => 'Maharashtra',
            'comission' => 10,
        ]);

        BankDetails::create([
            'user_id'       => $this->seller->id,
            'company_id'    => $this->company->id,
            'accountholder' => 'Asian Paints Factory Pvt Ltd',
            'accountno'     => '123456789012',
            'bankname'      => 'HDFC Bank',
            'branch'        => 'Worli',
            'ifsc'          => 'HDFC0000123',
            'isprimary'     => 1,
            'status'        => 'verified',
        ]);

        $this->customer = Customer::create([
            'name'   => 'Test Buyer Store',
            'email'  => 'buyer.rms@apnifactory.com',
            'mobile' => '9522257477',
            'status' => 1,
        ]);

        $this->order = Order::create([
            'orderno'        => 'ORD-RMS-2026-0001',
            'customer_id'    => $this->customer->id,
            'user_id'        => $this->seller->id,
            'netamount'      => 10000.00,
            'taxamount'      => 1800.00,
            'grandtotal'     => 11800.00,
            'payment_status' => 'paid',
            'paid_at'        => now()->subDays(5),
        ]);

        $this->detailId1 = DB::table('orderdetail')->insertGetId([
            'order_id'     => $this->order->id,
            'orderno'      => $this->order->orderno,
            'customer_id'  => $this->customer->id,
            'product_id'   => 101,
            'productname'  => 'Exterior Wall Primer',
            'hsn'          => '320910',
            'brdcmpcat'    => 'Asian Paints/Primer/Trucare',
            'attribute'    => json_encode([
                [
                    'product_attributes_id' => 501,
                    'boxpacking'            => '1 Ltr',
                    'color'                 => 'Brilliant White',
                    'qty'                   => 10,
                    'unitprice'             => 500.00,
                    'totalprice'            => 5900.00,
                    'tax'                   => 18,
                    'taxamount'             => 900.00,
                ],
                [
                    'product_attributes_id' => 502,
                    'boxpacking'            => '20 Ltr Drum',
                    'color'                 => 'Brilliant White',
                    'qty'                   => 2,
                    'unitprice'             => 2500.00,
                    'totalprice'            => 5900.00,
                    'tax'                   => 18,
                    'taxamount'             => 900.00,
                ],
            ]),
            'coupondetail' => '',
            'productimage' => 'primer.jpg',
        ]);
        $this->detailId2 = $this->detailId1;

        $txn = Transection::create([
            'order_id'            => $this->order->id,
            'order_no'            => $this->order->orderno,
            'customer_id'         => $this->customer->id,
            'user_id'             => $this->seller->id,
            'payment_ref'         => 'PAY-RMS-001',
            'gateway_name'        => 'payu',
            'txnid'               => 'TXN-PAYU-998811',
            'gateway_payment_id'  => 'MIHPAY-776655',
            'amount'              => 11800.00,
            'status'              => 'success',
            'verification_status' => 'verified',
        ]);

        app(FinancialLedgerService::class)->recordOrderPayment($this->order, $txn);
    }

    public function test_21_day_payout_window_anchors_on_dispatch_and_matures_after_21_days(): void
    {
        $payoutService = app(SellerPayoutService::class);

        $settlement = SellerSettlement::where('order_id', $this->order->id)->firstOrFail();
        $this->assertNull($settlement->dispatched_at);
        $this->assertEquals('Awaiting Dispatch (21-day timer starts on dispatch)', $settlement->payout_window_metrics['status_label']);

        // Dispatch on day 0
        $dispatchTime = now()->subDays(10);
        $anchored = $payoutService->anchorDispatchWindow($this->order, $dispatchTime);
        $this->assertNotNull($anchored->dispatched_at);
        $this->assertEquals($dispatchTime->copy()->addDays(21)->format('Y-m-d'), $anchored->payout_due_at->format('Y-m-d'));
        $this->assertEquals(10, $anchored->payout_window_metrics['days_elapsed']);
        $this->assertEquals(11, $anchored->payout_window_metrics['days_remaining']);
        $this->assertEquals(SellerSettlement::STATUS_ON_HOLD, $anchored->settlement_status);

        // Move dispatch back to 22 days ago and run sync -> automatically promotes to eligible
        $anchored->update([
            'dispatched_at' => now()->subDays(22),
            'payout_due_at' => now()->subDay(),
        ]);

        $promoted = $payoutService->syncOverdueSettlements($this->seller->id);
        $this->assertSame(1, $promoted);
        $this->assertEquals(SellerSettlement::STATUS_ELIGIBLE, $anchored->fresh()->settlement_status);

        // Admin disburses payout
        $paid = $payoutService->disbursePayout($anchored->fresh(), 'UTR-HDFC-20261205', 'NEFT', $this->admin->id);
        $this->assertEquals(SellerSettlement::STATUS_COMPLETED, $paid->settlement_status);
        $this->assertEquals('UTR-HDFC-20261205', $paid->payout_reference);
    }

    public function test_partial_size_returns_multiple_requests_and_ledger_settlement_integration(): void
    {
        $rms = app(ReturnManagementService::class);
        $payoutService = app(SellerPayoutService::class);
        $payoutService->anchorDispatchWindow($this->order, now()->subDays(5));

        // 1. Check item/pack-size eligibility (2 pack sizes: 1 Ltr x10, 20 Ltr Drum x2)
        $eligibility = $rms->getEligibleOrderItems($this->order, $this->customer->id);
        $this->assertTrue($eligibility['eligible']);
        $this->assertCount(2, $eligibility['items']);
        $this->assertSame(10, $eligibility['items'][0]['remaining_qty']);

        // 2. Non-eligible reason (change_of_mind) blocked for buyer
        try {
            $rms->createReturnRequest($this->order, $this->customer->id, [
                'reason_code' => 'change_of_mind',
                'return_type' => 'refund',
                'items'       => [['order_detail_id' => $this->detailId1, 'product_attributes_id' => 501, 'return_qty' => 1]],
            ]);
            $this->fail('Expected ValidationException for change_of_mind');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('not eligible', json_encode($e->errors()));
        }

        // 3. Buyer submits partial return: 2 of 10 of 1 Ltr pack (leaking/damaged box)
        $evidenceFile = UploadedFile::fake()->create('damaged_box.jpg', 120, 'image/jpeg');
        $rma1 = $rms->createReturnRequest($this->order, $this->customer->id, [
            'reason_code'     => 'leakage_damaged_packaging',
            'return_type'     => 'refund',
            'remarks'         => '2 cans of 1 Ltr arrived leaking inside carton.',
            'idempotency_key' => 'idem-rma-1',
            'items'           => [
                [
                    'order_detail_id'       => $this->detailId1,
                    'product_attributes_id' => 501,
                    'pack_size'             => '1 Ltr',
                    'color'                 => 'Brilliant White',
                    'return_qty'            => 2,
                ],
            ],
        ], [$evidenceFile]);

        $this->assertStringStartsWith('AF-RMA-', $rma1->rma_number);
        $this->assertEquals(ReturnRequest::STATUS_REQUESTED, $rma1->status);
        $this->assertEquals(2, $rma1->total_return_qty);
        $this->assertEquals(1180.00, (float) $rma1->total_return_amount);

        // Idempotent retry returns exact same RMA
        $retry = $rms->createReturnRequest($this->order, $this->customer->id, [
            'reason_code'     => 'leakage_damaged_packaging',
            'return_type'     => 'refund',
            'idempotency_key' => 'idem-rma-1',
            'items'           => [['order_detail_id' => $this->detailId1, 'product_attributes_id' => 501, 'return_qty' => 2]],
        ]);
        $this->assertSame($rma1->id, $retry->id);

        // Settlement reflects hold ONLY for 1180.00, leaving rest intact
        $settlement = SellerSettlement::where('order_id', $this->order->id)->firstOrFail();
        $this->assertTrue((bool) $settlement->has_active_return);
        $this->assertEquals(1180.00, (float) $settlement->disputed_hold_amount);

        // 4. Second return on same order: remaining is 8 on 1 Ltr; requesting 9 fails, 1 succeeds
        try {
            $rms->createReturnRequest($this->order, $this->customer->id, [
                'reason_code' => 'wrong_product',
                'return_type' => 'replacement',
                'items'       => [['order_detail_id' => $this->detailId1, 'product_attributes_id' => 501, 'return_qty' => 9]],
            ]);
            $this->fail('Expected ValidationException when return_qty > remaining_qty');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('exceeds remaining eligible quantity (8 of 10)', json_encode($e->errors()));
        }

        $rma2 = $rms->createReturnRequest($this->order, $this->customer->id, [
            'reason_code' => 'wrong_product',
            'return_type' => 'replacement',
            'items'       => [['order_detail_id' => $this->detailId1, 'product_attributes_id' => 502, 'pack_size' => '20 Ltr Drum', 'return_qty' => 1]],
        ]);
        $this->assertEquals('replacement', $rma2->return_type);

        // 5. Seller dispute requires mandatory evidence & reason
        try {
            $rms->sellerRespond($rma1, $this->seller->id, $this->seller->name, 'dispute', ['reason' => 'Packed well']);
            $this->fail('Seller dispute without evidence must fail');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('evidence', strtolower(json_encode($e->errors())));
        }

        $sellerProof = UploadedFile::fake()->create('dispatch_qc.jpg', 100, 'image/jpeg');
        $disputed = $rms->sellerRespond($rma1, $this->seller->id, $this->seller->name, 'dispute', [
            'reason'   => 'Dispatched with seal intact',
            'comments' => 'Pre-dispatch photo attached',
        ], $sellerProof);
        $this->assertEquals(ReturnRequest::STATUS_SELLER_DISPUTED, $disputed->status);

        // 6. Admin overrides dispute -> approves -> pickup -> inspection -> single-shot refund
        $approved = $rms->adminReviewAction($disputed, $this->admin->id, $this->admin->name, 'override_dispute', [
            'remarks' => 'Verified leakage from transporter unloading photos.',
        ]);
        $this->assertEquals(ReturnRequest::STATUS_APPROVED, $approved->status);

        $shipment = $rms->scheduleReversePickup($approved, $this->admin->id, $this->admin->name, [
            'courier_name'  => 'VRL Logistics',
            'awb_lr_number' => 'LR-REV-7712',
            'freight_payer' => 'seller',
        ]);
        $this->assertEquals(ReturnRequest::STATUS_IN_TRANSIT, $approved->fresh()->status);

        $rms->updateShipmentStage($approved->fresh(), $shipment->id, 'received', $this->admin->id, 'Warehouse');
        $this->assertEquals(ReturnRequest::STATUS_INSPECTION_PENDING, $approved->fresh()->status);

        $rms->recordInspection($approved->fresh(), $this->admin->id, 'Inspector', [
            'received_qty'    => 2,
            'passed_qty'      => 2,
            'condition_grade' => 'leaked',
            'result'          => 'passed',
            'remarks'         => '2 cans sealed lid cracked',
        ]);
        $this->assertEquals(ReturnRequest::STATUS_REFUND_PENDING, $approved->fresh()->status);

        $refund = $rms->processRefund($approved->fresh(), $this->admin->id, $this->admin->name, [
            'refund_amount' => 1180.00,
            'refund_mode'   => 'payu',
        ]);
        $this->assertEquals('processed', $refund->status);
        $this->assertEquals('TXN-PAYU-998811', $refund->original_txnid);
        $this->assertEquals(ReturnRequest::STATUS_REFUND_PROCESSED, $approved->fresh()->status);

        // Duplicate refund must be blocked
        try {
            $rms->processRefund($approved->fresh(), $this->admin->id, $this->admin->name, [
                'refund_amount' => 1180.00,
                'refund_mode'   => 'payu',
            ]);
            $this->fail('Duplicate refund should be blocked');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Duplicate refunds are blocked', json_encode($e->errors()));
        }

        // Separate return_financial_ledger entries created & original order total untouched
        $this->assertEquals(11800.00, (float) $this->order->fresh()->grandtotal);
        $this->assertTrue(ReturnFinancialLedger::where('return_request_id', $rma1->id)->where('entry_type', ReturnFinancialLedger::TYPE_BUYER_REFUND)->exists());
        $this->assertTrue(ReturnFinancialLedger::where('return_request_id', $rma1->id)->where('entry_type', ReturnFinancialLedger::TYPE_SELLER_DEBIT_ADJUSTMENT)->exists());

        // Replacement workflow test
        $rms->adminReviewAction($rma2, $this->admin->id, $this->admin->name, 'approve');
        $rms->updateReplacement($rma2->fresh(), $this->admin->id, $this->admin->name, [
            'status'           => 'delivered',
            'transporter_name' => 'Safexpress',
            'lr_awb_number'    => 'LR-RPL-555',
        ]);
        $this->assertEquals(ReturnRequest::STATUS_REPLACED, $rma2->fresh()->status);
    }

    public function test_http_endpoints_for_buyer_returns_and_admin_seller_portals(): void
    {
        app(SellerPayoutService::class)->anchorDispatchWindow($this->order, now()->subDays(4));

        // 1. Policies endpoint
        $polResp = $this->getJson('/api/returns/policies');
        $polResp->assertStatus(200)->assertJson(['status' => true]);

        // 2. Eligibility endpoint
        $eligResp = $this->postJson('/api/returns/eligibility', [
            'orderno'     => $this->order->orderno,
            'customer_id' => $this->customer->id,
        ]);
        $eligResp->assertStatus(200)
            ->assertJsonPath('data.eligible', true)
            ->assertJsonCount(2, 'data.items');

        // 3. Submit partial return via API
        $storeResp = $this->postJson('/api/returns', [
            'order_id'    => $this->order->id,
            'orderno'     => $this->order->orderno,
            'customer_id' => $this->customer->id,
            'reason_code' => 'wrong_shade',
            'return_type' => 'refund',
            'remarks'     => 'Shade mismatch on 1 Ltr pack',
            'items'       => [
                [
                    'order_detail_id'       => $this->detailId1,
                    'product_attributes_id' => 501,
                    'pack_size'             => '1 Ltr',
                    'color'                 => 'Brilliant White',
                    'return_qty'            => 3,
                ],
            ],
        ]);
        $storeResp->assertStatus(201)->assertJson(['status' => true]);
        $rmaNo = $storeResp->json('data.rma_number');

        // 4. Buyer list & detail APIs
        $this->getJson("/api/returns?customer_id={$this->customer->id}")
            ->assertStatus(200)
            ->assertJsonFragment(['rma_number' => $rmaNo]);

        $this->getJson("/api/returns/{$rmaNo}?customer_id={$this->customer->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.rma_number', $rmaNo);

        // 5. Seller & Admin Web Portals render 200 cleanly
        $this->actingAs($this->seller)->get('/seller/finance/settlements')
            ->assertStatus(200)
            ->assertSee('21-Day');

        $this->actingAs($this->seller)->get('/seller/returns')
            ->assertStatus(200)
            ->assertSee($rmaNo);

        $this->actingAs($this->admin)->get('/admin/finance/settlements')
            ->assertStatus(200)
            ->assertSee($this->order->orderno)
            ->assertSee('Admin Home (Filament)')
            ->assertSee('Finance Management Portal')
            ->assertDontSee('Manage Color');

        $this->actingAs($this->admin)->get('/admin/returns')
            ->assertStatus(200)
            ->assertSee($rmaNo);

        // 6. Filament Admin Resource pages & Finance Payments with null timestamp row
        \App\Models\Transection::create([
            'order_id'    => $this->order->id,
            'order_no'    => $this->order->orderno,
            'customer_id' => $this->customer->id,
            'user_id'     => $this->seller->id,
            'payment_ref' => 'PAY-NULL-DATE',
            'amount'      => 100.00,
            'status'      => 'success',
            'initiated_at'=> null,
            'created_at'  => null,
        ]);

        $this->actingAs($this->admin)->get('/admin')
            ->assertStatus(200)
            ->assertSee('Apni Factory Operations Overview')
            ->assertSee('/admin/seller-settlements')
            ->assertSee('/admin/return-requests')
            ->assertSee('/admin/orders');
        $this->actingAs($this->admin)->get('/admin/seller-settlements')
            ->assertStatus(200)
            ->assertSee($this->order->orderno);
        $this->actingAs($this->admin)->get('/admin/return-requests')
            ->assertStatus(200)
            ->assertSee($rmaNo);
        $rmaModel = ReturnRequest::where('rma_number', $rmaNo)->firstOrFail();
        $this->actingAs($this->admin)->get("/admin/return-requests/{$rmaModel->id}")
            ->assertStatus(200)
            ->assertSee($rmaNo);
        $this->actingAs($this->admin)->get('/admin/companies')
            ->assertStatus(200);
        $this->actingAs($this->admin)->get('/admin/finance/payments')
            ->assertStatus(200);
    }
}
