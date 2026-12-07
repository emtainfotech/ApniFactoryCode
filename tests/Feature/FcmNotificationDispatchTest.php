<?php

namespace Tests\Feature;

use App\Filament\Resources\CustomNotificationResource\Pages\ListCustomNotifications;
use App\Helper\Helper;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SellerFulfilment;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\SellerFulfilmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class FcmNotificationDispatchTest extends TestCase
{
    use RefreshDatabase;

    protected Customer $customer;
    protected User $seller;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.fcm.test_access_token', 'test-oauth-access-token');

        $this->seller = User::create([
            'name' => 'Test Seller',
            'email' => 'seller@notif.test',
            'password' => bcrypt('secret123'),
            'role' => 'seller',
        ]);

        $this->customer = Customer::create([
            'name' => 'Buyer One',
            'email' => 'buyer@notif.test',
            'mobile' => '9876543210',
            'password' => bcrypt('secret123'),
            'status' => 'active',
            'type' => 'user',
        ]);
    }

    public function test_customer_fcm_token_syncs_across_token_columns_and_login(): void
    {
        foreach (['deviceid', 'firebaseid', 'fcm_token'] as $col) {
            $this->assertTrue(Schema::hasColumn('customers', $col), "Missing customers.{$col}");
        }

        $res = $this->postJson('/api/customer/update-fcm-token', [
            'customer_id' => $this->customer->id,
            'token' => 'fcm_device_token_real_sample_1234567890',
        ]);
        $res->assertStatus(200)->assertJsonPath('status', true);

        $fresh = $this->customer->fresh();
        $this->assertSame('fcm_device_token_real_sample_1234567890', $fresh->deviceid);
        $this->assertSame('fcm_device_token_real_sample_1234567890', $fresh->firebaseid);
        $this->assertSame('fcm_device_token_real_sample_1234567890', $fresh->fcm_token);

        // Login with empty deviceid must not wipe existing registered FCM token
        $loginRes = $this->postJson('/api/login', [
            'email' => 'buyer@notif.test',
            'password' => 'secret123',
            'deviceid' => '',
        ]);
        $loginRes->assertStatus(200)->assertJsonPath('status', true);
        $this->assertSame(
            'fcm_device_token_real_sample_1234567890',
            app(NotificationService::class)->resolveCustomerToken($this->customer->fresh())
        );
    }

    public function test_broadcast_custom_push_dispatches_fcm_v1_payload_and_respects_skip_db_insert(): void
    {
        $this->customer->update([
            'firebaseid' => 'token_only_in_firebaseid_1234567890',
        ]);

        Http::fake([
            'https://fcm.googleapis.com/v1/projects/*/messages:send' => Http::response(['name' => 'projects/apni-factory/messages/1'], 200),
        ]);

        $service = app(NotificationService::class);
        $result = $service->broadcastCustomPush(
            'Festive Mega Offer',
            'Save 25% on Primers',
            'notifications/banner.png',
            'coupon',
            '9',
            'all_customers',
            null,
            true
        );

        $this->assertTrue($result['success']);
        $this->assertSame(1, $result['tokens_found']);
        $this->assertSame(1, $result['sent_count']);
        $this->assertSame(0, DB::table('notifications')->count());

        Http::assertSent(function ($request) {
            $body = $request->data();
            $message = $body['message'] ?? [];
            $data = $message['data'] ?? [];
            foreach ($data as $val) {
                if (!is_string($val)) {
                    return false;
                }
            }
            return ($message['token'] ?? '') === 'token_only_in_firebaseid_1234567890'
                && ($message['notification']['title'] ?? '') === 'Festive Mega Offer'
                && ($message['android']['priority'] ?? '') === 'HIGH'
                && ($message['android']['notification']['channel_id'] ?? '') === 'high_importance_channel'
                && ($data['screen'] ?? '') === 'coupon'
                && ($data['screenid'] ?? '') === '9';
        });
    }

    public function test_all_customer_lifecycle_notifications_trigger_fcm_push_and_appear_in_feed(): void
    {
        app(NotificationService::class)->updateDeviceToken(
            'customer',
            $this->customer->id,
            'customer_active_fcm_token_abcdef_123456'
        );

        Http::fake([
            'https://fcm.googleapis.com/v1/projects/*/messages:send' => Http::response(['name' => 'projects/apni-factory/messages/2'], 200),
        ]);

        // 1. Return / Order DB helper notification must also fire FCM push
        Helper::addnotificationindb(
            $this->customer->id,
            'customer',
            'Return Update (AF-RMA-2026-000010): Approved',
            'Your return request has been approved.'
        );

        // 2. Claim confirmation and seller response types
        DB::table('notifications')->insert([
            'customer_id' => $this->customer->id,
            'user_id' => null,
            'title' => 'Claim Confirmation: #CLM-101',
            'msg' => 'Claim recorded cleanly.',
            'type' => 'claim_confirmation',
            'msgread' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 3. Seller dispatch notification via SellerFulfilmentService
        $order = Order::create([
            'orderno'     => 'AF-TEST-NOTIF-1',
            'customer_id' => $this->customer->id,
            'user_id'     => $this->seller->id,
            'netamount'   => 1500,
            'grandtotal'  => 1500,
        ]);
        $fulfilment = SellerFulfilment::create([
            'order_id' => $order->id,
            'seller_user_id' => $this->seller->id,
            'customer_id' => $this->customer->id,
            'transporter_name' => 'VRL Logistics',
            'lr_number' => 'LR-9988',
            'status' => 'dispatched',
        ]);

        // Use reflection to invoke notifyBuyerOfDispatch directly
        $svc = app(SellerFulfilmentService::class);
        $method = new \ReflectionMethod(SellerFulfilmentService::class, 'notifyBuyerOfDispatch');
        $method->setAccessible(true);
        $method->invoke($svc, $fulfilment);

        // Seller notification must NOT appear in buyer feed
        DB::table('notifications')->insert([
            'customer_id' => null,
            'user_id' => $this->seller->id,
            'title' => 'Seller Internal Only',
            'msg' => 'Should stay hidden from buyer feed.',
            'type' => 'seller',
            'msgread' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2 FCM pushes fired: Helper::addnotificationindb + notifyBuyerOfDispatch
        Http::assertSentCount(2);

        $health = $this->getJson('/api/push/health');
        $health->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.oauth_ready', true)
            ->assertJsonPath('data.registered_tokens_count', 1);

        $feed = $this->getJson('/api/notification?customer_id=' . $this->customer->id);
        $feed->assertStatus(200)
            ->assertJsonPath('status', true);

        $titles = collect($feed->json('data'))->pluck('title')->toArray();
        $this->assertContains('Return Update (AF-RMA-2026-000010): Approved', $titles);
        $this->assertContains('Claim Confirmation: #CLM-101', $titles);
        $this->assertContains('Order Dispatched: #AF-TEST-NOTIF-1', $titles);
        $this->assertNotContains('Seller Internal Only', $titles);
    }

    public function test_admin_push_test_notification_action_dispatches_live_broadcast(): void
    {
        $admin = User::create([
            'name' => 'Admin Notif Tester',
            'email' => 'admin.notif@test.local',
            'password' => bcrypt('secret123'),
            'role' => 'admin',
        ]);

        app(NotificationService::class)->updateDeviceToken(
            'customer',
            $this->customer->id,
            'customer_active_fcm_token_admin_test_123'
        );

        Http::fake([
            'https://fcm.googleapis.com/v1/projects/*/messages:send' => Http::response(['name' => 'projects/apni-factory/messages/3'], 200),
        ]);

        $this->actingAs($admin, 'web');

        Livewire::test(ListCustomNotifications::class)
            ->callPageAction('send_test_push');

        Http::assertSentCount(1);

        $feed = $this->getJson('/api/notification?customer_id=' . $this->customer->id);
        $feed->assertStatus(200);
        $titles = collect($feed->json('data'))->pluck('title')->implode(' | ');
        $this->assertStringContainsString('Apni Factory Test Alert', $titles);
    }
}
