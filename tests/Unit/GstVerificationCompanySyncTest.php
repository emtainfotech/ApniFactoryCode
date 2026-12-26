<?php

namespace Tests\Unit;

use App\Services\GstVerificationService;
use ReflectionMethod;
use Tests\TestCase;

class GstVerificationCompanySyncTest extends TestCase
{
    public function test_normalize_gst_response_extracts_extended_fields_and_address_breakdown(): void
    {
        $service = new GstVerificationService();
        $method = new ReflectionMethod(GstVerificationService::class, 'normalizeGstResponse');
        $method->setAccessible(true);

        $raw = [
            'gstin'         => '23AALCR5316G1ZH',
            'lgnm'          => 'RELIABLE COATS PRIVATE LIMITED',
            'tradeNam'      => 'RELIABLE COATS',
            'sts'           => 'Active',
            'dty'           => 'Regular',
            'rgdt'          => '22/07/2022',
            'ctb'           => 'Private Limited Company',
            'nba'           => ['Wholesale Business', 'Factory / Manufacturing'],
            'stj'           => 'Indore Division II',
            'ctj'           => 'CGST Indore',
            'einvoiceStatus'=> 'Yes',
            'lstupdt'       => '10/11/2026',
            'pradr'         => [
                'adr'  => 'PLOT NO. 55, Sector A, Sanwer Road, Indore, Madhya Pradesh, 452015',
                'addr' => [
                    'bno'  => 'PLOT NO. 55',
                    'st'   => 'Sanwer Road',
                    'loc'  => 'Sector A',
                    'dst'  => 'Indore',
                    'stcd' => 'Madhya Pradesh',
                    'pncd' => '452015',
                ],
            ],
        ];

        $res = $method->invoke($service, '23AALCR5316G1ZH', $raw, 'sprintverify', 'GST verified');
        $this->assertTrue($res['status']);
        $d = $res['data'];

        $this->assertSame('RELIABLE COATS PRIVATE LIMITED', $d['legal_name']);
        $this->assertSame('RELIABLE COATS', $d['trade_name']);
        $this->assertSame('Active', $d['status']);
        $this->assertSame('Regular', $d['taxpayer_type']);
        $this->assertSame('22/07/2022', $d['registration_date']);
        $this->assertSame('Private Limited Company', $d['constitution_of_business']);
        $this->assertSame('Wholesale Business, Factory / Manufacturing', $d['nature_of_business']);
        $this->assertSame('Indore Division II', $d['state_jurisdiction']);
        $this->assertSame('CGST Indore', $d['central_jurisdiction']);
        $this->assertSame('Yes', $d['einvoice_status']);
        $this->assertSame('10/11/2026', $d['last_updated_date']);
        $this->assertSame('PLOT NO. 55, Sector A, Sanwer Road, Indore, Madhya Pradesh, 452015', $d['address']['full']);
        $this->assertSame('Indore', $d['address']['city']);
        $this->assertSame('Madhya Pradesh', $d['address']['state']);
        $this->assertSame('452015', $d['address']['pincode']);
        $this->assertIsArray($d['raw_payload']);
    }

    public function test_company_resource_and_edit_page_expose_verify_and_autofill_actions(): void
    {
        $resource = file_get_contents(app_path('Filament/Resources/CompanyResource.php'));
        $editPage = file_get_contents(app_path('Filament/Resources/CompanyResource/Pages/EditCompany.php'));

        $this->assertStringContainsString("FormAction::make('verify_gst_inline')", $resource);
        $this->assertStringContainsString('applyGstResultToComponent', $resource);
        $this->assertStringNotContainsString('->action(function ($state', $resource);
        $this->assertStringContainsString('syncCompanyFromGst', $editPage);
        $this->assertStringContainsString("TextInput::make('gst_legal_name')", $resource);
        $this->assertStringContainsString("TextInput::make('gst_trade_name')", $resource);
        $this->assertStringContainsString("TextInput::make('gst_taxpayer_type')", $resource);
        $this->assertStringContainsString("TextInput::make('gst_registration_date')", $resource);
        $this->assertStringContainsString("TextInput::make('gst_constitution')", $resource);
        $this->assertStringContainsString("KeyValue::make('gst_address_details')", $resource);
        $this->assertStringContainsString("Textarea::make('address')", $resource);
        $this->assertStringContainsString("Textarea::make('gst_raw_payload')", $resource);
        $this->assertStringContainsString("Actions\\Action::make('verify_gst_header')", $editPage);
    }

