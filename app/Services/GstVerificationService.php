<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyAuditLog;
use App\Models\Customer;
use App\Models\India_pincode;
use App\Models\IntegrationSyncEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class GstVerificationService
{
    public const GST_REGEX = '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/';
    public const PAN_REGEX = '/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/';

    private const STATE_CODE_MAP = [
        '01' => 'Jammu and Kashmir',
        '02' => 'Himachal Pradesh',
        '03' => 'Punjab',
        '04' => 'Chandigarh',
        '05' => 'Uttarakhand',
        '06' => 'Haryana',
        '07' => 'Delhi',
        '08' => 'Rajasthan',
        '09' => 'Uttar Pradesh',
        '10' => 'Bihar',
        '11' => 'Sikkim',
        '12' => 'Arunachal Pradesh',
        '13' => 'Nagaland',
        '14' => 'Manipur',
        '15' => 'Mizoram',
        '16' => 'Tripura',
        '17' => 'Meghalaya',
        '18' => 'Assam',
        '19' => 'West Bengal',
        '20' => 'Jharkhand',
        '21' => 'Odisha',
        '22' => 'Chhattisgarh',
        '23' => 'Madhya Pradesh',
        '24' => 'Gujarat',
        '25' => 'Daman and Diu',
        '26' => 'Dadra and Nagar Haveli',
        '27' => 'Maharashtra',
        '28' => 'Andhra Pradesh',
        '29' => 'Karnataka',
        '30' => 'Goa',
        '31' => 'Lakshadweep',
        '32' => 'Kerala',
        '33' => 'Tamil Nadu',
        '34' => 'Puducherry',
        '35' => 'Andaman and Nicobar Islands',
        '36' => 'Telangana',
        '37' => 'Andhra Pradesh',
        '38' => 'Ladakh',
    ];

    public function resolveConfig(): array
    {
        $db = [];
        try {
            if (Schema::hasTable('profiles')) {
                $db = DB::table('profiles')
                    ->whereIn('attribute', [
                        'gst_verification_provider',
                        'sprintverify_api_url',
                        'sprintverify_api_key',
                        'sprintverify_partner_id',
                        'sprintverify_jwt_secret',
                        'gstincheck_api_key',
                        'apni_crm_gst_check_url',
                        'apni_crm_api_token',
                    ])
                    ->pluck('value', 'attribute')
                    ->mapWithKeys(fn ($v, $k) => [strtolower((string)$k) => trim((string)$v)])
                    ->toArray();
            }
        } catch (\Throwable $e) {
            $db = [];
        }

        $pick = function (string $dbKey, string $cfgPath, string $default = '') use ($db): string {
            if (!empty($db[$dbKey])) {
                return $db[$dbKey];
            }
            $val = (string)config($cfgPath, '');
            return trim($val) !== '' ? trim($val) : $default;
        };

        return [
            'provider'             => strtolower($pick('gst_verification_provider', 'services.gst.provider', 'auto')),
            'sprintverify_url'     => $pick('sprintverify_api_url', 'services.gst.sprintverify_url', 'https://api.verifya2z.com/api/v1/verification/gst_verify'),
            'sprintverify_key'     => $pick('sprintverify_api_key', 'services.gst.sprintverify_key', ''),
            'sprintverify_partner' => $pick('sprintverify_partner_id', 'services.gst.sprintverify_partner', 'CORP00001'),
            'sprintverify_secret'  => $pick('sprintverify_jwt_secret', 'services.gst.sprintverify_secret', ''),
            'gstincheck_key'       => $pick('gstincheck_api_key', 'services.gst.gstincheck_key', ''),
            'gstincheck_url'       => rtrim((string)config('services.gst.gstincheck_url', 'https://sheet.gstincheck.co.in/check'), '/'),
            'crm_enabled'          => (bool)config('marketplace_integration.crm_gst_check_enabled', true),
            'crm_url'              => $pick('apni_crm_gst_check_url', 'services.crm.gst_check_url', 'https://crm.apnifactory.co.in/core/api/mobile/gst-check/'),
            'crm_token'            => $pick('apni_crm_api_token', 'services.crm.api_token', ''),
            'timeout'              => max(5, (int)config('services.gst.timeout_seconds', 15)),
        ];
    }

    public function isValidGstFormat(string $gst): bool
    {
        return (bool)preg_match(self::GST_REGEX, strtoupper(trim($gst)));
    }

    public function isValidPanFormat(string $pan): bool
    {
        return (bool)preg_match(self::PAN_REGEX, strtoupper(trim($pan)));
    }

    public function inferStateFromGstin(string $gst): string
    {
        $clean = strtoupper(trim($gst));
        if (strlen($clean) < 2) {
            return '';
        }
        return self::STATE_CODE_MAP[substr($clean, 0, 2)] ?? '';
    }

    /**
     * Validate the official 15th check digit using Indian GSTIN Mod-36 algorithm.
     */
    public function hasValidGstChecksum(string $gst): bool
    {
        $clean = strtoupper(trim($gst));
        if (!$this->isValidGstFormat($clean)) {
            return false;
        }
        $charset = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $factor = 1;
        $total = 0;
        for ($i = 0; $i < 14; $i++) {
            $code = strpos($charset, $clean[$i]);
            if ($code === false) {
                return false;
            }
            $prod = $code * $factor;
            $factor = ($factor === 1) ? 2 : 1;
            $total += intdiv($prod, 36) + ($prod % 36);
        }
        $expected = $charset[(36 - ($total % 36)) % 36];
        return $clean[14] === $expected;
    }

    /**
     * Translate cryptic upstream parser errors (e.g. Python JSONDecodeError on empty/HTML responses)
     * into actionable messages for Portal/App users.
     */
    public function sanitizeUpstreamError(string $message, int $httpCode = 0): string
    {
        $trimmed = trim($message);
        $lower = strtolower($trimmed);

        if (
            $trimmed === ''
            || str_contains($lower, 'expecting value: line 1 column 1')
            || str_contains($lower, 'invalid json response')
            || str_contains($lower, 'unexpected token')
            || str_contains($lower, '<html')
            || str_contains($lower, '<!doctype')
        ) {
            if ($httpCode === 403 || str_contains($lower, '403')) {
                return 'Live GST registry rejected the lookup (HTTP 403). Please enter your company address manually or contact support.';
            }
            return 'Live GST registry returned an empty/invalid response. Please enter your company address manually and continue.';
        }

        return $trimmed;
    }

    /**
     * Verify a GSTIN (or validate PAN fallback) using configured provider(s):
     * - SprintVerify (PaySprint) when configured
     * - CRM GST check API (crm.apnifactory.co.in) from initial repo commit
     */
    public function verify(string $gstOrPan): array
    {
        $clean = strtoupper(trim($gstOrPan));
        if ($clean === '') {
            return [
                'status'  => false,
                'message' => 'GST number is required.',
            ];
        }

        if ($this->isValidPanFormat($clean)) {
            return [
                'status'   => true,
                'message'  => 'Valid PAN format verified.',
                'provider' => 'format_check',
                'data'     => [
                    'gstin'             => $clean,
                    'legal_name'        => '',
                    'business_name'     => '',
                    'status'            => 'PAN Format Valid',
                    'taxpayer_type'     => 'PAN',
                    'registration_date' => '',
                    'address'           => [
                        'full'    => '',
                        'city'    => '',
                        'state'   => '',
                        'pincode' => '',
                    ],
                ],
            ];
        }

        if (!$this->isValidGstFormat($clean)) {
            return [
                'status'  => false,
                'message' => 'Invalid GSTIN format. Must be 15 characters (e.g. 08AAACA3622K1ZV).',
            ];
        }

        $cfg = $this->resolveConfig();
        $hasSprintVerify = $this->hasSprintVerifyCredentials($cfg);
        $hasGstinCheck = $this->hasGstinCheckCredentials($cfg);
        $crmEnabled = $cfg['crm_enabled'] && $cfg['crm_url'] !== '';

        $order = match ($cfg['provider']) {
            'sprintverify', 'paysprint' => ['sprintverify', 'gstincheck', 'crm'],
            'gstincheck'                => ['gstincheck', 'sprintverify', 'crm'],
            'crm'                       => ['crm', 'gstincheck', 'sprintverify'],
            default                     => ['sprintverify', 'gstincheck', 'crm'],
        };

        $lastError = 'GST verification service is currently unavailable.';

        foreach ($order as $provider) {
            if ($provider === 'sprintverify') {
                if (!$hasSprintVerify) {
                    continue;
                }
                $result = $this->callSprintVerify($clean, $cfg);
                if (!empty($result['status'])) {
                    $this->auditGstLookup($clean, 'sprintverify', true, $result);
                    return $result;
                }
                $lastError = $result['message'] ?? $lastError;
                $this->auditGstLookup($clean, 'sprintverify', false, $result);
            }

            if ($provider === 'gstincheck') {
                if (!$hasGstinCheck) {
                    continue;
                }
                $result = $this->callGstinCheck($clean, $cfg);
                if (!empty($result['status'])) {
                    $this->auditGstLookup($clean, 'gstincheck', true, $result);
                    return $result;
                }
                $lastError = $result['message'] ?? $lastError;
                $this->auditGstLookup($clean, 'gstincheck', false, $result);
            }

            if ($provider === 'crm') {
                if (!$crmEnabled) {
                    continue;
                }
                $result = $this->callCrmGstCheck($clean, $cfg);
                if (!empty($result['status'])) {
                    $this->auditGstLookup($clean, 'crm', true, $result);
                    return $result;
                }
                $lastError = $result['message'] ?? $lastError;
                $this->auditGstLookup($clean, 'crm', false, $result);
            }
        }

        $finalMessage = $this->sanitizeUpstreamError($lastError);
        if (!$this->hasValidGstChecksum($clean)) {
            $finalMessage .= ' Note: Check digit failed Mod-36 checksum—verify characters (e.g. 0 vs O).';
        }

        return [
            'status'             => false,
            'message'            => $finalMessage,
            'gst_format_valid'   => true,
            'gst_checksum_valid' => $this->hasValidGstChecksum($clean),
            'inferred_state'     => $this->inferStateFromGstin($clean),
        ];
    }

    private function hasSprintVerifyCredentials(array $cfg): bool
    {
        $key = (string)($cfg['sprintverify_key'] ?? '');
        return $key !== '' && !str_contains(strtolower($key), 'replace') && !str_contains(strtolower($key), 'placeholder');
    }

    private function hasGstinCheckCredentials(array $cfg): bool
    {
        $key = trim((string)($cfg['gstincheck_key'] ?? ''));
        return $key !== '' && !str_contains(strtolower($key), 'replace') && !str_contains(strtolower($key), 'placeholder');
    }

    protected function getJsonRequest(string $url, array $headers, int $timeoutSeconds): array
    {
        if (function_exists('curl_init')) {
            $curlHeaders = [];
            foreach ($headers as $k => $v) {
                $curlHeaders[] = is_int($k) ? $v : "{$k}: {$v}";
            }
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL            => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => $timeoutSeconds,
                CURLOPT_CONNECTTIMEOUT => min(5, $timeoutSeconds),
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_HTTPHEADER     => $curlHeaders,
            ]);

            $response = curl_exec($ch);
            $curlErr  = curl_errno($ch) ? curl_error($ch) : null;
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($curlErr) {
                return ['ok' => false, 'error' => $curlErr, 'http_code' => $httpCode, 'data' => null];
            }

            $decoded = is_string($response) ? json_decode($response, true) : null;
            $nonJsonErr = $response === '' || $response === false
                ? "Empty response from GST upstream (HTTP {$httpCode})."
                : "Invalid JSON response (HTTP {$httpCode}).";
            return ['ok' => is_array($decoded), 'error' => is_array($decoded) ? null : $nonJsonErr, 'http_code' => $httpCode, 'data' => $decoded];
        }

        try {
            $resp = Http::withHeaders($headers)->timeout($timeoutSeconds)->get($url);
            $decoded = $resp->json();
            return [
                'ok'        => is_array($decoded),
                'error'     => is_array($decoded) ? null : ('Invalid JSON response (HTTP ' . $resp->status() . ').'),
                'http_code' => $resp->status(),
                'data'      => is_array($decoded) ? $decoded : null,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage(), 'http_code' => 0, 'data' => null];
        }
    }

    protected function callGstinCheck(string $gst, array $cfg): array
    {
        $baseUrl = rtrim((string)($cfg['gstincheck_url'] ?? 'https://sheet.gstincheck.co.in/check'), '/');
        $key = trim((string)($cfg['gstincheck_key'] ?? ''));
        $url = "{$baseUrl}/{$key}/{$gst}";

        $res = $this->getJsonRequest($url, ['Accept' => 'application/json'], (int)$cfg['timeout']);
        $httpCode = (int)($res['http_code'] ?? 0);
        if (!$res['ok']) {
            return [
                'status'    => false,
                'message'   => $this->sanitizeUpstreamError((string)($res['error'] ?? 'Invalid response from GSTINCheck API.'), $httpCode),
                'http_code' => $httpCode,
            ];
        }

        $decoded = $res['data'];
        if (empty($decoded['flag']) || empty($decoded['data']) || !is_array($decoded['data'])) {
            return [
                'status'    => false,
                'message'   => $this->sanitizeUpstreamError((string)($decoded['message'] ?? 'GSTIN not found or inactive on GSTINCheck.'), $httpCode),
                'http_code' => $httpCode,
            ];
        }

        return $this->normalizeGstResponse($gst, $decoded['data'], 'gstincheck', 'GST verified via GSTINCheck');
    }

    protected function postJsonRequest(string $url, array $payload, array $headers, int $timeoutSeconds): array
    {
        if (function_exists('curl_init')) {
            $curlHeaders = [];
            foreach ($headers as $k => $v) {
                $curlHeaders[] = is_int($k) ? $v : "{$k}: {$v}";
            }
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL            => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => $timeoutSeconds,
                CURLOPT_CONNECTTIMEOUT => min(5, $timeoutSeconds),
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_HTTPHEADER     => $curlHeaders,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload),
            ]);

            $response = curl_exec($ch);
            $curlErr  = curl_errno($ch) ? curl_error($ch) : null;
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($curlErr) {
                return ['ok' => false, 'error' => $curlErr, 'http_code' => $httpCode, 'data' => null];
            }

            $decoded = is_string($response) ? json_decode($response, true) : null;
            $nonJsonErr = $response === '' || $response === false
                ? "Empty response from GST upstream (HTTP {$httpCode})."
                : "Invalid JSON response (HTTP {$httpCode}).";
            return ['ok' => is_array($decoded), 'error' => is_array($decoded) ? null : $nonJsonErr, 'http_code' => $httpCode, 'data' => $decoded];
        }

        try {
            $assocHeaders = [];
            foreach ($headers as $k => $v) {
                if (is_int($k) && str_contains((string)$v, ':')) {
                    [$hk, $hv] = explode(':', (string)$v, 2);
                    $assocHeaders[trim($hk)] = trim($hv);
                } elseif (!is_int($k)) {
                    $assocHeaders[$k] = $v;
                }
            }
            $resp = Http::withHeaders($assocHeaders)->timeout($timeoutSeconds)->post($url, $payload);
            $decoded = $resp->json();
            return [
                'ok'        => is_array($decoded),
                'error'     => is_array($decoded) ? null : ('Invalid JSON response (HTTP ' . $resp->status() . ').'),
                'http_code' => $resp->status(),
                'data'      => is_array($decoded) ? $decoded : null,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage(), 'http_code' => 0, 'data' => null];
        }
    }

    private function callCrmGstCheck(string $gst, array $cfg): array
    {
        $url = $cfg['crm_url'];
        $headers = [
            'Accept'       => 'application/json',
            'Content-Type' => 'application/json',
        ];
        if (!empty($cfg['crm_token'])) {
            $headers['Authorization'] = 'Bearer ' . $cfg['crm_token'];
        }

        $res = $this->postJsonRequest($url, ['gst_number' => $gst], $headers, (int)$cfg['timeout']);
        $httpCode = (int)($res['http_code'] ?? 0);
        if (!$res['ok']) {
            return [
                'status'    => false,
                'message'   => $this->sanitizeUpstreamError((string)($res['error'] ?? 'Invalid response from CRM GST API.'), $httpCode),
                'http_code' => $httpCode,
            ];
        }

        $decoded = $res['data'];
        if (empty($decoded['status'])) {
            $rawMsg = (string)($decoded['message'] ?? $decoded['msg'] ?? 'GST not found or inactive.');
            return [
                'status'    => false,
                'message'   => $this->sanitizeUpstreamError($rawMsg, $httpCode),
                'http_code' => $httpCode,
            ];
        }

        // Normalize CRM nested data structure while preserving canonical format
        $raw = $decoded['data']['data'] ?? $decoded['data'] ?? $decoded;
        return $this->normalizeGstResponse($gst, $raw, 'crm', $decoded['message'] ?? 'GST verified successfully');
    }

    private function callSprintVerify(string $gst, array $cfg): array
    {
        $url = $cfg['sprintverify_url'];
        $refId = random_int(100000, 9999999);
        $jwt = $this->generateSprintVerifyJwt(
            (string)$cfg['sprintverify_partner'],
            (string)$cfg['sprintverify_secret'],
            $refId
        );

        $res = $this->postJsonRequest(
            $url,
            [
                'id_number'     => $gst,
                'refid'         => $refId,
                'filing_status' => true,
            ],
            [
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
                'User-Agent'    => (string)($cfg['sprintverify_partner'] ?: 'CORP00001'),
                'authorisedkey' => $cfg['sprintverify_key'],
                'Token'         => $jwt,
            ],
            (int)$cfg['timeout']
        );

        $httpCode = (int)($res['http_code'] ?? 0);
        if (!$res['ok']) {
            return [
                'status'    => false,
                'message'   => $this->sanitizeUpstreamError((string)($res['error'] ?? 'Invalid response from SprintVerify GST API.'), $httpCode),
                'http_code' => $httpCode,
            ];
        }

        $decoded = $res['data'];
        $ok = !empty($decoded['status']) && (
            $decoded['status'] === true
            || (int)($decoded['statuscode'] ?? 0) === 200
            || (int)($decoded['response_code'] ?? 0) === 1
        );

        if (!$ok) {
            return [
                'status'    => false,
                'message'   => $this->sanitizeUpstreamError((string)($decoded['message'] ?? 'GST verification failed on SprintVerify.'), $httpCode),
                'http_code' => $httpCode,
                'raw'       => $decoded,
            ];
        }

        $raw = is_array($decoded['data'] ?? null) ? $decoded['data'] : $decoded;
        return $this->normalizeGstResponse($gst, $raw, 'sprintverify', $decoded['message'] ?? 'GST verified successfully');
    }

    private function normalizeGstResponse(string $gst, array $raw, string $provider, string $message): array
    {
        $stateFromCode = self::STATE_CODE_MAP[substr($gst, 0, 2)] ?? '';
        $addrBlock = is_array($raw['address'] ?? null) ? $raw['address'] : [];
        $pradrAddr = is_array($raw['pradr']['addr'] ?? null) ? $raw['pradr']['addr'] : [];

        $city = trim((string)(
            $addrBlock['city']
            ?? $pradrAddr['dst']
            ?? $pradrAddr['loc']
            ?? $raw['city']
            ?? ''
        ));
        $state = trim((string)(
            $addrBlock['state']
            ?? $pradrAddr['stcd']
            ?? $raw['state']
            ?? $stateFromCode
        ));
        $pincode = preg_replace('/\D+/', '', (string)(
            $addrBlock['pincode']
            ?? $pradrAddr['pncd']
            ?? $raw['pincode']
            ?? ''
        ));
        $district = trim((string)($addrBlock['district'] ?? $pradrAddr['dst'] ?? $raw['district'] ?? $city));
        $buildingNo = trim((string)($addrBlock['building_no'] ?? $pradrAddr['bno'] ?? ''));
        $buildingName = trim((string)($addrBlock['building_name'] ?? $pradrAddr['bnm'] ?? ''));
        $floorNo = trim((string)($addrBlock['floor_no'] ?? $pradrAddr['flno'] ?? ''));
        $street = trim((string)($addrBlock['street'] ?? $pradrAddr['st'] ?? ''));
        $locality = trim((string)($addrBlock['locality'] ?? $pradrAddr['loc'] ?? ''));

        $fullAddr = trim((string)(
            $addrBlock['full']
            ?? ($raw['pradr']['adr'] ?? null)
            ?? ($raw['address_full'] ?? null)
            ?? implode(', ', array_filter([
                $buildingNo,
                $buildingName,
                $floorNo,
                $street,
                $locality,
                $city,
                $state,
                $pincode,
            ]))
        ));

        $legalName = trim((string)($raw['legal_name'] ?? $raw['lgnm'] ?? ''));
        $tradeName = trim((string)($raw['trade_name'] ?? $raw['tradeNam'] ?? $raw['business_name'] ?? $legalName));
        $businessName = trim((string)($raw['business_name'] ?? $tradeName ?: $legalName));

        $natureRaw = $raw['nature_of_business'] ?? $raw['nature'] ?? $raw['nba'] ?? '';
        if (is_array($natureRaw)) {
            $natureRaw = implode(', ', array_filter(array_map('strval', $natureRaw)));
        }

        return [
            'status'   => true,
            'message'  => $message ?: 'GST verified successfully',
            'provider' => $provider,
            'data'     => [
                'gstin'                    => (string)($raw['gstin'] ?? $gst),
                'legal_name'               => $legalName,
                'trade_name'               => $tradeName,
                'business_name'            => $businessName,
                'status'                   => (string)($raw['status'] ?? $raw['sts'] ?? 'Active'),
                'taxpayer_type'            => (string)($raw['taxpayer_type'] ?? $raw['dty'] ?? 'Regular'),
                'registration_date'        => (string)($raw['registration_date'] ?? $raw['rgdt'] ?? ''),
                'constitution_of_business' => trim((string)($raw['constitution_of_business'] ?? $raw['constitution'] ?? $raw['ctb'] ?? '')),
                'nature_of_business'       => trim((string)$natureRaw),
                'state_jurisdiction'       => trim((string)($raw['state_jurisdiction'] ?? $raw['stj'] ?? $raw['stjCd'] ?? '')),
                'central_jurisdiction'     => trim((string)($raw['central_jurisdiction'] ?? $raw['ctj'] ?? $raw['ctjCd'] ?? '')),
                'einvoice_status'          => trim((string)($raw['einvoice_status'] ?? $raw['einvoiceStatus'] ?? '')),
                'cancellation_date'        => trim((string)($raw['cancellation_date'] ?? $raw['cxdt'] ?? '')),
                'last_updated_date'        => trim((string)($raw['last_updated_date'] ?? $raw['lstupdt'] ?? '')),
                'address'                  => array_filter([
                    'full'          => $fullAddr,
                    'building_no'   => $buildingNo,
                    'building_name' => $buildingName,
                    'floor_no'      => $floorNo,
                    'street'        => $street,
                    'locality'      => $locality,
                    'district'      => $district,
                    'city'          => $city,
                    'state'         => $state,
                    'pincode'       => $pincode,
                ], static fn ($v) => $v !== ''),
                'raw_payload'              => $raw,
            ],
        ];
    }

    /**
     * Resolve GST API address fields to canonical India_pincode state/city/pincode strings
     * so Filament dropdowns and company records populate seamlessly.
     */
    public function resolveIndianAddressFromGst(array $addressData, string $gstin = ''): array
    {
        $rawCity = trim((string)($addressData['city'] ?? $addressData['district'] ?? ''));
        $rawState = trim((string)($addressData['state'] ?? (self::STATE_CODE_MAP[substr(strtoupper(trim($gstin)), 0, 2)] ?? '')));
        $rawPincode = preg_replace('/\D+/', '', (string)($addressData['pincode'] ?? ''));
        $fullAddr = trim((string)($addressData['full'] ?? ''));

        $resolvedState = $rawState;
        $resolvedCity = $rawCity;
        $resolvedPincode = $rawPincode;

        try {
            if (Schema::hasTable('india_pincode')) {
                if ($rawPincode !== '') {
                    $pinRows = India_pincode::where('pincode', $rawPincode)
                        ->get(['state', 'city', 'district', 'pincode']);

                    if ($pinRows->isNotEmpty()) {
                        $matchedRow = null;
                        if ($rawCity !== '') {
                            $cityLower = strtolower($rawCity);
                            $matchedRow = $pinRows->first(static function ($row) use ($cityLower) {
                                return strtolower(trim((string)$row->city)) === $cityLower
                                    || strtolower(trim((string)$row->district)) === $cityLower;
                            });
                        }
                        if (!$matchedRow && $rawState !== '') {
                            $stateLower = strtolower($rawState);
                            $matchedRow = $pinRows->first(static function ($row) use ($stateLower) {
                                return strtolower(trim((string)$row->state)) === $stateLower;
                            });
                        }
                        $matchedRow = $matchedRow ?: $pinRows->first();

                        $resolvedState = trim((string)($matchedRow->state ?: $resolvedState));
                        $resolvedCity = trim((string)($matchedRow->city ?: $resolvedCity));
                        $resolvedPincode = trim((string)($matchedRow->pincode ?: $resolvedPincode));
                    }
                }

                if ($resolvedState !== '') {
                    $exactState = India_pincode::whereRaw('LOWER(TRIM(state)) = ?', [strtolower($resolvedState)])
                        ->value('state');
                    if (!empty($exactState)) {
                        $resolvedState = trim((string)$exactState);
                    }
                }

                if ($resolvedCity !== '' && $resolvedState !== '') {
                    $exactCity = India_pincode::where('state', $resolvedState)
                        ->whereRaw('LOWER(TRIM(city)) = ?', [strtolower($resolvedCity)])
                        ->value('city');
                    if (!empty($exactCity)) {
                        $resolvedCity = trim((string)$exactCity);
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::debug('India pincode lookup skipped during GST address resolution: ' . $e->getMessage());
        }

        if ($fullAddr === '') {
            $fullAddr = implode(', ', array_filter([
                $resolvedCity,
                $resolvedState,
                $resolvedPincode,
            ]));
        }

        return [
            'address' => $fullAddr,
            'state'   => $resolvedState ?: 'NA',
            'city'    => $resolvedCity,
            'pincode' => $resolvedPincode !== '' ? (int)$resolvedPincode : 0,
        ];
    }

    /**
     * Build clean Company model attribute updates from a successful GST verification response.
     */
    public function extractCompanyAttributesFromGstResult(array $gstResult, ?Company $existingCompany = null): array
    {
        $d = is_array($gstResult['data'] ?? null) ? $gstResult['data'] : [];
        $addrData = is_array($d['address'] ?? null) ? $d['address'] : [];
        $gstin = strtoupper(trim((string)($d['gstin'] ?? ($existingCompany->gst ?? ''))));

        $resolvedLoc = $this->resolveIndianAddressFromGst($addrData, $gstin);
        $legalName = trim((string)($d['legal_name'] ?? ''));
        $tradeName = trim((string)($d['trade_name'] ?? $d['business_name'] ?? $legalName));
        $businessName = trim((string)($d['business_name'] ?? $tradeName ?: $legalName));

        $flatAddressDetails = [];
        foreach ($addrData as $k => $v) {
            if (is_scalar($v) && trim((string)$v) !== '') {
                $flatAddressDetails[(string)$k] = trim((string)$v);
            }
        }
        if ($resolvedLoc['address'] !== '' && empty($flatAddressDetails['full'])) {
            $flatAddressDetails['full'] = $resolvedLoc['address'];
        }

        $rawPayloadJson = json_encode($gstResult['data'] ?? $gstResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $attrs = [
            'gst'                      => $gstin,
            'address'                  => $resolvedLoc['address'] !== '' ? $resolvedLoc['address'] : ($existingCompany->address ?? null),
            'state'                    => $resolvedLoc['state'] !== '' ? $resolvedLoc['state'] : ($existingCompany->state ?? 'NA'),
            'city'                     => $resolvedLoc['city'] !== '' ? $resolvedLoc['city'] : ($existingCompany->city ?? ''),
            'pincode'                  => $resolvedLoc['pincode'] > 0 ? $resolvedLoc['pincode'] : (int)($existingCompany->pincode ?? 0),
            'gst_legal_name'           => $legalName !== '' ? $legalName : ($existingCompany->gst_legal_name ?? null),
            'gst_trade_name'           => $tradeName !== '' ? $tradeName : ($existingCompany->gst_trade_name ?? null),
            'gst_status'               => trim((string)($d['status'] ?? 'Active')),
            'gst_taxpayer_type'        => trim((string)($d['taxpayer_type'] ?? 'Regular')),
            'gst_registration_date'    => trim((string)($d['registration_date'] ?? '')),
            'gst_constitution'         => trim((string)($d['constitution_of_business'] ?? '')),
            'gst_nature_of_business'   => trim((string)($d['nature_of_business'] ?? '')),
            'gst_state_jurisdiction'   => trim((string)($d['state_jurisdiction'] ?? '')),
            'gst_central_jurisdiction' => trim((string)($d['central_jurisdiction'] ?? '')),
            'gst_einvoice_status'      => trim((string)($d['einvoice_status'] ?? '')),
            'gst_cancellation_date'    => trim((string)($d['cancellation_date'] ?? '')),
            'gst_last_updated_date'    => trim((string)($d['last_updated_date'] ?? '')),
            'gst_address_details'      => $flatAddressDetails,
            'gst_verified_at'          => now()->toDateTimeString(),
            'gst_provider'             => (string)($gstResult['provider'] ?? 'crm'),
            'gst_raw_payload'          => $rawPayloadJson ?: '',
        ];

        $existingName = trim((string)($existingCompany->name ?? ''));
        if ($businessName !== '' && ($existingName === '' || strtoupper($existingName) === 'NA')) {
            $attrs['name'] = $businessName;
        }

        // Only include columns that actually exist on companies table to remain migration-resilient
        try {
            if (Schema::hasTable('companies')) {
                $existingCols = array_flip(Schema::getColumnListing('companies'));
                $attrs = array_intersect_key($attrs, $existingCols);
            }
        } catch (\Throwable $e) {
            Log::debug('Skipped companies column filtering: ' . $e->getMessage());
        }

        return $attrs;
    }

    /**
     * Verify a company's GSTIN and persist all GST metadata + address fields to the database.
     */
    public function syncCompanyFromGst(Company $company, ?string $gstOverride = null): array
    {
        $gst = strtoupper(trim((string)($gstOverride ?? $company->gst ?? '')));
        if ($gst === '') {
            return [
                'status'  => false,
                'message' => 'No GSTIN recorded for this company.',
            ];
        }

        $res = $this->verify($gst);
        if (empty($res['status'])) {
            return $res;
        }

        $attrs = $this->extractCompanyAttributesFromGstResult($res, $company);
        $oldLoc = [
            'gst'     => $company->gst,
            'state'   => $company->state,
            'city'    => $company->city,
            'pincode' => $company->pincode,
            'address' => $company->address ?? null,
        ];

        $company->fill($attrs);
        $company->save();

        try {
            CompanyAuditLog::logChange(
                $company->id,
                'gst_verification_sync',
                'GST Verified & Address Synced',
                "Verified GSTIN {$gst} via " . ($res['provider'] ?? 'API') . " and updated address ({$company->city}, {$company->state} - {$company->pincode}).",
                $oldLoc,
                array_intersect_key($attrs, array_flip(['gst', 'name', 'address', 'city', 'state', 'pincode', 'gst_legal_name', 'gst_status', 'gst_taxpayer_type', 'gst_registration_date']))
            );
        } catch (\Throwable $e) {
            Log::debug('Company GST audit log skipped: ' . $e->getMessage());
        }

        $res['attributes'] = $attrs;
        $res['company'] = $company->fresh();
        return $res;
    }

    /**
     * Build clean Customer (Buyer) model attribute updates from a successful GST verification response.
     */
    public function extractCustomerAttributesFromGstResult(array $gstResult, ?Customer $existingCustomer = null): array
    {
        $d = is_array($gstResult['data'] ?? null) ? $gstResult['data'] : [];
        $addrData = is_array($d['address'] ?? null) ? $d['address'] : [];
        $gstin = strtoupper(trim((string)($d['gstin'] ?? ($existingCustomer->gstorpan ?? ''))));

        $resolvedLoc = $this->resolveIndianAddressFromGst($addrData, $gstin);
        $legalName = trim((string)($d['legal_name'] ?? ''));
        $tradeName = trim((string)($d['trade_name'] ?? $d['business_name'] ?? $legalName));

        $flatAddressDetails = [];
        foreach ($addrData as $k => $v) {
            if (is_scalar($v) && trim((string)$v) !== '') {
                $flatAddressDetails[(string)$k] = trim((string)$v);
            }
        }
        if ($resolvedLoc['address'] !== '' && empty($flatAddressDetails['full'])) {
            $flatAddressDetails['full'] = $resolvedLoc['address'];
        }

        $attrs = [
            'gstorpan'                 => $gstin,
            'gst_verified'             => true,
            'gst_legal_name'           => $legalName !== '' ? $legalName : ($existingCustomer->gst_legal_name ?? null),
            'gst_trade_name'           => $tradeName !== '' ? $tradeName : ($existingCustomer->gst_trade_name ?? null),
            'gst_status'               => trim((string)($d['status'] ?? 'Active')),
            'gst_taxpayer_type'        => trim((string)($d['taxpayer_type'] ?? 'Regular')),
            'gst_registration_date'    => trim((string)($d['registration_date'] ?? '')),
            'gst_constitution'         => trim((string)($d['constitution_of_business'] ?? '')),
            'gst_nature_of_business'   => trim((string)($d['nature_of_business'] ?? '')),
            'gst_state_jurisdiction'   => trim((string)($d['state_jurisdiction'] ?? '')),
            'gst_central_jurisdiction' => trim((string)($d['central_jurisdiction'] ?? '')),
            'gst_einvoice_status'      => trim((string)($d['einvoice_status'] ?? '')),
            'gst_address'              => $resolvedLoc['address'] !== '' ? $resolvedLoc['address'] : ($existingCustomer->gst_address ?? null),
            'gst_address_details'      => $flatAddressDetails,
            'gst_verified_at'          => now()->toDateTimeString(),
            'gst_provider'             => (string)($gstResult['provider'] ?? 'crm'),
        ];

        $existingLoc = trim((string)($existingCustomer->location ?? ''));
        if ($resolvedLoc['city'] !== '' && ($existingLoc === '' || strtoupper($existingLoc) === 'NA')) {
            $attrs['location'] = trim($resolvedLoc['city'] . ($resolvedLoc['state'] !== '' && strtoupper($resolvedLoc['state']) !== 'NA' ? ', ' . $resolvedLoc['state'] : ''));
        }

        try {
            if (Schema::hasTable('customers')) {
                $existingCols = array_flip(Schema::getColumnListing('customers'));
                $attrs = array_intersect_key($attrs, $existingCols);
            }
        } catch (\Throwable $e) {
            Log::debug('Skipped customers column filtering: ' . $e->getMessage());
        }

        return $attrs;
    }

    /**
     * Verify a buyer's 15-digit GSTIN and persist verified GST metadata on the Customer record.
     */
    public function syncCustomerFromGst(Customer $customer, ?string $gstOverride = null, bool $requireGstin = true): array
    {
        $gst = strtoupper(trim((string)($gstOverride ?? $customer->gstorpan ?? '')));
        if ($gst === '') {
            return [
                'status'  => false,
                'message' => '15-digit GST number is required.',
            ];
        }

        if ($requireGstin && !$this->isValidGstFormat($gst)) {
            return [
                'status'  => false,
                'message' => 'Please enter a valid 15-digit GSTIN number (PAN is not accepted for GST billing).',
            ];
        }

        $res = $this->verify($gst);
        if (empty($res['status'])) {
            return $res;
        }

        $attrs = $this->extractCustomerAttributesFromGstResult($res, $customer);
        $customer->fill($attrs);
        $customer->save();

        $res['attributes'] = $attrs;
        $res['customer'] = $customer->fresh();
        return $res;
    }

    private function generateSprintVerifyJwt(string $partnerId, string $secret, int $reqId): string
    {
        $header = $this->base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $payload = $this->base64UrlEncode(json_encode([
            'timestamp' => time(),
            'partnerId' => $partnerId ?: 'CORP00001',
            'reqid'     => (string)$reqId,
        ]));
        $signature = $this->base64UrlEncode(hash_hmac('sha256', "{$header}.{$payload}", $secret, true));
        return "{$header}.{$payload}.{$signature}";
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function auditGstLookup(string $gst, string $provider, bool $verified, array $result): void
    {
        try {
            $syncService = app(CrossPlatformSyncService::class);
            $res = $syncService->recordAndDispatchSyncEvent(
                CrossPlatformSyncService::CHANNEL_CRM_EXTERNAL,
                'customer',
                null,
                'GST:' . $gst,
                'gst_check_log',
                [
                    'gst_number' => $gst,
                    'provider'   => $provider,
                    'verified'   => $verified,
                    'message'    => $result['message'] ?? null,
                ],
                'crm_gst_' . md5($gst . '_' . $provider . '_' . date('YmdHis') . '_' . uniqid()),
                null,
                IntegrationSyncEvent::DIRECTION_OUTBOUND,
                false
            );
            $syncService->processSyncEvent($res['event']);
        } catch (\Throwable $e) {
            Log::debug('GST audit sync skipped: ' . $e->getMessage());
        }
    }
}
