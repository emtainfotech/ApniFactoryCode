<?php

namespace Tests\Unit;

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\OrderController;
use App\Models\Customer;
use App\Services\GstVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BuyerMandatoryGstOrderTest extends TestCase
{
    public function test_customer_is_gst_verified_requires_valid_15_digit_gstin_and_flag(): void
    {
        $missing = new Customer(['gstorpan' => '', 'gst_verified' => true]);
        $this->assertFalse($missing->isGstVerified());

        $unverified = new Customer(['gstorpan' => '08AAACA3622K1ZV', 'gst_verified' => false]);
        $this->assertFalse($unverified->isGstVerified());

        $panOnly = new Customer(['gstorpan' => 'ABCDE1234F', 'gst_verified' => true]);
        $this->assertFalse($panOnly->isGstVerified());

        $verified = new Customer(['gstorpan' => '08aaaca3622k1zv', 'gst_verified' => true]);
        $this->assertTrue($verified->isGstVerified());

        $verifiedByTimestamp = new Customer([
            'gstorpan'        => '08AAACA3622K1ZV',
            'gst_verified'    => false,
            'gst_verified_at' => now(),
        ]);
        $this->assertTrue($verifiedByTimestamp->isGstVerified());
    }

    public function test_extract_customer_attributes_from_gst_result_populates_all_fields(): void
    {
        $service = new GstVerificationService();
        $existing = new Customer([
            'name'     => 'Apex Buyer',
            'location' => 'NA',
        ]);

        $gstResult = [
            'status'   => true,
            'provider' => 'crm',
            'data'     => [
                'gstin'                    => '08aaaca3622k1zv',
                'legal_name'               => 'APEX HARDWARE TRADERS PVT LTD',
                'trade_name'               => 'APEX PAINTS & HARDWARE',
                'business_name'            => 'APEX PAINTS & HARDWARE',
                'status'                   => 'Active',
                'taxpayer_type'            => 'Regular',
                'registration_date'        => '2018-07-01',
                'constitution_of_business' => 'Private Limited Company',
                'nature_of_business'       => 'Wholesale Business',
                'state_jurisdiction'       => 'Jaipur Ward 4',
                'central_jurisdiction'     => 'CGST Jaipur',
                'einvoice_status'          => 'Yes',
                'address'                  => [
                    'full'    => '123 Industrial Area, Jaipur, Rajasthan, 302013',
                    'city'    => 'Jaipur',
                    'state'   => 'Rajasthan',
                    'pincode' => '302013',
                ],
            ],
        ];

        $attrs = $service->extractCustomerAttributesFromGstResult($gstResult, $existing);

        $this->assertSame('08AAACA3622K1ZV', $attrs['gstorpan']);
        $this->assertTrue($attrs['gst_verified']);
        $this->assertSame('APEX HARDWARE TRADERS PVT LTD', $attrs['gst_legal_name']);
        $this->assertSame('APEX PAINTS & HARDWARE', $attrs['gst_trade_name']);
        $this->assertSame('Active', $attrs['gst_status']);
        $this->assertSame('Regular', $attrs['gst_taxpayer_type']);
        $this->assertSame('2018-07-01', $attrs['gst_registration_date']);
        $this->assertSame('Yes', $attrs['gst_einvoice_status']);
        $this->assertSame('Jaipur, Rajasthan', $attrs['location']);
        $this->assertSame('crm', $attrs['gst_provider']);
    }

    public function test_verify_gst_endpoint_rejects_pan_when_require_gstin_flag_is_set(): void
    {
        $resp = $this->postJson('/api/gstverification', [
            'gst'           => 'ABCDE1234F',
            'require_gstin' => true,
        ]);

        $resp->assertStatus(422)
            ->assertJson([
                'status' => false,
                'code'   => 422,
            ]);
    }

    public function test_order_controller_and_admin_resource_enforce_mandatory_buyer_gst(): void
    {
        $orderCtrl = file_get_contents(app_path('Http/Controllers/OrderController.php'));
        $custCtrl = file_get_contents(app_path('Http/Controllers/CustomerController.php'));
        $custRes = file_get_contents(app_path('Filament/Resources/CustomerResource.php'));

        $this->assertStringContainsString('isGstVerified()', $orderCtrl);
        $this->assertStringContainsString("'gst_verification_required' => true", str_replace('"', "'", $orderCtrl));
        $this->assertStringContainsString('syncCustomerFromGst', $custCtrl);
        $this->assertStringContainsString("FormAction::make('verify_gst_inline')", $custRes);
        $this->assertStringContainsString("Tables\\Actions\\Action::make('verify_gst')", $custRes);
        $this->assertStringContainsString("TextInput::make('gst_legal_name')", $custRes);
        $this->assertStringContainsString("Toggle::make('gst_verified')", $custRes);
    }
}
