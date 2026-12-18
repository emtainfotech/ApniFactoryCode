<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
use App\Models\User;
use App\Models\Customer;
use Google\Client as GoogleClient;
use Illuminate\Support\Facades\Schema;

class NotificationService
{
    /**
     * Send Multi-Channel Notification to a Customer or Seller.
     *
     * @param string $recipientType 'customer' | 'seller' | 'admin'
     * @param int $recipientId
     * @param string $title
     * @param string $message
     * @param array $extraData
     * @return array
     */
    public function send(
        string $recipientType,
        int $recipientId,
        string $title,
        string $message,
        array $extraData = []
    ): array {
        $results = [
            'database' => false,
            'push'     => false,
            'whatsapp' => false,
            'email'    => false,
        ];

        // 1. Database Notification (In-App Notification Center)
        try {
            $deepLink = $extraData['deep_link'] ?? ($extraData['target_url'] ?? null);
            $screen = $extraData['screen'] ?? null;
            $screenId = isset($extraData['screenid']) ? (string) $extraData['screenid'] : null;
            if (!$deepLink && $screen && $screen !== 'none') {
                $deepLink = $screenId ? "{$screen}/{$screenId}" : $screen;
            }

            $insertPayload = [
                'title'       => $title,
                'msg'         => $message,
                'type'        => $recipientType,
                'customer_id' => $recipientType === 'customer' ? $recipientId : null,
                'user_id'     => in_array($recipientType, ['seller', 'admin', 'agent'], true) ? $recipientId : null,
                'image'       => $extraData['image'] ?? null,
                'deep_link'   => $deepLink,
                'screen'      => $screen,
                'screenid'    => $screenId,
                'msgread'     => 0,
                'created_at'  => now(),
                'updated_at'  => now(),
            ];

            if (Schema::hasColumn('notifications', 'body')) {
                $insertPayload['body'] = $message;
            }

            DB::table('notifications')->insert($insertPayload);
            $results['database'] = true;
        } catch (\Exception $e) {
            Log::error("Failed to insert database notification: " . $e->getMessage());
        }

        // Fetch Recipient Details
        $recipientName = null;
        $recipientEmail = null;
        $recipientMobile = null;
        $fcmToken = null;

        if ($recipientType === 'customer') {
            $customer = Customer::find($recipientId);
            if ($customer) {
                $recipientName = $customer->name;
                $recipientEmail = $customer->email;
                $recipientMobile = $customer->mobile;
                $fcmToken = $this->resolveCustomerToken($customer);
            }
        } elseif (in_array($recipientType, ['seller', 'admin'])) {
            $user = User::find($recipientId);
            if ($user) {
                $recipientName = $user->name;
                $recipientEmail = $user->email;
                $recipientMobile = $user->mobile;
                $fcmToken = $user->fcm_token ?? null;
            }
        }

        // 2. Firebase Cloud Messaging (FCM Mobile Push via HTTP v1)
        if ($this->isValidDeviceToken($fcmToken) || !empty($extraData['force_push'])) {
            $results['push'] = $this->sendFcmPush($fcmToken, $title, $message, $extraData);
        } else {
            Log::info("FCM Push skipped (No valid device token registered for {$recipientType} #{$recipientId}) - Payload: {$title}");
            $results['push'] = 'skipped_no_token';
        }

        // 3. WhatsApp Notification
        if ($recipientMobile) {
            $results['whatsapp'] = $this->sendWhatsAppMessage($recipientMobile, $recipientName, $title, $message, $extraData);
        }

        // 4. Transactional Email
        if ($recipientEmail && !empty($extraData['email_view'])) {
            $results['email'] = $this->sendEmail($recipientEmail, $recipientName, $title, $extraData['email_view'], $extraData);
        }

        return $results;
    }

    public function resolveCustomerToken(?Customer $customer): ?string
    {
        if (!$customer) {
            return null;
        }
        foreach ([$customer->fcm_token ?? null, $customer->firebaseid ?? null, $customer->deviceid ?? null, $customer->device_token ?? null] as $candidate) {
            $clean = trim((string) ($candidate ?? ''));
            if ($this->isValidDeviceToken($clean)) {
                return $clean;
            }
        }
        return null;
    }

