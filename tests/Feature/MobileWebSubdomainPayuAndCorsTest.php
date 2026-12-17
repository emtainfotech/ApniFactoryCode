<?php

namespace Tests\Feature;

use Tests\TestCase;

class MobileWebSubdomainPayuAndCorsTest extends TestCase
{

    public function test_cors_config_allows_api_and_storage_for_subdomain_flutter_web(): void
    {
        $paths = config('cors.paths', []);
        $this->assertContains('api/*', $paths);
        $this->assertContains('storage/*', $paths);
        $this->assertContains('public/storage/*', $paths);
    }

    public function test_payu_failure_redirects_back_to_trusted_https_subdomain(): void
    {
        $response = $this->post('/app/payu/failure?return_to=' . urlencode('https://app.apnifactory.co.in'), [
            'txnid' => 'AF_TEST_1001',
            'error_Message' => 'Cancelled by user',
        ]);

        $response->assertStatus(302);
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://app.apnifactory.co.in?pay_status=failed&orderno=AF_TEST_1001', $location);
    }

    public function test_payu_failure_redirects_back_to_trusted_http_subdomain(): void
    {
        $response = $this->post('/app/payu/failure?return_to=' . urlencode('http://app.apnifactory.co.in/'), [
            'txnid' => 'AF_TEST_1002',
            'error_Message' => 'Cancelled',
        ]);

        $response->assertStatus(302);
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('http://app.apnifactory.co.in?pay_status=failed&orderno=AF_TEST_1002', $location);
    }

    public function test_payu_failure_rejects_untrusted_external_return_to_url(): void
    {
        $response = $this->post('/app/payu/failure?return_to=' . urlencode('https://evil.example.com/steal'), [
            'txnid' => 'AF_TEST_1003',
            'error_Message' => 'Failed',
        ]);

        $response->assertStatus(302);
        $location = (string) $response->headers->get('Location');
        $this->assertStringNotContainsString('evil.example.com', $location);
        $this->assertStringContainsString('/app?pay_status=failed&orderno=AF_TEST_1003', $location);
    }

    public function test_app_route_serves_flutter_web_ios_application(): void
    {
        $response = $this->get('/app');
        $response->assertStatus(200);
        $content = file_get_contents($response->getFile()->getPathname());
        $this->assertStringContainsString('<base href="/ios-app/">', $content);
        $this->assertStringContainsString('flutter_bootstrap.js', $content);
        $this->assertStringContainsString('apple-mobile-web-app-capable', $content);
    }

    public function test_app_manifest_routes_and_same_domain_payu_redirect(): void
    {
        $manifest = $this->get('/app/manifest.json');
        $manifest->assertStatus(200);
        $manifest->assertJsonPath('start_url', '/app');

        $response = $this->post('/app/payu/failure?return_to=' . urlencode('https://portal.apnifactory.co.in/app'), [
            'txnid' => 'AF_TEST_1004',
            'error_Message' => 'Cancelled',
        ]);
        $response->assertStatus(302);
        $this->assertStringStartsWith(
            'https://portal.apnifactory.co.in/app?pay_status=failed&orderno=AF_TEST_1004',
            (string) $response->headers->get('Location')
        );

        $localResp = $this->post('/app/payu/failure?return_to=' . urlencode('http://127.0.0.1:8000/app'), [
            'txnid' => 'AF_TEST_1005',
            'error_Message' => 'Cancelled',
        ]);
        $localResp->assertStatus(302);
        $this->assertStringStartsWith(
            'http://127.0.0.1:8000/app?pay_status=failed&orderno=AF_TEST_1005',
            (string) $localResp->headers->get('Location')
        );
    }
}
