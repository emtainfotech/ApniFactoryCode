<?php

namespace Tests\Feature;

use App\Services\GstVerificationService;
use App\Services\PayuConfigService;
use App\Services\WhatsappService;
use App\Traits\WhatsappTraits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WhatsAppGstPayuOtpIntegrationTest extends TestCase
{
    use RefreshDatabase;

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

        // Public PayU config API endpoint
        $resp = $this->getJson('/api/payu/config');
        $resp->assertStatus(200)
            ->assertJson([
                'status'           => true,
                'mode'             => 'production',
                'payu_environment' => '0',
                'is_uat'           => false,
                'checkout_url'     => 'https://secure.payu.in/_payment',
            ]);
    }

    public function test_email_and_whatsapp_otp_generation_and_verification(): void
    {
        Mail::fake();
        Config::set('mail.default', 'array');

        // Send Email (Gmail SMTP) OTP
        $sendEmailResp = $this->postJson('/api/sendotp', [
            'emailmobile' => 'testbuyer@gmail.com',
            'sendon'      => 'email',
        ]);
        $sendEmailResp->assertStatus(200)
            ->assertJson([
                'status'    => true,
                'code'      => 100,
                'mail_sent' => true,
            ]);

        $otpRow = DB::table('tbl_otp')->where('otpon', 'testbuyer@gmail.com')->first();
        $this->assertNotNull($otpRow);
        $this->assertMatchesRegularExpression('/^\d{4}$/', (string)$otpRow->otp);

        // Verify valid OTP
        $verifyOk = $this->postJson('/api/verifyotp', [
            'emailmobile' => 'testbuyer@gmail.com',
            'otp'         => $otpRow->otp,
        ]);
        $verifyOk->assertStatus(200)
            ->assertJson([
                'status' => true,
                'code'   => 100,
            ]);

        // Reject wrong OTP
        $verifyBad = $this->postJson('/api/verifyotp', [
            'emailmobile' => 'testbuyer@gmail.com',
            'otp'         => '0000',
        ]);
        $verifyBad->assertStatus(200)
            ->assertJson([
                'status' => false,
                'code'   => 500,
            ]);
    }

    public function test_whatsapp_service_and_phone_formatting(): void
    {
        $this->assertEquals('919876543210', WhatsappTraits::formatWhatsappPhone('9876543210'));
        $this->assertEquals('919876543210', WhatsappTraits::formatWhatsappPhone('09876543210'));
        $this->assertEquals('919876543210', WhatsappTraits::formatWhatsappPhone('+91 98765-43210'));

        $svc = app(WhatsappService::class);
        $this->assertIsArray($svc->getConfig());

        $diagResp = $this->getJson('/api/checkwhatsapp');
        $diagResp->assertStatus(200)->assertJson(['status' => true]);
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
}