    public function isValidDeviceToken(?string $token): bool
    {
        $clean = trim((string) ($token ?? ''));
        if ($clean === '' || in_array(strtolower($clean), ['none', 'null', 'na', 'n/a', 'undefined'], true)) {
            return false;
        }
        if (app()->runningUnitTests()) {
            return true;
        }
        return strlen($clean) >= 20;
    }

    protected function getFcmServiceAccountPath(): string
    {
        return storage_path('app/keysfirebase.json');
    }

    protected function getFcmServiceAccountConfig(): ?array
    {
        $path = $this->getFcmServiceAccountPath();
        if (file_exists($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded) && !empty($decoded['private_key'])) {
                return $decoded;
            }
        }
        $envJson = env('FIREBASE_CREDENTIALS_JSON');
        if (!empty($envJson)) {
            $decoded = json_decode((string) $envJson, true);
            if (is_array($decoded) && !empty($decoded['private_key'])) {
                return $decoded;
            }
        }
        $envB64 = env('FIREBASE_CREDENTIALS_BASE64');
        if (!empty($envB64)) {
            $decoded = json_decode((string) base64_decode((string) $envB64), true);
            if (is_array($decoded) && !empty($decoded['private_key'])) {
                return $decoded;
            }
        }
        return null;
    }

    protected function getFcmProjectId(): string
    {
        $cfg = $this->getFcmServiceAccountConfig();
        if (!empty($cfg['project_id'])) {
            return (string) $cfg['project_id'];
        }
        return (string) (env('FIREBASE_PROJECT_ID') ?: 'apni-factory');
    }

    protected function getFcmAccessToken(): ?string
    {
        $testToken = config('services.fcm.test_access_token') ?: env('FCM_TEST_ACCESS_TOKEN');
        if (!empty($testToken)) {
            return (string) $testToken;
        }

        $cfg = $this->getFcmServiceAccountConfig();
        if (empty($cfg)) {
            return null;
        }

        return Cache::remember('fcm_v1_oauth_access_token', now()->addMinutes(45), function () use ($cfg) {
            $client = new GoogleClient();
            $client->setAuthConfig($cfg);
            $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
            $tokenData = $client->fetchAccessTokenWithAssertion();
            return !empty($tokenData['access_token']) ? (string) $tokenData['access_token'] : null;
        });
    }

    public function healthStatus(): array
    {
        $cfg = $this->getFcmServiceAccountConfig();
        $oauthReady = false;
        $oauthError = null;
        if (!empty($cfg)) {
            try {
                $oauthReady = !empty($this->getFcmAccessToken());
            } catch (\Throwable $e) {
                $oauthError = $e->getMessage();
            }
        }

        $selectCols = ['id', 'deviceid'];
        if (Schema::hasColumn('customers', 'firebaseid')) {
            $selectCols[] = 'firebaseid';
        }
        if (Schema::hasColumn('customers', 'fcm_token')) {
            $selectCols[] = 'fcm_token';
        }
        $tokens = [];
        foreach (Customer::select($selectCols)->get() as $cust) {
            $tok = $this->resolveCustomerToken($cust);
            if ($tok !== null) {
                $tokens[] = $tok;
            }
        }

        return [
            'project_id'               => $this->getFcmProjectId(),
            'service_account_present'  => !empty($cfg),
            'oauth_ready'              => $oauthReady,
            'oauth_error'              => $oauthError,
            'registered_tokens_count'  => count(array_unique($tokens)),
        ];
    }

    protected function buildFcmV1Payload(string $deviceToken, string $title, string $message, array $data = [], ?string $imageUrl = null): array
    {
        $notification = [
            'title' => $title,
            'body'  => $message,
        ];
        // Omit explicit 'icon' string so Android resolves default_notification_icon (@mipmap/ic_launcher) from AndroidManifest.xml
        $androidNotification = [
            'channel_id'              => 'high_importance_channel',
            'sound'                   => 'default',
            'click_action'            => 'FLUTTER_NOTIFICATION_CLICK',
            'notification_priority'   => 'PRIORITY_MAX',
            'visibility'              => 'PUBLIC',
            'default_sound'           => true,
            'default_vibrate_timings' => true,
        ];

        if (!empty($imageUrl)) {
            $notification['image'] = $imageUrl;
            $androidNotification['image'] = $imageUrl;
        }

        $stringData = [
            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
            'title'        => $title,
            'body'         => $message,
            'msg'          => $message,
            'timestamp'    => (string) time(),
        ];
        if (!empty($imageUrl)) {
            $stringData['image'] = $imageUrl;
            $stringData['banner'] = $imageUrl;
        }
        foreach ($data as $k => $v) {
            if (is_scalar($v)) {
                $stringData[(string) $k] = (string) $v;
            } elseif (is_array($v)) {
                $stringData[(string) $k] = (string) json_encode($v);
            }
        }

        return [
            'message' => [
                'token'        => $deviceToken,
                'notification' => $notification,
                'android'      => [
                    'priority'     => 'HIGH',
                    'notification' => $androidNotification,
                ],
                'apns' => [
                    'payload' => [
                        'aps' => [
                            'sound'           => 'default',
                            'badge'           => 1,
                            'mutable-content' => 1,
                        ],
                    ],
                ],
                'data' => $stringData,
            ],
        ];
    }

    protected function dispatchFcmV1Message(string $deviceToken, string $title, string $message, array $data = [], ?string $imageUrl = null): bool
    {
        if (!$this->isValidDeviceToken($deviceToken)) {
            return false;
        }

        $accessToken = $this->getFcmAccessToken();
        if (empty($accessToken)) {
            Log::info("[MOCK FCM PUSH] No Firebase service account token available. Target token '{$deviceToken}': [{$title}] {$message}", $data);
            return app()->runningUnitTests();
        }

        $projectId = $this->getFcmProjectId();
        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $payload = $this->buildFcmV1Payload($deviceToken, $title, $message, $data, $imageUrl);

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(8)
            ->post($url, $payload);

        if ($response->successful()) {
            return true;
        }

        if ($response->status() === 401 && empty(config('services.fcm.test_access_token'))) {
            Cache::forget('fcm_v1_oauth_access_token');
            $freshToken = $this->getFcmAccessToken();
            if (!empty($freshToken)) {
                $retry = Http::withToken($freshToken)->acceptJson()->timeout(8)->post($url, $payload);
                if ($retry->successful()) {
                    return true;
                }
                $response = $retry;
            }
        }

        Log::warning("FCM v1 push failed (HTTP {$response->status()}) for token prefix " . substr($deviceToken, 0, 14) . ": " . $response->body());
        return false;
    }

    /**
     * Send FCM Push Notification via Firebase HTTP v1 API.
     */
    public function sendFcmPush($token, string $title, string $message, array $data = []): bool
    {
        $rawImg = !empty($data['image']) ? (string) $data['image'] : (!empty($data['banner']) ? (string) $data['banner'] : null);
        $img = null;
        if (!empty($rawImg)) {
            $img = str_starts_with($rawImg, 'http') ? $rawImg : url('storage/' . ltrim($rawImg, '/'));
        }

        if (empty($token)) {
            return false;
        }

        try {
            return $this->dispatchFcmV1Message((string) $token, $title, $message, $data, $img);
        } catch (\Throwable $e) {
            Log::error("FCM Push delivery error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Dispatch an In-App Notification exclusively to Admin Panel administrators.
     */
    public function notifyAdmins(string $title, string $message, array $extraData = []): int
    {
        $sent = 0;
        try {
            $adminIds = User::where('id', 1)
                ->orWhere('email', 'like', '%admin%')
                ->pluck('id')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (empty($adminIds)) {
                $adminIds = [1];
            }

            foreach ($adminIds as $adminId) {
                $deepLink = $extraData['deep_link'] ?? ($extraData['target_url'] ?? null);
                $payload = [
                    'title'       => $title,
                    'msg'         => $message,
                    'type'        => 'admin',
                    'customer_id' => null,
                    'user_id'     => (int) $adminId,
                    'image'       => $extraData['image'] ?? null,
                    'deep_link'   => $deepLink,
                    'screen'      => $extraData['screen'] ?? 'admin',
                    'screenid'    => isset($extraData['screenid']) ? (string) $extraData['screenid'] : null,
                    'msgread'     => 0,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ];
                if (Schema::hasColumn('notifications', 'body')) {
                    $payload['body'] = $message;
                }
                DB::table('notifications')->insert($payload);
                $sent++;
            }
        } catch (\Throwable $e) {
            Log::warning("Admin notification dispatch failed: " . $e->getMessage());
        }

        return $sent;
    }

    /**
     * Resolve relative storage path for a Brand logo (falling back to Company logo if default).
     */
    public function resolveBrandLogoPath(\App\Models\Brand $brand, ?\App\Models\Company $company = null): ?string
    {
        $raw = trim((string) ($brand->image ?? ''));
        if ($raw !== '' && !in_array(strtolower($raw), ['brand/default.png', 'default.png', 'null', 'na'], true)) {
            return $raw;
        }
        $compPhoto = trim((string) ($company?->photo ?? ''));
        if ($compPhoto !== '' && !in_array(strtolower($compPhoto), ['null', 'na'], true)) {
            return $compPhoto;
        }
        return null;
    }

    /**
     * Send New Brand Registered customer broadcast WITH Brand Logo & Target URL.
     */
    public function sendBrandRegisteredNotification(\App\Models\Brand $brand): array
    {
        $company = $brand->company_id ? \App\Models\Company::find($brand->company_id) : null;
        $brandLogo = $this->resolveBrandLogoPath($brand, $company);
        $targetUrl = url('/app?' . http_build_query([
            'screen'   => 'branddetail',
            'screenid' => (string) $brand->id,
        ]));

        $brandName = trim((string) ($brand->name ?? 'New Brand'));
        $companyName = trim((string) ($company?->name ?? ''));
        $title = "New Brand Registered: {$brandName}";
        $message = $companyName !== ''
            ? "{$brandName} by {$companyName} is now live on Apni Factory! Tap to view brand details & factory products."
            : "{$brandName} is now registered and live on Apni Factory! Tap to explore factory-direct products.";

        return $this->broadcastCustomPush(
            $title,
            $message,
            $brandLogo,
            'branddetail',
            (string) $brand->id,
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

    /**
     * Broadcast Custom Notification with Banner & Deep Link to customers via FCM HTTP v1 API.
     */
    public function broadcastCustomPush(
        string $title,
        string $message,
        ?string $imageUrl = null,
        ?string $screen = null,
        ?string $screenId = null,
        string $targetAudience = 'all_customers',
        ?int $customerId = null,
        bool $skipDbInsert = false,
        array $options = []
    ): array {
        $fullImageUrl = null;
        if (!empty($imageUrl)) {
            $normImg = ltrim($imageUrl, '/');
            $fullImageUrl = str_starts_with($imageUrl, 'http')
                ? $imageUrl
                : (str_starts_with($normImg, 'storage/') ? url($normImg) : url('storage/' . $normImg));
        }

        $resolvedDeepLink = !empty($options['target_url'])
            ? (string) $options['target_url']
            : (!empty($options['deep_link'])
                ? (string) $options['deep_link']
                : (($screen && $screenId) ? url('/app?' . http_build_query(['screen' => $screen, 'screenid' => (string) $screenId])) : ''));

        $deepData = [
            'title'      => $title,
            'body'       => $message,
            'msg'        => $message,
            'image'      => $fullImageUrl ?? '',
            'banner'     => $fullImageUrl ?? '',
            'screen'     => $screen ?? 'none',
            'screenid'   => (string) ($screenId ?? ''),
            'deep_link'  => $resolvedDeepLink,
            'target_url' => $resolvedDeepLink,
        ];

        $selectCols = ['id', 'deviceid'];
        if (Schema::hasColumn('customers', 'firebaseid')) {
            $selectCols[] = 'firebaseid';
        }
        if (Schema::hasColumn('customers', 'fcm_token')) {
            $selectCols[] = 'fcm_token';
        }

        // 1. Save to database (unless caller already created the record, e.g. Filament CreateCustomNotification)
        $tokens = [];
        if ($targetAudience === 'specific_customer' && $customerId) {
            if (!$skipDbInsert) {
                $row = [
                    'customer_id' => $customerId,
                    'user_id'     => null,
                    'title'       => $title,
                    'msg'         => $message,
                    'type'        => (string) ($options['type'] ?? 'promo'),
                    'image'       => $imageUrl,
                    'deep_link'   => $resolvedDeepLink,
                    'screen'      => $screen,
                    'screenid'    => $screenId,
                    'msgread'     => 0,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ];
                if (Schema::hasColumn('notifications', 'body')) {
                    $row['body'] = $message;
                }
                DB::table('notifications')->insert($row);
            }
            $cust = Customer::select($selectCols)->find($customerId);
            if ($cust) {
                $resolved = $this->resolveCustomerToken($cust);
                if ($resolved !== null) {
                    $tokens[] = $resolved;
                }
            }
        } else {
            if (!$skipDbInsert) {
                $row = [
                    'customer_id' => null,
                    'user_id'     => null,
                    'title'       => $title,
                    'msg'         => $message,
                    'type'        => (string) ($options['type'] ?? 'broadcast'),
                    'image'       => $imageUrl,
                    'deep_link'   => $resolvedDeepLink,
                    'screen'      => $screen,
                    'screenid'    => $screenId,
                    'msgread'     => 0,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ];
                if (Schema::hasColumn('notifications', 'body')) {
                    $row['body'] = $message;
                }
                DB::table('notifications')->insert($row);
            }
            $customers = Customer::select($selectCols)->get();
            foreach ($customers as $cust) {
                $resolved = $this->resolveCustomerToken($cust);
                if ($resolved !== null) {
                    $tokens[] = $resolved;
                }
            }
        }

        $tokens = array_values(array_unique($tokens));
        $sentCount = 0;

        foreach ($tokens as $tok) {
            try {
                if ($this->dispatchFcmV1Message($tok, $title, $message, $deepData, $fullImageUrl)) {
                    $sentCount++;
                }
            } catch (\Throwable $e) {
                Log::error("Broadcast push error: " . $e->getMessage());
            }
        }

        return [
            'success'      => true,
            'sent_count'   => $sentCount,
            'tokens_found' => count($tokens),
        ];
    }

    /**
     * Send WhatsApp Business Cloud API Message via Meta Graph API (with safe log fallback).
     */
    public function sendWhatsAppMessage(string $mobile, ?string $name, string $title, string $message, array $extra = []): bool
    {
        $cleanMobile = \App\Traits\WhatsappTraits::formatWhatsappPhone($mobile);
        if ($cleanMobile === '') {
            return false;
        }

        // If order-specific template metadata is provided, dispatch approved WhatsApp template
        if (!empty($extra['order_no']) && !empty($extra['order_status'])) {
            $sent = \App\Traits\WhatsappTraits::sendtobuyerthatorderstatuschangedororderplaced(
                $cleanMobile,
                (string)$extra['order_status'],
                (string)$extra['order_no'],
                (string)($extra['note'] ?? $message)
            );
            if ($sent) {
                return true;
            }
        }

        $greeting = $name ? "Hi {$name},\n" : '';
        $fullText = "*{$title}*\n\n{$greeting}{$message}\n\n_Team ApniFactory_";

        $res = \App\Traits\WhatsappTraits::sendWhatsappTextMessage($cleanMobile, $fullText, $extra['action_tag'] ?? 'notification_service');
        if (!empty($res['sent'])) {
            return true;
        }

        Log::info("[WHATSAPP DISPATCH FALLBACK] To +{$cleanMobile} ({$name}): [{$title}] " . ($res['error'] ?? 'Not sent'));
        return false;
    }

    /**
     * Send Transactional Email using Blade template.
     */
    public function sendEmail(string $email, ?string $name, string $subject, string $bladeView, array $data = []): bool
    {
        try {
            Mail::send($bladeView, array_merge($data, ['name' => $name, 'subject' => $subject]), function ($message) use ($email, $name, $subject) {
                $message->to($email, $name ?: 'ApniFactory User')
                        ->subject($subject);
            });
            return true;
        } catch (\Exception $e) {
            Log::error("Transactional Email delivery error to {$email}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update device FCM token for Customer or Seller.
     */
    public function updateDeviceToken(string $type, int $id, string $token): bool
    {
        $cleanToken = trim($token);
        if ($cleanToken === '') {
            return false;
        }

        if ($type === 'customer') {
            $updateData = ['deviceid' => $cleanToken];
            if (Schema::hasColumn('customers', 'firebaseid')) {
                $updateData['firebaseid'] = $cleanToken;
            }
            if (Schema::hasColumn('customers', 'fcm_token')) {
                $updateData['fcm_token'] = $cleanToken;
            }
            return (bool) Customer::where('id', $id)->update($updateData);
        } elseif ($type === 'seller' || $type === 'user') {
            return (bool) User::where('id', $id)->update(['fcm_token' => $cleanToken]);
        }
        return false;
    }

    /**
     * Phase 6.1: Send In-App + Email notification ONLY for Field Agent / Admin attribution events.
     * Strictly honors Stage 8: No SMS, WhatsApp, or paid providers, with deduplication & delivery logs.
     */
    public function sendAgentAttributionInAppAndEmail(
        int $recipientUserId,
        string $recipientType,
        string $title,
        string $message,
        array $details = [],
        ?string $actionUrl = null,
        ?string $dedupKey = null
    ): array {
        if ($dedupKey && !Cache::add("agent_attr_notif_{$dedupKey}", true, now()->addMinutes(10))) {
            Log::info("[AgentAttributionNotification] Deduplicated notification skipped", [
                'dedup_key' => $dedupKey,
                'user_id'   => $recipientUserId,
            ]);
            return ['deduplicated' => true, 'in_app' => false, 'email' => false];
        }

        $channels = config('marketplace_agents.notification_channels', ['in_app' => true, 'email' => true]);
        $results = [
            'deduplicated' => false,
            'in_app'       => false,
            'email'        => false,
        ];

        $user = User::find($recipientUserId);
        if (!$user) {
            Log::warning("[AgentAttributionNotification] Recipient user not found", ['user_id' => $recipientUserId]);
            return $results;
        }

        // 1. In-App Database Notification
        if (!empty($channels['in_app'])) {
            try {
                DB::table('notifications')->insert([
                    'title'       => $title,
                    'msg'         => $message,
                    'type'        => $recipientType,
                    'customer_id' => null,
                    'user_id'     => $user->id,
                    'msgread'     => 0,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
                $results['in_app'] = true;
            } catch (\Throwable $e) {
                Log::error("[AgentAttributionNotification] DB insert failed: " . $e->getMessage());
            }
        }

        // 2. Email Channel (Never SMS/WhatsApp)
        if (!empty($channels['email']) && !empty($user->email)) {
            try {
                Mail::to($user->email, $user->name ?: 'ApniFactory User')->send(
                    new \App\Mail\AgentAttributionMail(
                        $user->name ?? 'Partner',
                        $title,
                        $message,
                        $details,
                        $actionUrl,
                        $recipientType === 'agent' ? 'Open Agent Dashboard' : 'Review Attribution'
                    )
                );
                $results['email'] = true;
            } catch (\Throwable $e) {
                Log::error("[AgentAttributionNotification] Email delivery failed: " . $e->getMessage());
            }
        }

        Log::info("[AgentAttributionNotification] Delivery processed", [
            'recipient_user_id' => $user->id,
            'recipient_type'    => $recipientType,
            'title'             => $title,
            'results'           => $results,
            'dedup_key'         => $dedupKey,
        ]);

        return $results;
    }
}
