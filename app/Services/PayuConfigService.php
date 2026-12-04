<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PayuConfigService
{
    /**
     * Known PayU sandbox/UAT merchant keys or placeholders that must never be treated as configured live keys.
     */
    private const KNOWN_UAT_OR_PLACEHOLDER_KEYS = [
        'gtkffx',
        'jbzalc',
        'rjqupktu',
        'ks0wgv',
        'payu_key_placeholder',
        'payu_uat_key',
    ];

    private const KNOWN_PLACEHOLDER_SALTS = [
        'payu_salt_placeholder',
        '4r38iviwv57fwvpsgovtxbdle4thuxfw',
        '4r38ivwiv57fwvpsgovtxbdle4thuxfw',
        'ewiwqby5qj',
    ];

    /**
     * Default PayU UAT/Sandbox test credentials.
     */
    private const DEFAULT_UAT_KEY = 'gtKFFx';
    private const DEFAULT_UAT_SALT = '4R38IvwiV57FwVpsgOvTXBdLE4tHUXFW';

    /**
     * Resolve active PayU credentials & environment.
     * Supports Live/Production ('0', https://secure.payu.in/_payment) and UAT ('1', https://test.payu.in/_payment).
     */
    public function resolve(): array
    {
        $dbSettings = $this->loadDbProfileSettings();

        $explicitMode = strtolower(trim((string)(
            $dbSettings['payu_mode']
            ?? config('services.payu.mode')
            ?: env('PAYU_MODE', 'production')
        )));

        $prodKey = trim((string)(
            $dbSettings['payu_prod_key']
            ?? config('services.payu.prod_key')
            ?: env('PAYU_PROD_KEY', '')
        ));
        $prodSalt = trim((string)(
            $dbSettings['payu_prod_salt']
            ?? config('services.payu.prod_salt')
            ?: env('PAYU_PROD_SALT', '')
        ));

        $genericKey = trim((string)(
            $dbSettings['payu_key']
            ?? $dbSettings['key']
            ?? config('services.payu.key')
            ?: env('PAYU_KEY', '')
        ));
        $genericSalt = trim((string)(
            $dbSettings['payu_salt']
            ?? $dbSettings['salt']
            ?? config('services.payu.salt')
            ?: env('PAYU_SALT', '')
        ));

        // Filter placeholder strings cleanly so runtime Config overrides & valid keys always win
        $validProd = $this->isLiveProductionPair($prodKey, $prodSalt);
        $validGeneric = $this->isLiveProductionPair($genericKey, $genericSalt);

        if (!$validProd && $validGeneric) {
            $prodKey = $genericKey;
            $prodSalt = $genericSalt;
            $validProd = true;
        }

        $uatKey = trim((string)(
            $dbSettings['payu_uat_key']
            ?? config('services.payu.uat_key')
            ?: env('PAYU_UAT_KEY', '')
        ));
        $uatSalt = trim((string)(
            $dbSettings['payu_uat_salt']
            ?? config('services.payu.uat_salt')
            ?: env('PAYU_UAT_SALT', '')
        ));

        if ($uatKey === '' || $uatSalt === '') {
            if ($genericKey !== '' && $genericSalt !== '' && !$validGeneric) {
                $uatKey = $genericKey;
                $uatSalt = $genericSalt;
            } else {
                $uatKey = self::DEFAULT_UAT_KEY;
                $uatSalt = self::DEFAULT_UAT_SALT;
            }
        }

        $useProduction = match ($explicitMode) {
            'uat', 'test', 'sandbox', 'staging' => false,
            'prod', 'production', 'live'        => true,
            default                             => $validProd,
        };

        if ($useProduction) {
            $activeKey = $validProd ? $prodKey : ($validGeneric ? $genericKey : ($prodKey !== '' && !$this->isPlaceholderValue($prodKey) ? $prodKey : ''));
            $activeSalt = $validProd ? $prodSalt : ($validGeneric ? $genericSalt : ($prodSalt !== '' && !$this->isPlaceholderValue($prodSalt) ? $prodSalt : ''));

            return [
                'mode'               => 'production',
                'is_uat'             => false,
                'environment'        => '0', // PayU CheckoutPro '0' = Production / Live
                'key'                => $activeKey,
                'salt'               => $activeSalt,
                'credentials_ready'  => ($activeKey !== '' && $activeSalt !== ''),
                'checkout_url'       => 'https://secure.payu.in/_payment',
                'verify_url'         => 'https://info.payu.in/merchant/postservice.php?form=2',
            ];
        }

        return [
            'mode'               => 'uat',
            'is_uat'             => true,
            'environment'        => '1', // PayU CheckoutPro '1' = Test / UAT
            'key'                => $uatKey,
            'salt'               => $uatSalt,
            'credentials_ready'  => ($uatKey !== '' && $uatSalt !== ''),
            'checkout_url'       => 'https://test.payu.in/_payment',
            'verify_url'         => 'https://test.payu.in/merchant/postservice.php?form=2',
        ];
    }

    /**
     * Compute PayU forward payment hash:
     * sha512(key|txnid|amount|productinfo|firstname|email|udf1|udf2|udf3|udf4|udf5||||||SALT)
     */
    public function generatePaymentHash(array $params, ?string $salt = null): string
    {
        $cfg = $this->resolve();
        $key = (string)($params['key'] ?? $cfg['key']);
        $salt = $salt ?: $cfg['salt'];

        $txnid = (string)($params['txnid'] ?? '');
        $amount = (string)($params['amount'] ?? '');
        $productinfo = (string)($params['productinfo'] ?? '');
        $firstname = (string)($params['firstname'] ?? '');
        $email = (string)($params['email'] ?? '');
        $udf1 = (string)($params['udf1'] ?? '');
        $udf2 = (string)($params['udf2'] ?? '');
        $udf3 = (string)($params['udf3'] ?? '');
        $udf4 = (string)($params['udf4'] ?? '');
        $udf5 = (string)($params['udf5'] ?? '');

        $hashString = "{$key}|{$txnid}|{$amount}|{$productinfo}|{$firstname}|{$email}|{$udf1}|{$udf2}|{$udf3}|{$udf4}|{$udf5}||||||{$salt}";
        return hash('sha512', $hashString);
    }

    /**
     * Compute PayU hash for SDK callbacks or standard payment initiation using active salt.
     */
    public function computeSdkHash(array $input): array
    {
        $cfg = $this->resolve();
        $salt = $cfg['salt'];
        $key = $cfg['key'];

        $hashName = (string)($input['hashName'] ?? $input['hash_name'] ?? 'payment_hash');
        $hashString = (string)($input['hashString'] ?? $input['hash_string'] ?? '');
        $hashType = (string)($input['hashType'] ?? $input['hash_type'] ?? '');
        $postSalt = (string)($input['postSalt'] ?? $input['post_salt'] ?? '');

        if ($hashString !== '') {
            if ($hashType === 'V2' || strcasecmp($hashType, 'hashVersionV2') === 0) {
                $hash = base64_encode(hash_hmac('sha256', $hashString, $salt, true));
            } elseif ($hashName === 'mcpLookup') {
                $hash = hash_hmac('sha1', $hashString, $key);
            } else {
                $hash = hash('sha512', $hashString . $salt . $postSalt);
            }

            return [
                'hash'             => $hash,
                'hash_name'        => $hashName,
                'mode'             => $cfg['mode'],
                'payu_environment' => $cfg['environment'],
                'is_uat'           => $cfg['is_uat'],
            ];
        }

        // Standard checkout hash parameters fallback
        $hash = $this->generatePaymentHash($input, $salt);

        return [
            'hash'             => $hash,
            'hash_name'        => $hashName,
            'mode'             => $cfg['mode'],
            'payu_environment' => $cfg['environment'],
            'is_uat'           => $cfg['is_uat'],
        ];
    }

    /**
     * Verify PayU reverse hash (supports both standard & additionalCharges responses).
     */
    public function verifyReverseHash(array $params, ?string $salt = null): bool
    {
        $cfg = $this->resolve();
        $salt = $salt ?: $cfg['salt'];
        $key = (string)($params['key'] ?? $cfg['key']);

        $postedHash = strtolower(trim((string)($params['hash'] ?? '')));
        if ($postedHash === '' || $salt === '') {
            return false;
        }

        $status = (string)($params['status'] ?? '');
        $txnid = (string)($params['txnid'] ?? '');
        $amount = (string)($params['amount'] ?? '');
        $productinfo = (string)($params['productinfo'] ?? '');
        $firstname = (string)($params['firstname'] ?? '');
        $email = (string)($params['email'] ?? '');
        $udf1 = (string)($params['udf1'] ?? '');
        $udf2 = (string)($params['udf2'] ?? '');
        $udf3 = (string)($params['udf3'] ?? '');
        $udf4 = (string)($params['udf4'] ?? '');
        $udf5 = (string)($params['udf5'] ?? '');
        $additionalCharges = (string)($params['additionalCharges'] ?? $params['additional_charges'] ?? '');

        $baseReverse = "{$salt}|{$status}||||||{$udf5}|{$udf4}|{$udf3}|{$udf2}|{$udf1}|{$email}|{$firstname}|{$productinfo}|{$amount}|{$txnid}|{$key}";
        $expected = strtolower(hash('sha512', $additionalCharges !== '' ? "{$additionalCharges}|{$baseReverse}" : $baseReverse));

        return hash_equals($expected, $postedHash);
    }

    /**
     * Query PayU Server-to-Server verify_payment API to confirm authoritative live payment state.
     */
    public function verifyTransactionS2S(string $txnid): array
    {
        $cfg = $this->resolve();
        if (empty($cfg['key']) || empty($cfg['salt'])) {
            return ['verified' => false, 'status' => 'unconfigured', 'message' => 'PayU merchant key/salt not configured.'];
        }

        $command = 'verify_payment';
        $hash = strtolower(hash('sha512', "{$cfg['key']}|{$command}|{$txnid}|{$cfg['salt']}"));

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $cfg['verify_url'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'key'     => $cfg['key'],
                'command' => $command,
                'hash'    => $hash,
                'var1'    => $txnid,
            ]),
        ]);

        $response = curl_exec($ch);
        $err = curl_errno($ch) ? curl_error($ch) : null;
        curl_close($ch);

        if ($err) {
            return ['verified' => false, 'status' => 'error', 'message' => $err];
        }

        $decoded = is_string($response) ? json_decode($response, true) : null;
        $txnDetails = $decoded['transaction_details'][$txnid] ?? null;

        if (!is_array($txnDetails)) {
            return [
                'verified' => false,
                'status'   => 'unknown',
                'message'  => $decoded['msg'] ?? 'Transaction details unavailable from PayU.',
                'raw'      => $decoded,
            ];
        }

        $remoteStatus = strtolower((string)($txnDetails['status'] ?? ''));
        return [
            'verified'   => ($remoteStatus === 'success'),
            'status'     => $remoteStatus,
            'mihpayid'   => $txnDetails['mihpayid'] ?? null,
            'amount'     => $txnDetails['amt'] ?? ($txnDetails['transaction_amount'] ?? null),
            'mode'       => $txnDetails['mode'] ?? null,
            'raw'        => $txnDetails,
        ];
    }

    private function isPlaceholderValue(string $val): bool
    {
        $low = strtolower(trim($val));
        if ($low === '') {
            return true;
        }
        return str_contains($low, 'placeholder')
            || str_contains($low, 'replace-with')
            || str_contains($low, 'your_live')
            || str_contains($low, 'your-live');
    }

    private function isLiveProductionPair(string $key, string $salt): bool
    {
        if ($this->isPlaceholderValue($key) || $this->isPlaceholderValue($salt)) {
            return false;
        }
        if (in_array(strtolower($key), self::KNOWN_UAT_OR_PLACEHOLDER_KEYS, true)) {
            return false;
        }
        if (in_array(strtolower($salt), self::KNOWN_PLACEHOLDER_SALTS, true)) {
            return false;
        }
        return true;
    }

    private function loadDbProfileSettings(): array
    {
        $settings = [];
        try {
            if (Schema::hasTable('profiles')) {
                $settings = DB::table('profiles')
                    ->whereIn('attribute', [
                        'payu_mode',
                        'payu_prod_key',
                        'payu_prod_salt',
                        'payu_uat_key',
                        'payu_uat_salt',
                        'payu_key',
                        'payu_salt',
                        'key',
                        'salt',
                    ])
                    ->pluck('value', 'attribute')
                    ->mapWithKeys(fn ($val, $attr) => [strtolower((string)$attr) => $val])
                    ->toArray();
            }

            // Legacy compatibility: initial repo stored gateway key/salt in Admin table (usedin = 'gateway')
            if (Schema::hasTable('Admin') && (empty($settings['payu_key']) || empty($settings['payu_salt']))) {
                $legacy = DB::table('Admin')
                    ->where('usedin', 'gateway')
                    ->whereIn('attribute', ['key', 'salt', 'payu_key', 'payu_salt'])
                    ->pluck('value', 'attribute')
                    ->mapWithKeys(fn ($val, $attr) => [strtolower((string)$attr) => $val])
                    ->toArray();
                foreach ($legacy as $k => $v) {
                    if (!isset($settings[$k]) || $settings[$k] === '') {
                        $settings[$k] = $v;
                    }
                }
            }
        } catch (\Throwable $e) {
            return $settings;
        }

        return $settings;
    }
}
