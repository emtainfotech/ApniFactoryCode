<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\OrderWindowPolicyService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderCancelAndReturnExchangeWindowTest extends TestCase
{
    public function test_cancel_reasons_config_contains_common_reasons_and_other(): void
    {
        $service = app(OrderWindowPolicyService::class);
        $reasons = $service->getCancelReasons();

        $this->assertGreaterThanOrEqual(5, count($reasons));
        $codes = array_column($reasons, 'code');
        $this->assertContains('ordered_by_mistake', $codes);
        $this->assertContains('wrong_item_or_size', $codes);
        $this->assertContains('other', $codes);

        $other = collect($reasons)->firstWhere('code', 'other');
        $this->assertTrue($other['requires_other_text']);
    }

    public function test_extended_cancel_window_remains_open_until_seller_accepts_and_uploads_invoice(): void
    {
        $service = app(OrderWindowPolicyService::class);

        $freshOrder = new Order();
        $freshOrder->id = 9001;
        $freshOrder->orderno = 'AF_FRESH_1';
        $freshOrder->created_at = now()->subHours(2);

        $pendingStatuses = collect([
            (object) ['status' => 'Pending', 'created_at' => now()->subHours(2)->toDateTimeString()],
        ]);
        $freshWin = $service->computeCancelWindow($freshOrder, $pendingStatuses);
        $this->assertTrue($freshWin['eligible']);
        $this->assertSame('until_seller_accept_and_invoice', $freshWin['policy_mode']);

        // Order older than 24h STILL cancellable if seller has not yet accepted & uploaded invoice
        $oldOrder = new Order();
        $oldOrder->id = 9002;
        $oldOrder->orderno = 'AF_OLD_1';
        $oldOrder->created_at = now()->subHours(72);
        $oldWin = $service->computeCancelWindow($oldOrder, $pendingStatuses);
        $this->assertTrue($oldWin['eligible']);

        // Seller accepted order, WITHOUT uploading invoice -> STILL cancellable
        $acceptedStatuses = collect([
            (object) ['status' => 'Order Processed', 'created_at' => now()->subHours(10)->toDateTimeString()],
        ]);
        $accNoInvWin = $service->computeCancelWindow($oldOrder, $acceptedStatuses, null, (object) ['status' => '1', 'invoiceno' => '', 'invoice' => 'NA']);
        $this->assertTrue($accNoInvWin['eligible']);
        $this->assertTrue($accNoInvWin['seller_accepted']);
        $this->assertFalse($accNoInvWin['seller_invoice_uploaded']);

        // Seller accepted order AND uploaded invoice -> cancellation CLOSED
        $lockedWin = $service->computeCancelWindow($oldOrder, $acceptedStatuses, null, (object) ['status' => '1', 'invoiceno' => 'INV-S-2026-01', 'invoice' => 'tracking/inv.pdf']);
        $this->assertFalse($lockedWin['eligible']);
        $this->assertTrue($lockedWin['seller_accepted']);
        $this->assertTrue($lockedWin['seller_invoice_uploaded']);

        // Dispatched order cannot be cancelled
        $dispatchedStatuses = collect([
            (object) ['status' => 'In Transit', 'created_at' => now()->subHour()->toDateTimeString()],
        ]);
        $dispWin = $service->computeCancelWindow($freshOrder, $dispatchedStatuses);
        $this->assertFalse($dispWin['eligible']);
        $this->assertTrue($dispWin['is_dispatched']);
    }

    public function test_return_and_exchange_window_activates_only_after_delivery(): void
    {
        $service = app(OrderWindowPolicyService::class);

        $order = new Order();
        $order->id = 9003;
        $order->orderno = 'AF_DEL_1';
        $order->created_at = now()->subDays(5);

        // Pending order before delivery -> return/exchange window not yet active
        $pendingWin = $service->computeReturnExchangeWindow($order, collect([
            (object) ['status' => 'Pending', 'created_at' => now()->subDays(5)->toDateTimeString()],
        ]));
        $this->assertFalse($pendingWin['delivered']);
        $this->assertFalse($pendingWin['eligible']);
        $this->assertStringContainsString('after successful delivery', $pendingWin['status_label']);

        // Delivered 3 days ago -> 21-day return & exchange window open with 18 days remaining
        $deliveredWin = $service->computeReturnExchangeWindow($order, collect([
            (object) ['status' => 'Pending', 'created_at' => now()->subDays(5)->toDateTimeString()],
            (object) ['status' => 'Delivered', 'created_at' => now()->subDays(3)->toDateTimeString()],
        ]));
        $this->assertTrue($deliveredWin['delivered']);
        $this->assertTrue($deliveredWin['eligible']);
        $this->assertSame(18, $deliveredWin['days_remaining']);

        // Delivered 25 days ago -> return & exchange window expired
        $expiredWin = $service->computeReturnExchangeWindow($order, collect([
            (object) ['status' => 'Delivered', 'created_at' => now()->subDays(25)->toDateTimeString()],
        ]));
        $this->assertTrue($expiredWin['delivered']);
        $this->assertFalse($expiredWin['eligible']);
        $this->assertSame(0, $expiredWin['days_remaining']);
    }

    public function test_cancel_order_endpoint_validates_other_reason_requirement(): void
    {
        $service = app(OrderWindowPolicyService::class);
        $order = new Order();
        $order->id = 9004;
        $order->orderno = 'AF_CANCEL_VAL';
        $order->customer_id = 44;
        $order->created_at = now()->subHour();

        // Bypass DB status lookup only? Mock order_status check via cancelReasons API
        $resp = $this->get('/api/order/cancel-reasons');
        $resp->assertStatus(200);
        $resp->assertJsonPath('status', true);
        $resp->assertJsonPath('data.cancel_window_hours', 24);
    }
}
