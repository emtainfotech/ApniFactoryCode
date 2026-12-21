<?php

namespace App\Traits;

use App\Models\BankDetails;
use DB;
use Google\Client;
use App\Models\Customer;
trait WhatsappTraits
{
 
     public function verifyGST_trait($gst)
    {
        return app(\App\Services\GstVerificationService::class)->verify((string)$gst);
    }
    public static function formatWhatsappPhone(?string $mobile): string
    {
        $digits = preg_replace('/\D+/', '', (string)$mobile);
        if ($digits === '') {
            return '';
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }
        if (strlen($digits) === 10) {
            return '91' . $digits;
        }
        return $digits;
    }

    public static function resolveWhatsappConfig(): array
    {
        $db = [];
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('profiles')) {
                $db = DB::table('profiles')
                    ->whereIn('attribute', [
                        'whatsapp_enabled',
                        'whatsapp_phone_number_id',
                        'whatsapp_access_token',
                        'whatsapp_api_version',
                        'whatsapp_otp_template',
                        'whatsapp_otp_lang',
                        'whatsapp_otp_has_button',
                        'whatsapp_order_status_template',
                        'whatsapp_order_status_lang',
                        'whatsapp_order_placed_template',
                        'whatsapp_order_placed_lang',
                        'whatsapp_order_received_template',
                        'whatsapp_order_received_lang',
                        'whatsapp_invoice_template',
                        'whatsapp_invoice_lang',
                        'whatsapp_welcome_template',
                        'whatsapp_welcome_lang',
                    ])
                    ->pluck('value', 'attribute')
                    ->mapWithKeys(fn ($v, $k) => [strtolower((string)$k) => $v])
                    ->toArray();
            }
        } catch (\Throwable $e) {
            $db = [];
        }

        $pick = function (string $dbKey, string $cfgKey, $default = null) use ($db) {
            if (isset($db[$dbKey]) && trim((string)$db[$dbKey]) !== '') {
                return $db[$dbKey];
            }
            $val = config("services.whatsapp.{$cfgKey}");
            if ($val !== null && $val !== '') {
                return $val;
            }
            return $default;
        };

        $token = trim((string)$pick('whatsapp_access_token', 'access_token', ''));
        if (str_contains(strtolower($token), 'replace-with') || str_contains(strtolower($token), 'placeholder')) {
            $token = '';
        }

        return [
            'enabled'                 => filter_var($pick('whatsapp_enabled', 'enabled', true), FILTER_VALIDATE_BOOLEAN),
            'phone_number_id'         => trim((string)$pick('whatsapp_phone_number_id', 'phone_number_id', '')),
            'access_token'            => $token,
            'api_version'             => trim((string)$pick('whatsapp_api_version', 'api_version', 'v22.0')),
            'otp_template'            => trim((string)$pick('whatsapp_otp_template', 'otp_template', 'app_otp_verification')),
            'otp_language'            => trim((string)$pick('whatsapp_otp_lang', 'otp_language', 'en')),
            'otp_has_button'          => filter_var($pick('whatsapp_otp_has_button', 'otp_has_button', true), FILTER_VALIDATE_BOOLEAN),
            'order_status_template'   => trim((string)$pick('whatsapp_order_status_template', 'order_status_template', 'order_status')),
            'order_status_language'   => trim((string)$pick('whatsapp_order_status_lang', 'order_status_language', 'en')),
            'order_placed_template'   => trim((string)$pick('whatsapp_order_placed_template', 'order_placed_template', 'order_confirm')),
            'order_placed_language'   => trim((string)$pick('whatsapp_order_placed_lang', 'order_placed_language', 'en')),
            'order_received_template' => trim((string)$pick('whatsapp_order_received_template', 'order_received_template', 'order_received')),
            'order_received_language' => trim((string)$pick('whatsapp_order_received_lang', 'order_received_language', 'en_US')),
            'invoice_template'        => trim((string)$pick('whatsapp_invoice_template', 'invoice_template', 'invoice_uploaded_seller')),
            'invoice_language'        => trim((string)$pick('whatsapp_invoice_lang', 'invoice_language', 'en_US')),
            'welcome_template'        => trim((string)$pick('whatsapp_welcome_template', 'welcome_template', '')),
            'welcome_language'        => trim((string)$pick('whatsapp_welcome_lang', 'welcome_language', 'en')),
        ];
    }

    public static function sendWhatsappTextMessage(string $mobile, string $bodyText, string $actionTag = 'whatsapp_text'): array
    {
        $to = static::formatWhatsappPhone($mobile);
        if ($to === '' || trim($bodyText) === '') {
            return ['sent' => false, 'http_code' => 0, 'error' => 'Missing phone number or message body', 'body' => null, 'response' => null];
        }

        $payload = json_encode([
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $to,
            'type'              => 'text',
            'text'              => [
                'preview_url' => false,
                'body'        => trim($bodyText),
            ],
        ]);

        return static::dispatchWhatsappGraphRequest($payload, $actionTag);
    }

    public static function sendWhatsappTemplate(
        string $mobile,
        string $templateName,
        string $languageCode = 'en',
        array $components = [],
        string $actionTag = 'whatsapp_template'
    ): array {
        $to = static::formatWhatsappPhone($mobile);
        if ($to === '' || $templateName === '') {
            return ['sent' => false, 'http_code' => 0, 'error' => 'Missing phone number or template name', 'body' => null, 'response' => null];
        }

        $payload = json_encode([
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $to,
            'type'              => 'template',
            'template'          => [
                'name'       => $templateName,
                'language'   => ['code' => $languageCode],
                'components' => $components,
            ],
        ]);

        return static::dispatchWhatsappGraphRequest($payload, $actionTag);
    }

    /**
     * Catalog of built-in WhatsApp template actions used across the app, seller panel & admin panel.
     */
    public static function getDefaultTemplateCatalog(): array
    {
        $cfg = static::resolveWhatsappConfig();
        return [
            'otp_whatsapp' => [
                'actionon'   => 'otp_whatsapp',
                'template'   => $cfg['otp_template'],
                'language'   => $cfg['otp_language'],
                'variables'  => 'otp',
                'label'      => 'Mobile / Login / Profile OTP Verification',
            ],
            'order_placed' => [
                'actionon'   => 'order_placed',
                'template'   => $cfg['order_status_template'],
                'language'   => $cfg['order_status_language'],
                'variables'  => 'orderno,status,date,note',
                'label'      => 'Order Confirmation to Buyer',
            ],
            'order_status' => [
                'actionon'   => 'order_status',
                'template'   => $cfg['order_status_template'],
                'language'   => $cfg['order_status_language'],
                'variables'  => 'orderno,status,date,note',
                'label'      => 'Order Status Update to Buyer',
            ],
            'order_received' => [
                'actionon'   => 'order_received',
                'template'   => $cfg['order_received_template'],
                'language'   => $cfg['order_received_language'],
                'variables'  => 'name,orderno',
                'label'      => 'New Order Alert to Seller',
            ],
            'invoice_uploaded_seller' => [
                'actionon'   => 'invoice_uploaded_seller',
                'template'   => $cfg['invoice_template'],
                'language'   => $cfg['invoice_language'],
                'variables'  => 'sellername,invoice_no,order_no',
                'label'      => 'Invoice Uploaded Alert to Seller',
            ],
            'welcome_registration' => [
                'actionon'   => 'welcome_registration',
                'template'   => $cfg['welcome_template'] ?: 'welcome_apnifactory',
                'language'   => $cfg['welcome_language'],
                'variables'  => 'name',
                'label'      => 'Welcome Message on Registration',
            ],
        ];
    }

    /**
     * Resolve template name & metadata dynamically from `whatsappmsgs` table first, falling back to config/.env.
     */
    public static function resolveDynamicTemplate(
        string $actionon,
        string $fallbackTemplate = '',
        string $fallbackLanguage = 'en'
    ): array {
        $template = $fallbackTemplate;
        $language = $fallbackLanguage ?: 'en';
        $variables = [];
        $templateId = '';

        try {
            $row = DB::table('whatsappmsgs')->where('actionon', $actionon)->first();
            if ($row) {
                if (!empty($row->template)) {
                    $template = trim((string)$row->template);
                }
                if (!empty($row->templateid)) {
                    $tid = trim((string)$row->templateid);
                    $templateId = $tid;
                    // Support storing a Meta language code (e.g. "en", "en_US", "hi") in templateid if needed
                    if (preg_match('/^[a-z]{2}(_[A-Z]{2})?$/', $tid)) {
                        $language = $tid;
                    }
                }
                if (!empty($row->variables)) {
                    $rawVars = trim((string)$row->variables);
                    $decoded = json_decode($rawVars, true);
                    if (is_array($decoded)) {
                        if (!empty($decoded['language'])) {
                            $language = trim((string)$decoded['language']);
                        }
                        $varsList = $decoded['params'] ?? $decoded['variables'] ?? $decoded;
                        if (is_array($varsList)) {
                            $variables = array_values(array_filter(array_map('strval', $varsList), fn($v) => $v !== $language));
                        }
                    } else {
                        $variables = array_values(array_filter(array_map('trim', explode(',', $rawVars))));
                    }
                }
            }
        } catch (\Throwable $e) {
            // DB may not be available in unit tests or offline CLI contexts; fall back cleanly.
        }

        return [
            'actionon'    => $actionon,
            'template'    => $template,
            'templateid'  => $templateId,
            'language'    => $language,
            'variables'   => $variables,
        ];
    }

    /**
     * Send any Meta WhatsApp template resolved via `actionon` (DB -> .env fallback) or explicit template name.
     */
    public static function sendTemplateByAction(
        string $mobile,
        string $actionon,
        array $bodyParams = [],
        array $headerParams = [],
        array $buttonParams = [],
        ?string $explicitTemplate = null,
        ?string $explicitLanguage = null
    ): array {
        $catalog = static::getDefaultTemplateCatalog();
        $default = $catalog[$actionon] ?? ['template' => $actionon, 'language' => 'en'];
        $resolved = static::resolveDynamicTemplate(
            $actionon,
            $explicitTemplate ?: (string)($default['template'] ?? $actionon),
            $explicitLanguage ?: (string)($default['language'] ?? 'en')
        );

        $templateName = $explicitTemplate ?: $resolved['template'];
        $languageCode = $explicitLanguage ?: $resolved['language'];

        $components = [];
        $formatParams = static function (array $items, array $varNames = []): array {
            $out = [];
            $i = 0;
            foreach ($items as $key => $value) {
                if (is_array($value) && isset($value['type'])) {
                    $out[] = $value;
                    $i++;
                    continue;
                }
                $param = ['type' => 'text', 'text' => (string)$value];
                if (is_string($key) && $key !== '' && !is_numeric($key)) {
                    $param['parameter_name'] = $key;
                } elseif (!empty($varNames[$i])) {
                    $param['parameter_name'] = $varNames[$i];
                }
                $out[] = $param;
                $i++;
            }
            return $out;
        };

        if (!empty($headerParams)) {
            $components[] = [
                'type'       => 'header',
                'parameters' => $formatParams($headerParams),
            ];
        }
        if (!empty($bodyParams)) {
            $components[] = [
                'type'       => 'body',
                'parameters' => $formatParams($bodyParams, $resolved['variables']),
            ];
        }
        if (!empty($buttonParams)) {
            $components[] = [
                'type'       => 'button',
                'sub_type'   => 'url',
                'index'      => '0',
                'parameters' => $formatParams($buttonParams),
            ];
        }

        return static::sendWhatsappTemplate(
            $mobile,
            $templateName,
            $languageCode,
            $components,
            $actionon ?: 'whatsapp_template'
        );
    }

    public function sendwhatsappmsg($mobile, $actionon, $extra)
    {
        $phone = static::formatWhatsappPhone($mobile);
        if ($phone === '') {
            return false;
        }

        if ($actionon === 'ordertransection_success' || $actionon === 'order_placed') {
            $orderNo = is_array($extra) ? (string)($extra[0] ?? '') : (string)$extra;
            return static::sendtobuyerthatorderstatuschangedororderplaced(
                $phone,
                'Order Placed',
                $orderNo,
                'Your order has been placed successfully. Thank you for shopping with Apni Factory.'
            );
        }

        if ($actionon === 'ordertransection_failed') {
            $orderNo = is_array($extra) ? (string)($extra[0] ?? '') : (string)$extra;
            return static::sendtobuyerthatorderstatuschangedororderplaced(
                $phone,
                'Payment Failed',
                $orderNo,
                'Your payment could not be completed. Please retry from Order History.'
            );
        }

        if ($actionon === 'order_received') {
            $orderNo = is_array($extra) ? (string)($extra[0] ?? '') : (string)$extra;
            $sellerName = is_array($extra) ? (string)($extra[1] ?? 'Seller') : 'Seller';
            return static::sendtosellerthatorderreceived($phone, $orderNo, $sellerName);
        }

        if ($actionon === 'trackingdetail_updated') {
            $orderNo = is_array($extra) ? (string)($extra[0] ?? '') : (string)$extra;
            return static::sendtobuyerthatorderstatuschangedororderplaced(
                $phone,
                'Dispatched',
                $orderNo,
                'Dispatch and transporter LR details have been updated.'
            );
        }

        if ($actionon === 'order_rejected') {
            $orderNo = is_array($extra) ? (string)($extra[0] ?? '') : (string)$extra;
            return static::sendtobuyerthatorderstatuschangedororderplaced(
                $phone,
                'Rejected',
                $orderNo,
                'Order was declined by seller. Refund / alternative options are available in app.'
            );
        }

        if ($actionon === 'order_status_changed' || $actionon === 'order_status') {
            $orderNo = is_array($extra) ? (string)($extra[0] ?? '') : (string)$extra;
            $status = is_array($extra) ? (string)($extra[1] ?? 'Updated') : 'Updated';
            $note = is_array($extra) ? (string)($extra[3] ?? 'Order status updated') : 'Order status updated';
            return static::sendtobuyerthatorderstatuschangedororderplaced($phone, $status, $orderNo, $note);
        }

        return false;
    }

    public function sendwhatsappmsg_facebookapi($mobile, $templatename, $extra)
    {
        if (is_array($extra) && count($extra) >= 2 && ($templatename === 'order_status' || $templatename === 'order_status_changed')) {
            return static::sendtobuyerthatorderstatuschangedororderplaced(
                (string)$mobile,
                (string)($extra[1] ?? 'Processing'),
                (string)($extra[0] ?? ''),
                (string)($extra[3] ?? 'Status updated')
            );
        }
        return false;
    }

    protected static function dispatchWhatsappGraphRequest(string $payload, string $actionTag = 'whatsapp_graph'): array
    {
        $cfg = static::resolveWhatsappConfig();
        if (empty($cfg['enabled'])) {
            return ['sent' => false, 'http_code' => 0, 'error' => 'WhatsApp integration is disabled.', 'body' => null, 'response' => null];
        }

        $token = $cfg['access_token'];
        $phoneNumberId = $cfg['phone_number_id'];
        if ($token === '' || $phoneNumberId === '') {
            \Illuminate\Support\Facades\Log::info('WhatsApp Meta API skipped (credentials not configured)', ['tag' => $actionTag]);
            return ['sent' => false, 'http_code' => 0, 'error' => 'WhatsApp credentials not configured in .env or Apnifactory Profile', 'body' => null, 'response' => null];
        }

        $version = $cfg['api_version'] ?: 'v22.0';
        $url = "https://graph.facebook.com/{$version}/{$phoneNumberId}/messages";

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST  => 'POST',
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
        ]);
        $response = curl_exec($curl);
        $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_errno($curl) ? curl_error($curl) : null;
        curl_close($curl);

        if ($curlError) {
            \Illuminate\Support\Facades\Log::warning('WhatsApp Meta cURL error', ['tag' => $actionTag, 'error' => $curlError]);
            static::logWhatsappAttempt($actionTag, $payload, $curlError);
            return ['sent' => false, 'http_code' => $httpCode, 'error' => $curlError, 'body' => null, 'response' => null];
        }

        $decoded = is_string($response) ? json_decode($response, true) : null;
        $sent = ($httpCode >= 200 && $httpCode < 300) && empty($decoded['error']);
        static::logWhatsappAttempt($actionTag, $payload, (string)$response);

        if (!$sent) {
            \Illuminate\Support\Facades\Log::warning('WhatsApp Meta API rejected request', [
                'tag'       => $actionTag,
                'http_code' => $httpCode,
                'response'  => $decoded ?? $response,
            ]);
        }

        return [
            'sent'      => $sent,
            'http_code' => $httpCode,
            'error'     => $sent ? null : ($decoded['error']['message'] ?? 'Meta API error'),
            'body'      => is_array($decoded) ? $decoded : null,
            'response'  => is_string($response) ? $response : null,
        ];
    }

    protected static function logWhatsappAttempt(string $actionTag, string $requestPayload, string $responsePayload): void
    {
        $timestamp = now()->toDateTimeString();
        $actionLabel = 'whatsapp:' . $actionTag;

        try {
            $logPath = storage_path('logs/api_delivery.jsonl');
            $entry = json_encode([
                'actionon' => $actionLabel,
                'request'  => $requestPayload,
                'response' => $responsePayload,
                'updateon' => $timestamp,
            ], JSON_UNESCAPED_UNICODE);
            if ($entry !== false) {
                @file_put_contents($logPath, $entry . PHP_EOL, FILE_APPEND | LOCK_EX);
            }
        } catch (\Throwable $e) {
            // Non-blocking file log
        }

        try {
            if (
                \Illuminate\Support\Facades\Schema::hasTable('logsofpages')
                && \Illuminate\Support\Facades\Schema::hasColumn('logsofpages', 'actionon')
            ) {
                DB::table('logsofpages')->insert([
                    'actionon' => $actionLabel,
                    'request'  => $requestPayload,
                    'response' => $responsePayload,
                    'updateon' => $timestamp,
                ]);
            }
        } catch (\Throwable $e) {
            // Non-blocking audit log
        }
    }   
    
    public function sendnotification($token,$actionon,$screenid)
    {
        if($actionon=='order_transectionsuccess'){
            $title = 'Order Placed Successfully';
            $screendataid = $screenid;
            $mobilescreen = 'orderdetail';
            $body = 'Your order #' . $screenid . ' has been placed successfully. Tap to view your order details.';
            $this->sendnotificationfcm($token,$title,$body,$mobilescreen,$screendataid);
        }
        if($actionon=='order_transectionfailed'){
            $title = 'Payment Failed';
            $screendataid = '';
            $mobilescreen = '';
            $body = 'Payment for order #' . $screenid . ' was not completed. Please retry payment from your cart.';
            $this->sendnotificationfcm($token,$title,$body,$mobilescreen,$screendataid);
        }
        
        if($actionon=='order_statuschanged'){
            $title = 'Order Status Updated';
            $screendataid = '';
            $mobilescreen = '';
            $body = 'The status of your order #' . $screenid . ' has been updated.';
            $this->sendnotificationfcm($token,$title,$body,$mobilescreen,$screendataid);
        }
        
    }
    
     public function sendnotification_onmultipledevice($actionon,$screenid)
    {
        $notificationService = app(\App\Services\NotificationService::class);

        if ($actionon === 'newcoupon') {
            $coupon = \App\Models\Coupon::find($screenid);
            $code = $coupon?->code ? " ({$coupon->code})" : '';
            $title = 'New Coupon Launched!';
            $body = "New Coupon{$code} is now live! Tap to apply offers on your factory order.";
            $targetUrl = url('/app?' . http_build_query(['screen' => 'coupon', 'screenid' => (string) $screenid]));

            return $notificationService->broadcastCustomPush(
                $title,
                $body,
                null,
                'coupon',
                (string) $screenid,
                'all_customers',
                null,
                false,
                [
                    'type'       => 'new_coupon',
                    'deep_link'  => $targetUrl,
                    'target_url' => $targetUrl,
                ]
            );
        }

        if ($actionon === 'brandregistred') {
            $brand = \App\Models\Brand::find($screenid);
            if ($brand) {
                return $notificationService->sendBrandRegisteredNotification($brand);
            }

            $title = 'New Brand Registered!';
            $body = 'A new verified brand is now registered on Apni Factory. Tap to explore factory products.';
            $targetUrl = url('/app?' . http_build_query(['screen' => 'branddetail', 'screenid' => (string) $screenid]));

            return $notificationService->broadcastCustomPush(
                $title,
                $body,
                null,
                'branddetail',
                (string) $screenid,
                'all_customers',
                null,
                false,
                [
                    'type'       => 'brand_registered',
                    'deep_link'  => $targetUrl,
                    'target_url' => $targetUrl,
                ]
            );
        }
    }
    public function sendnotificationfcm($token,$title,$body,$mobilescreen,$screendataid) {
    // Path to your downloaded JSON service account file
    $serviceAccountPath = storage_path('app/keysfirebase.json');  // Adjust path if needed

    // Your Firebase Project ID (from Firebase Console)
    $projectId = 'apni-factory';  // e.g., 'my-app-12345'

    try {
        // Initialize Google Client with the JSON credentials
        $client = new Client();
        $client->setAuthConfig($serviceAccountPath);
        $client->addScope('https://www.googleapis.com/auth/firebase.messaging');

        // Fetch access token
        $client->fetchAccessTokenWithAssertion();
        $accessToken = $client->getAccessToken()['access_token'];

        // Device token of the Android phone
        $deviceToken = $token; // Replace with actual token

$data = [
    'message' => [
        'token' => $deviceToken,
        'notification' => [
            'title' => $title,
            'body' => $body,
        ],
        'android' => [
            'priority' => 'high', // Set priority to high
            'notification' => [
                'channel_id' => 'high_importance_channel',
                'icon' => 'ic_launcher',
                'sound' => 'default',
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK', // Required for some background clicks
            ]
        ],
        // Adding data block helps onMessage identify the payload easily
        'data' => [
            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
            'status' => 'done',
            'screen'=>$mobilescreen,
            'screenid'=>$screendataid
        ],
    ]
];
        // FCM v1 API URL
        $url = 'https://fcm.googleapis.com/v1/projects/' . $projectId . '/messages:send';

        // Initialize cURL
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

        // Execute the request
        $response = curl_exec($ch);

        // Check for errors
        if (curl_errno($ch)) {
            // echo 'cURL Error: ' . curl_error($ch);
             $attibuteary = array(
                             "actionon"=> 'sendnotificationfcm', 
                             "request"=>json_encode($data), 
                             "response"=>json_encode($ch), 
                             "updateon"=>now()
                            );
            DB::table("logsofpages")->insert($attibuteary); 
        } else {
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            // echo 'HTTP Code: ' . $httpCode . PHP_EOL;
            // echo 'FCM Response: ' . $response;
            // echo 'cURL Error: ' . curl_error($ch);
            $custid = Customer::where("firebaseid",$deviceToken)
                ->orWhere("fcm_token",$deviceToken)
                ->orWhere("deviceid",$deviceToken)
                ->first();
            if ($custid) {
                $savenotification = [
                    "customer_id" => $custid->id,
                    "user_id"     => null,
                    "title"       => $title,
                    "msg"         => $body,
                    "body"        => $body,
                    "type"        => "customer",
                    "screen"      => $mobilescreen ?: null,
                    "screenid"    => (string) ($screendataid ?? ''),
                    "deep_link"   => $mobilescreen ? url('/app?' . http_build_query(['screen' => $mobilescreen, 'screenid' => (string) ($screendataid ?? '')])) : null,
                    "msgread"     => 0,
                    "created_at"  => now(),
                    "updated_at"  => now(),
                ];
                DB::table("notifications")->insert($savenotification);
            } 
              if($httpCode!=200){
                $attibuteary = array(
                                 "actionon"=>'sendnotificationfcm', 
                                 "request"=>json_encode($data), 
                                 "response"=>json_encode($response), 
                                 "updateon"=>now()
                            );
            DB::table("logsofpages")->insert($attibuteary); 
            }
            return true;
            
        }
        // Close cURL
        curl_close($ch);

    } catch (Exception $e) {
        // Catch and display any errors
        echo 'Error: ' . $e->getMessage() . PHP_EOL;
    }
}
    public function sendnotificationfcm_multipledevices($title,$body,$mobilescreen,$screendataid) {
    // Path to your downloaded JSON service account file
    $serviceAccountPath = storage_path('app/keysfirebase.json');  // Adjust path if needed

    // Your Firebase Project ID (from Firebase Console)
    $projectId = 'apni-factory';  // e.g., 'my-app-12345'

    try {
        // Initialize Google Client with the JSON credentials
        $client = new Client();
        $client->setAuthConfig($serviceAccountPath);
        $client->addScope('https://www.googleapis.com/auth/firebase.messaging');

        // Fetch access token
        $client->fetchAccessTokenWithAssertion();
        $accessToken = $client->getAccessToken()['access_token'];
        $alltoken = Customer::where("firebaseid","!=","")->select("firebaseid")->get();
        foreach($alltoken as $tok){ 
        // Device token of the Android phone
        $deviceToken = $tok->firebaseid; // Replace with actual token
        $data = [
            'message' => [
                'token' => $tok->firebaseid,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'android' => [
                    'priority' => 'high', // Set priority to high
                    'notification' => [
                        'channel_id' => 'high_importance_channel',
                        'icon' => 'ic_launcher',
                        'sound' => 'default',
                        'click_action' => 'FLUTTER_NOTIFICATION_CLICK', // Required for some background clicks
                    ]
                ],
                // Adding data block helps onMessage identify the payload easily
                'data' => [
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                    'status' => 'done',
                    'screen'=>(string)$mobilescreen,
                    'screenid'=>(string)$screendataid
                ],
            ]
        ];
        // FCM v1 API URL
        $url = 'https://fcm.googleapis.com/v1/projects/' . $projectId . '/messages:send';
        // Initialize cURL
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        // Execute the request
        $response = curl_exec($ch);
        // Check for errors
        if (curl_errno($ch)) {
            // echo 'cURL Error: ' . curl_error($ch);
             $attibuteary = array(
                                 "actionon"=>'sendnotificationfcm', 
                                 "request"=>json_encode($data), 
                                 "response"=>json_encode($response), 
                                 "updateon"=>now()
                            );
            DB::table("logsofpages")->insert($attibuteary); 
        } else {
            $custid = Customer::where("firebaseid",$deviceToken)->first();
            $savenotification = array("customer_id"=>$custid->id,"title"=>$title,"body"=>$body,"msgread"=>0);
          $rt =  DB::table("notifications")->insert($savenotification); 
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            // echo 'HTTP Code: ' . $httpCode . PHP_EOL;
            // echo 'FCM Response: ' . $response;
            if($httpCode!=200){
                $attibuteary = array(
                                 "actionon"=>'sendnotificationfcm', 
                                 "request"=>json_encode($data), 
                                 "response"=>json_encode($response), 
                                 "updateon"=>now()
                            );
            DB::table("logsofpages")->insert($attibuteary); 
            }
            
        }
        // Close cURL
        }
        curl_close($ch);
            return true;
    } catch (Exception $e) {
        // Catch and display any errors
        echo 'Error: ' . $e->getMessage() . PHP_EOL;
    }
    
// dd($queries);
}
    public static function resolveMailConfig(): array
    {
        $db = [];
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('profiles')) {
                $db = DB::table('profiles')
                    ->whereIn('attribute', [
                        'mail_host',
                        'mail_port',
                        'mail_encryption',
                        'mail_username',
                        'mail_password',
                        'mail_from_address',
                        'mail_from_name',
                    ])
                    ->pluck('value', 'attribute')
                    ->mapWithKeys(fn ($v, $k) => [strtolower((string)$k) => trim((string)$v)])
                    ->toArray();
            }
        } catch (\Throwable $e) {
            $db = [];
        }

        $pick = function (string $dbKey, string $cfgKey, string $default = '') use ($db): string {
            if (!empty($db[$dbKey])) {
                return $db[$dbKey];
            }
            $val = (string)config($cfgKey, '');
            return trim($val) !== '' ? trim($val) : $default;
        };

        $host = $pick('mail_host', 'mail.mailers.smtp.host', 'smtp.hostinger.com');
        $port = (int)($pick('mail_port', 'mail.mailers.smtp.port', '465') ?: 465);
        $enc = $pick('mail_encryption', 'mail.mailers.smtp.encryption', 'ssl');
        $username = $pick('mail_username', 'mail.mailers.smtp.username', '');
        $password = $pick('mail_password', 'mail.mailers.smtp.password', '');
        $fromAddress = $pick('mail_from_address', 'mail.from.address', $username);
        $fromName = $pick('mail_from_name', 'mail.from.name', config('app.name', 'ApniFactory'));

        $hasDbOverride = !empty($db['mail_host'])
            || !empty($db['mail_port'])
            || !empty($db['mail_encryption'])
            || !empty($db['mail_username'])
            || !empty($db['mail_password'])
            || !empty($db['mail_from_address']);

        $isPlaceholder = $username === ''
            || $password === ''
            || str_contains(strtolower($username), 'your-gmail')
            || str_contains(strtolower($username), 'your-email')
            || str_contains(strtolower($password), 'your-16-char')
            || str_contains(strtolower($password), 'your-hostinger')
            || str_contains(strtolower($password), 'replace-with');

        return [
            'mailer'          => (string)config('mail.default', 'smtp'),
            'host'            => $host,
            'port'            => $port,
            'encryption'      => $enc,
            'username'        => $username,
            'password'        => $password,
            'from_address'    => $fromAddress,
            'from_name'       => $fromName,
            'has_db_override' => $hasDbOverride,
            'ready'           => (string)config('mail.default', 'smtp') !== 'smtp' || !$isPlaceholder,
        ];
    }

    public function sendemailfromapnifactory($email, $message, array $attachments = [])
    {
        $subject = is_array($message) ? (string)($message[0] ?? 'Verification Code From ApniFactory') : 'Verification Code From ApniFactory';
        $htmlBody = is_array($message) ? (string)($message[1] ?? '') : (string)$message;

        $mailCfg = static::resolveMailConfig();
        $mailer = $mailCfg['mailer'];

        try {
            if ($mailer === 'smtp' && $mailCfg['has_db_override']) {
                config([
                    'mail.mailers.smtp.host'       => $mailCfg['host'],
                    'mail.mailers.smtp.port'       => $mailCfg['port'],
                    'mail.mailers.smtp.encryption' => $mailCfg['encryption'],
                    'mail.mailers.smtp.username'   => $mailCfg['username'],
                    'mail.mailers.smtp.password'   => $mailCfg['password'],
                    'mail.from.address'            => $mailCfg['from_address'],
                    'mail.from.name'               => $mailCfg['from_name'],
                ]);
                \Illuminate\Support\Facades\Mail::purge('smtp');
            }

            if ($mailer !== 'smtp' || $mailCfg['ready']) {
                \Illuminate\Support\Facades\Mail::html($htmlBody, function ($mail) use ($email, $subject, $attachments) {
                    $mail->to($email)->subject($subject);
                    foreach ($attachments as $att) {
                        if (!empty($att['data']) && !empty($att['name'])) {
                            $mail->attachData(
                                $att['data'],
                                $att['name'],
                                ['mime' => $att['mime'] ?? 'application/pdf']
                            );
                        }
                    }
                });
                return true;
            }

            \Illuminate\Support\Facades\Log::warning("Email delivery skipped/simulated for {$email}: SMTP credentials are not configured.", [
                'subject' => $subject,
            ]);
            return 'SMTP credentials are missing or still set to placeholders.';
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Mailer Error ({$email}): " . $e->getMessage());
            return $e->getMessage();
        }
    }
    public function sendotponwhatsapp($mobile, $otp): array
    {
        $cfg = static::resolveWhatsappConfig();
        $resolved = static::resolveDynamicTemplate('otp_whatsapp', $cfg['otp_template'], $cfg['otp_language']);
        $otpStr = (string)$otp;
        $components = [
            [
                'type'       => 'body',
                'parameters' => [
                    ['type' => 'text', 'text' => $otpStr],
                ],
            ],
        ];
        if (!empty($cfg['otp_has_button'])) {
            $components[] = [
                'type'       => 'button',
                'sub_type'   => 'url',
                'index'      => '0',
                'parameters' => [
                    ['type' => 'text', 'text' => $otpStr],
                ],
            ];
        }

        return static::sendWhatsappTemplate(
            (string)$mobile,
            $resolved['template'],
            $resolved['language'],
            $components,
            'otp_whatsapp'
        );
    }

    public static function sendWelcomeRegistrationWhatsapp(string $mobile, string $name): bool
    {
        $cfg = static::resolveWhatsappConfig();
        $resolved = static::resolveDynamicTemplate('welcome_registration', $cfg['welcome_template'], $cfg['welcome_language']);
        if (empty($resolved['template'])) {
            return false;
        }

        $res = static::sendWhatsappTemplate(
            $mobile,
            $resolved['template'],
            $resolved['language'],
            [
                [
                    'type'       => 'body',
                    'parameters' => [
                        ['type' => 'text', 'text' => $name ?: 'Customer'],
                    ],
                ],
            ],
            'welcome_registration'
        );
        return (bool)$res['sent'];
    }

    public static function sendtobuyerthatorderstatuschangedororderplaced($phone, $status, $orderNo, $note): bool
    {
        $cfg = static::resolveWhatsappConfig();
        $resolved = static::resolveDynamicTemplate('order_status', $cfg['order_status_template'], $cfg['order_status_language']);
        $currentDate = date('M j, Y');
        $status = !empty($status) ? $status : 'Processing';
        $note = !empty($note) ? $note : 'Thank you for shopping with us.';

        $res = static::sendWhatsappTemplate(
            (string)$phone,
            $resolved['template'],
            $resolved['language'],
            [
                [
                    'type'       => 'header',
                    'parameters' => [
                        ['type' => 'text', 'parameter_name' => 'orderno', 'text' => (string)$orderNo],
                    ],
                ],
                [
                    'type'       => 'body',
                    'parameters' => [
                        ['type' => 'text', 'parameter_name' => 'orderno', 'text' => (string)$orderNo],
                        ['type' => 'text', 'parameter_name' => 'status', 'text' => (string)$status],
                        ['type' => 'text', 'parameter_name' => 'date', 'text' => (string)$currentDate],
                        ['type' => 'text', 'parameter_name' => 'note', 'text' => (string)$note],
                    ],
                ],
            ],
            'order_status'
        );
        return (bool)$res['sent'];
    }

    public static function sendtosellerthatorderreceived($phone, $orderNo, $sellername): bool
    {
        $cfg = static::resolveWhatsappConfig();
        $resolved = static::resolveDynamicTemplate('order_received', $cfg['order_received_template'], $cfg['order_received_language']);
        $res = static::sendWhatsappTemplate(
            (string)$phone,
            $resolved['template'],
            $resolved['language'],
            [
                [
                    'type'       => 'header',
                    'parameters' => [
                        ['type' => 'text', 'parameter_name' => 'orderno', 'text' => (string)$orderNo],
                    ],
                ],
                [
                    'type'       => 'body',
                    'parameters' => [
                        ['type' => 'text', 'parameter_name' => 'name', 'text' => (string)$sellername],
                        ['type' => 'text', 'parameter_name' => 'orderno', 'text' => (string)$orderNo],
                    ],
                ],
            ],
            'order_received'
        );
        return (bool)$res['sent'];
    }

    public static function orderinvoiceuploadmsgtoseller($phone, $sellername, $order_no, $invoice_no): bool
    {
        $cfg = static::resolveWhatsappConfig();
        $resolved = static::resolveDynamicTemplate('invoice_uploaded_seller', $cfg['invoice_template'], $cfg['invoice_language']);
        $res = static::sendWhatsappTemplate(
            (string)$phone,
            $resolved['template'],
            $resolved['language'],
            [
                [
                    'type'       => 'body',
                    'parameters' => [
                        ['type' => 'text', 'parameter_name' => 'sellername', 'text' => (string)$sellername],
                        ['type' => 'text', 'parameter_name' => 'invoice_no', 'text' => (string)$invoice_no],
                        ['type' => 'text', 'parameter_name' => 'order_no', 'text' => (string)$order_no],
                    ],
                ],
            ],
            'invoice_uploaded_seller'
        );
        return (bool)$res['sent'];
    }

    public static function sendCreditNoteWhatsappToSeller(string $phone, string $sellerName, string $orderNo, float $creditAmount): bool
    {
        $formatted = number_format($creditAmount, 2);
        $msg = "Hello {$sellerName},\nA Credit Note of ₹{$formatted} for Order #{$orderNo} has been generated and credited to your ApniFactory Wallet.\n\nPlease check Credit Notes in your Seller Panel.";
        $res = static::sendWhatsappTextMessage($phone, $msg, 'credit_note_generated');
        return (bool)($res['sent'] ?? false);
    }

    public static function sendBrandApprovalWhatsappToSeller(string $phone, string $sellerName, string $brandName, string $status): bool
    {
        $msg = "Hello {$sellerName},\nYour brand \"{$brandName}\" status has been updated to: {$status} by ApniFactory Admin.";
        $res = static::sendWhatsappTextMessage($phone, $msg, 'brand_status_update');
        return (bool)($res['sent'] ?? false);
    }

    public static function sendCompanyStatusWhatsappToSeller(string $phone, string $companyName, bool $isActive): bool
    {
        $state = $isActive ? 'Activated' : 'Deactivated';
        $msg = "Hello {$companyName},\nYour seller account on ApniFactory has been {$state} by Admin.";
        $res = static::sendWhatsappTextMessage($phone, $msg, 'company_status_update');
        return (bool)($res['sent'] ?? false);
    }
}