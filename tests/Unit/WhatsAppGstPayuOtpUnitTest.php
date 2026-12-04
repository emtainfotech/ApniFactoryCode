<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Services\GstVerificationService;
use App\Services\PayuConfigService;
use App\Services\WhatsappService;
use App\Traits\WhatsappTraits;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class WhatsAppGstPayuOtpUnitTest extends TestCase
{
    public function test_payu_resolves_to_live_production_environment(): void
    {
        Config::set('services.payu.mode', 'production');
        Config::set('services.payu.prod_key', 'liveMerchantKey99');
        Config::set('services.payu.prod_salt', 'liveMerchantSalt99');

        $service = app(PayuConfigService::class);
        $cfg = $service->resolve();

        $this->assertEquals('production', $cfg['mode']);
        $this->assertFalse($cfg['is_uat']);
        $this->assertEquals('0', $cfg['environment']);
        $this->assertTrue($cfg['credentials_ready']);
        $this->assertEquals('https://secure.payu.in/_payment', $cfg['checkout_url']);
        $this->assertEquals('https://info.payu.in/merchant/postservice.php?form=2', $cfg['verify_url']);

        // Forward + Reverse hash verification
        $params = [
            'key'         => 'liveMerchantKey99',
            'txnid'       => 'AF20261204-1234',
            'amount'      => '1500.00',
            'productinfo' => 'Order_AF20261204-1234',
            'firstname'   => 'Test Buyer',
            'email'       => 'buyer@example.com',
            'status'      => 'success',
        ];
        $forwardHash = $service->generatePaymentHash($params, 'liveMerchantSalt99');
        $this->assertSame(128, strlen($forwardHash));

        $reverseStr = "liveMerchantSalt99|success|||||||||||buyer@example.com|Test Buyer|Order_AF20261204-1234|1500.00|AF20261204-1234|liveMerchantKey99";
        $params['hash'] = hash('sha512', $reverseStr);
        $this->assertTrue($service->verifyReverseHash($params, 'liveMerchantSalt99'));

        // Additional charges reverse hash verification
        $params['additionalCharges'] = '15.00';
        $params['hash'] = hash('sha512', "15.00|{$reverseStr}");
        $this->assertTrue($service->verifyReverseHash($params, 'liveMerchantSalt99'));
    }

    public function test_whatsapp_service_and_phone_formatting(): void
    {
        $this->assertEquals('919876543210', WhatsappTraits::formatWhatsappPhone('9876543210'));
        $this->assertEquals('919876543210', WhatsappTraits::formatWhatsappPhone('09876543210'));
        $this->assertEquals('919876543210', WhatsappTraits::formatWhatsappPhone('+91 98765-43210'));

        Config::set('services.whatsapp.phone_number_id', '960010463853608');
        Config::set('services.whatsapp.access_token', 'test_meta_token_123');
        Config::set('services.whatsapp.enabled', true);

        $svc = app(WhatsappService::class);
        $cfg = $svc->getConfig();
        $this->assertTrue($cfg['enabled']);
        $this->assertEquals('960010463853608', $cfg['phone_number_id']);
        $this->assertEquals('test_meta_token_123', $cfg['access_token']);
    }

    public function test_gst_verification_service_validates_format_and_pan(): void
    {
        $gstService = app(GstVerificationService::class);

        $this->assertTrue($gstService->isValidGstFormat('08AAACA3622K1ZV'));
        $this->assertFalse($gstService->isValidGstFormat('INVALID123'));

        $badResp = $gstService->verify('INVALID');
        $this->assertFalse($badResp['status']);

        $panResp = $gstService->verify('AAACA3622K');
        $this->assertTrue($panResp['status']);
        $this->assertEquals('PAN', $panResp['data']['taxpayer_type']);
    }

    public function test_whatsapp_dynamic_template_catalog_and_send_validation(): void
    {
        $catalog = WhatsappTraits::getDefaultTemplateCatalog();
        $this->assertArrayHasKey('otp_whatsapp', $catalog);
        $this->assertArrayHasKey('order_placed', $catalog);
        $this->assertArrayHasKey('order_status', $catalog);
        $this->assertArrayHasKey('order_received', $catalog);

        $resolved = WhatsappTraits::resolveDynamicTemplate('order_status', 'order_status', 'en');
        $this->assertEquals('order_status', $resolved['actionon']);
        $this->assertNotEmpty($resolved['template']);

        // Missing credentials / disabled returns structured failure cleanly without throwing
        Config::set('services.whatsapp.access_token', '');
        $res = WhatsappTraits::sendTemplateByAction('9876543210', 'order_status', ['ORD-1', 'Placed', 'Today', 'Note']);
        $this->assertFalse($res['sent']);
        $this->assertArrayHasKey('error', $res);
    }

    public function test_order_paid_and_unpaid_scopes_generate_valid_sql(): void
    {
        $paidSql = Order::paidOrders()->toSql();
        $unpaidSql = Order::unpaidAttempts()->toSql();

        $this->assertStringContainsString('payment_status', $paidSql);
        $this->assertStringContainsString('transections', $paidSql);
        $this->assertStringContainsString('NOT IN', strtoupper($unpaidSql));
        $this->assertStringContainsString('transections', $unpaidSql);
    }
}