    public function test_seller_registration_fetches_and_stores_all_gst_details_and_address(): void
    {
        $registerCtrl = file_get_contents(app_path('Http/Controllers/Auth/RegisterController.php'));
        $customerCtrl = file_get_contents(app_path('Http/Controllers/CustomerController.php'));
        $registerView = file_get_contents(resource_path('views/auth/register.blade.php'));

        $this->assertStringContainsString('GstVerificationService::class', $registerCtrl);
        $this->assertStringContainsString('extractCompanyAttributesFromGstResult', $registerCtrl);
        $this->assertStringContainsString("'address'", $registerCtrl);
        $this->assertStringContainsString("'pincode'", $registerCtrl);
        $this->assertStringContainsString("'state'", $registerCtrl);
        $this->assertStringContainsString('gst_verification_sync', $registerCtrl);

        $this->assertStringContainsString('resolveIndianAddressFromGst', $customerCtrl);
        $this->assertStringContainsString("'taxpayer_type'", $customerCtrl);
        $this->assertStringContainsString("'registration_date'", $customerCtrl);
        $this->assertStringContainsString("'constitution_of_business'", $customerCtrl);

        $this->assertStringContainsString('id="gstDetailsPanel"', $registerView);
        $this->assertStringContainsString('name="address"', $registerView);
        $this->assertStringContainsString('name="state"', $registerView);
        $this->assertStringContainsString('name="pincode"', $registerView);
    }

    public function test_upstream_json_decode_error_is_sanitized_and_infers_gst_state(): void
    {
        $service = new GstVerificationService();

        $sanitized = $service->sanitizeUpstreamError('Expecting value: line 1 column 1 (char 0)', 400);
        $this->assertStringNotContainsString('Expecting value', $sanitized);
        $this->assertStringContainsString('empty/invalid response', $sanitized);

        $sanitized403 = $service->sanitizeUpstreamError('Expecting value: line 1 column 1 (char 0)', 403);
        $this->assertStringContainsString('HTTP 403', $sanitized403);

        $this->assertSame('Madhya Pradesh', $service->inferStateFromGstin('23AAHCH5310E1Z5'));

        $callCrm = new ReflectionMethod(GstVerificationService::class, 'callCrmGstCheck');
        $callCrm->setAccessible(true);
        $mock = $this->getMockBuilder(GstVerificationService::class)
            ->onlyMethods(['postJsonRequest'])
            ->getMock();
        $mock->method('postJsonRequest')->willReturn([
            'ok'        => true,
            'http_code' => 400,
            'error'     => null,
            'data'      => [
                'status'  => false,
                'message' => 'Expecting value: line 1 column 1 (char 0)',
            ],
        ]);

        // Swap reflection onto mock via anonymous subclass or invoke protected method directly:
        $ref = new ReflectionMethod(GstVerificationService::class, 'callCrmGstCheck');
        $ref->setAccessible(true);
        $cfg = [
            'crm_url'   => 'https://crm.apnifactory.co.in/core/api/mobile/gst-check/',
            'crm_token' => '',
            'timeout'   => 10,
        ];
        $res = $ref->invoke($mock, '23AAHCH5310E1Z5', $cfg);
        $this->assertFalse($res['status']);
        $this->assertStringNotContainsString('Expecting value', $res['message']);
    }

    public function test_gstincheck_provider_and_mod36_checksum_work_cleanly(): void
    {
        $service = new GstVerificationService();
        $this->assertTrue($service->hasValidGstChecksum('23BPYPV2986L1ZO'));
        $this->assertTrue($service->hasValidGstChecksum('23AAFCM6993E1ZB'));
        $this->assertTrue($service->hasValidGstChecksum('23AAGPQ3597C1ZP'));
        $this->assertFalse($service->hasValidGstChecksum('23BPYPV2986L1Z0'));

        $mock = $this->getMockBuilder(GstVerificationService::class)
            ->onlyMethods(['getJsonRequest'])
            ->getMock();
        $mock->method('getJsonRequest')->willReturn([
            'ok'        => true,
            'http_code' => 200,
            'error'     => null,
            'data'      => [
                'flag' => true,
                'data' => [
                    'gstin'    => '23BPYPV2986L1ZO',
                    'lgnm'     => 'BHARAT PIPES PRIVATE LIMITED',
                    'tradeNam' => 'BHARAT PIPES',
                    'sts'      => 'Active',
                    'dty'      => 'Regular',
                    'ctb'      => 'Private Limited Company',
                    'pradr'    => [
                        'adr'  => 'Indore, Madhya Pradesh, 452015',
                        'addr' => ['dst' => 'Indore', 'stcd' => 'Madhya Pradesh', 'pncd' => '452015'],
                    ],
                ],
            ],
        ]);

        $ref = new ReflectionMethod(GstVerificationService::class, 'callGstinCheck');
        $ref->setAccessible(true);
        $res = $ref->invoke($mock, '23BPYPV2986L1ZO', [
            'gstincheck_url' => 'https://sheet.gstincheck.co.in/check',
            'gstincheck_key' => 'sample-key',
            'timeout'        => 10,
        ]);

        $this->assertTrue($res['status']);
        $this->assertSame('gstincheck', $res['provider']);
        $this->assertSame('BHARAT PIPES PRIVATE LIMITED', $res['data']['legal_name']);
        $this->assertSame('Indore', $res['data']['address']['city']);
    }
}
