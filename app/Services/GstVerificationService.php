<?php

namespace App\Services;

use App\Models\IntegrationSyncEvent;
use Illuminate\Support\Facades\DB;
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
        $crmEnabled = $cfg['crm_enabled'] && $cfg['crm_url'] !== '';

        $order = match ($cfg['provider']) {
            'sprintverify', 'paysprint' => ['sprintverify', 'crm'],
            'crm'                       => ['crm', 'sprintverify'],
            default                     => $hasSprintVerify ? ['sprintverify', 'crm'] : ['crm', 'sprintverify'],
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

        return [
            'status'  => false,
            'message' => $lastError,
        ];
    }

    private function hasSprintVerifyCredentials(array $cfg): bool
    {
        $key = (string)($cfg['sprintverify_key'] ?? '');
        return $key !== '' && !str_contains(strtolower($key), 'replace') && !str_contains(strtolower($key), 'placeholder');
    }

    private function callCrmGstCheck(string $gst, array $cfg): array
    {
        $url = $cfg['crm_url'];
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
        ];
        if (!empty($cfg['crm_token'])) {
            $headers[] = 'Authorization: Bearer ' . $cfg['crm_token'];
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $cfg['timeout'],
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode(['gst_number' => $gst]),
        ]);

        $response = curl_exec($ch);
        $curlErr  = curl_errno($ch) ? curl_error($ch) : null;
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlErr) {
            return ['status' => false, 'message' => 'CRM GST API error: ' . $curlErr, 'http_code' => $httpCode];
        }

        $decoded = is_string($response) ? json_decode($response, true) : null;
        if (!is_array($decoded)) {
            return ['status' => false, 'message' => 'Invalid response from CRM GST API.', 'http_code' => $httpCode];
        }

        if (empty($decoded['status'])) {
            return [
                'status'    => false,
                'message'   => $decoded['message'] ?? $decoded['msg'] ?? 'GST not found or inactive.',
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

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $cfg['timeout'],
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode([
                'id_number'     => $gst,
                'refid'         => $refId,
                'filing_status' => true,
            ]),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
                'authorisedkey: ' . $cfg['sprintverify_key'],
                'Token: ' . $jwt,
            ],
        ]);

        $response = curl_exec($ch);
        $curlErr  = curl_errno($ch) ? curl_error($ch) : null;
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlErr) {
            return ['status' => false, 'message' => 'SprintVerify GST API error: ' . $curlErr, 'http_code' => $httpCode];
        }

        $decoded = is_string($response) ? json_decode($response, true) : null;
        if (!is_array($decoded)) {
            return ['status' => false, 'message' => 'Invalid response from SprintVerify GST API.', 'http_code' => $httpCode];
        }

        $ok = !empty($decoded['status']) && (
            $decoded['status'] === true
            || (int)($decoded['statuscode'] ?? 0) === 200
            || (int)($decoded['response_code'] ?? 0) === 1
        );

        if (!$ok) {
            return [
                'status'    => false,
                'message'   => $decoded['message'] ?? 'GST verification failed on SprintVerify.',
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

        $city = (string)(
            $addrBlock['city']
            ?? $pradrAddr['dst']
            ?? $pradrAddr['loc']
            ?? $raw['city']
            ?? ''
        );
        $state = (string)(
            $addrBlock['state']
            ?? $pradrAddr['stcd']
            ?? $raw['state']
            ?? $stateFromCode
        );
        $pincode = (string)(
            $addrBlock['pincode']
            ?? $pradrAddr['pncd']
            ?? $raw['pincode']
            ?? ''
        );

        $fullAddr = (string)(
            $addrBlock['full']
            ?? $raw['pradr']['adr']
            ?? $raw['address_full']
            ?? trim(implode(', ', array_filter([
                $pradrAddr['bno'] ?? '',
                $pradrAddr['bnm'] ?? '',
                $pradrAddr['st'] ?? '',
                $city,
                $state,
                $pincode,
            ])))
        );

        $legalName = (string)($raw['legal_name'] ?? $raw['lgnm'] ?? '');
        $businessName = (string)($raw['business_name'] ?? $raw['trade_name'] ?? $raw['tradeNam'] ?? $legalName);

        return [
            'status'   => true,
            'message'  => $message ?: 'GST verified successfully',
            'provider' => $provider,
            'data'     => [
                'gstin'             => (string)($raw['gstin'] ?? $gst),
                'legal_name'        => $legalName,
                'business_name'     => $businessName,
                'status'            => (string)($raw['status'] ?? $raw['sts'] ?? 'Active'),
                'taxpayer_type'     => (string)($raw['taxpayer_type'] ?? $raw['dty'] ?? 'Regular'),
                'registration_date' => (string)($raw['registration_date'] ?? $raw['rgdt'] ?? ''),
                'address'           => [
                    'full'    => $fullAddr,
                    'city'    => $city,
                    'state'   => $state,
                    'pincode' => $pincode,
                ],
            ],
        ];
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
