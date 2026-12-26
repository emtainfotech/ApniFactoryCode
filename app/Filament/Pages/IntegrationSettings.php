<?php

namespace App\Filament\Pages;

use App\Services\GstVerificationService;
use App\Services\ImageContactModerationService;
use App\Services\PayuConfigService;
use App\Traits\WhatsappTraits;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class IntegrationSettings extends Page
{
    use WhatsappTraits;

    protected static ?string $navigationIcon = 'heroicon-o-cog';
    protected static ?string $slug = 'integration-settings';
    protected static string $view = 'filament.pages.integration-settings';
    protected static ?string $navigationGroup = 'System Settings';
    protected static ?string $navigationLabel = 'Integrations & Gateways';
    protected static ?string $title = 'WhatsApp, Email OTP, GST Verification & PayU Settings';
    protected static ?int $navigationSort = 99;

    // WhatsApp config & test inputs
    public bool $whatsappEnabled = true;
    public string $whatsappPhoneNumberId = '';
    public string $whatsappApiVersion = 'v22.0';
    public string $whatsappAccessToken = '';
    public string $testWhatsappMobile = '';
    public string $testWhatsappType = 'template:otp_whatsapp';
    public string $testWhatsappMessage = 'Hello from ApniFactory Admin Panel! WhatsApp integration is active.';
    public ?array $whatsappTestResult = null;

    // Email OTP (Hostinger SMTP) config & test inputs
    public string $mailHost = 'smtp.hostinger.com';
    public string $mailPort = '465';
    public string $mailEncryption = 'ssl';
    public string $mailUsername = '';
    public string $mailPassword = '';
    public string $mailFromAddress = '';
    public string $testEmail = '';
    public ?array $mailTestResult = null;

    // PayU config & S2S verify input
    public string $payuMode = 'production';
    public string $payuProdKey = '';
    public string $payuProdSalt = '';
    public string $testPayuTxnid = '';
    public ?array $payuVerifyResult = null;

    // GST config & test input
    public string $gstProvider = 'auto';
    public string $sprintverifyPartner = 'CORP00001';
    public string $sprintverifyKey = '';
    public string $sprintverifySecret = '';
    public string $gstincheckKey = '';
    public string $testGstin = '08AAACA3622K1ZV';
    public ?array $gstResult = null;

    // Image Contact Moderation & Seller Banner Policy
    public bool $allowSellerBannerUpload = false;
    public bool $imageContactModerationEnabled = true;
    public string $geminiApiKey = '';
    public string $ocrSpaceApiKey = '';
    public string $googleVisionApiKey = '';

    public function mount(): void
    {
        $payu = app(PayuConfigService::class)->resolve();
        $wa = static::resolveWhatsappConfig();
        $gst = app(GstVerificationService::class)->resolveConfig();
        $mail = static::resolveMailConfig();

        $this->whatsappEnabled = !empty($wa['enabled']);
        $this->whatsappPhoneNumberId = (string)($wa['phone_number_id'] ?? '');
        $this->whatsappApiVersion = (string)($wa['api_version'] ?? 'v22.0');
        $this->whatsappAccessToken = '';

        $this->mailHost = (string)($mail['host'] ?? 'smtp.hostinger.com');
        $this->mailPort = (string)($mail['port'] ?? '465');
        $this->mailEncryption = (string)($mail['encryption'] ?? 'ssl');
        $this->mailUsername = (string)($mail['username'] ?? '');
        $this->mailPassword = '';
        $this->mailFromAddress = (string)($mail['from_address'] ?? '');

        $this->payuMode = (string)($payu['mode'] ?? 'production');
        $this->payuProdKey = $this->getProfileAttr('payu_prod_key') ?: (empty($payu['is_uat']) ? (string)($payu['key'] ?? '') : '');
        $this->payuProdSalt = '';

        $this->gstProvider = (string)($gst['provider'] ?? 'auto');
        $this->sprintverifyPartner = (string)($gst['sprintverify_partner'] ?? 'CORP00001');
        $this->sprintverifyKey = '';
        $this->sprintverifySecret = '';
        $this->gstincheckKey = '';

        $mod = app(ImageContactModerationService::class);
        $this->allowSellerBannerUpload = $mod->isSellerBannerUploadEnabled();
        $this->imageContactModerationEnabled = $mod->isContactModerationEnabled();
        $this->geminiApiKey = '';
        $this->ocrSpaceApiKey = '';
        $this->googleVisionApiKey = '';
    }

    private function getProfileAttr(string $attr): string
    {
        try {
            if (!Schema::hasTable('profiles')) {
                return '';
            }
            return (string)(DB::table('profiles')->where('attribute', $attr)->value('value') ?? '');
        } catch (\Throwable $e) {
            return '';
        }
    }

    private function setProfileAttr(string $attr, string $value, string $viewon): void
    {
        if (!Schema::hasTable('profiles')) {
            return;
        }
        $exists = DB::table('profiles')->where('attribute', $attr)->exists();
        if ($exists) {
            DB::table('profiles')->where('attribute', $attr)->update([
                'value'      => $value,
                'viewon'     => $viewon,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('profiles')->insert([
                'attribute'  => $attr,
                'value'      => $value,
                'viewon'     => $viewon,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function saveWhatsappSettings(): void
    {
        $this->setProfileAttr('whatsapp_enabled', $this->whatsappEnabled ? '1' : '0', 'WhatsApp');
        if (trim($this->whatsappPhoneNumberId) !== '') {
            $this->setProfileAttr('whatsapp_phone_number_id', trim($this->whatsappPhoneNumberId), 'WhatsApp');
        }
        if (trim($this->whatsappApiVersion) !== '') {
            $this->setProfileAttr('whatsapp_api_version', trim($this->whatsappApiVersion), 'WhatsApp');
        }
        if (trim($this->whatsappAccessToken) !== '') {
            $this->setProfileAttr('whatsapp_access_token', trim($this->whatsappAccessToken), 'WhatsApp');
            $this->whatsappAccessToken = '';
        }

        Notification::make()
            ->title('WhatsApp Cloud API settings saved!')
            ->success()
            ->send();
    }

    public function saveMailSettings(): void
    {
        if (trim($this->mailHost) !== '') {
            $this->setProfileAttr('mail_host', trim($this->mailHost), 'Mail');
        }
        if (trim($this->mailPort) !== '') {
            $this->setProfileAttr('mail_port', trim($this->mailPort), 'Mail');
        }
        if (trim($this->mailEncryption) !== '') {
            $this->setProfileAttr('mail_encryption', trim($this->mailEncryption), 'Mail');
        }
        if (trim($this->mailUsername) !== '') {
            $this->setProfileAttr('mail_username', trim($this->mailUsername), 'Mail');
        }
        if (trim($this->mailPassword) !== '') {
            $this->setProfileAttr('mail_password', trim($this->mailPassword), 'Mail');
            $this->mailPassword = '';
        }
        if (trim($this->mailFromAddress) !== '') {
            $this->setProfileAttr('mail_from_address', trim($this->mailFromAddress), 'Mail');
        }

        Notification::make()
            ->title('Email SMTP settings saved!')
            ->success()
            ->send();
    }

    public function savePayuSettings(): void
    {
        $this->setProfileAttr('payu_mode', $this->payuMode ?: 'production', 'Gateway');
        if (trim($this->payuProdKey) !== '') {
            $this->setProfileAttr('payu_prod_key', trim($this->payuProdKey), 'Gateway');
        }
        if (trim($this->payuProdSalt) !== '') {
            $this->setProfileAttr('payu_prod_salt', trim($this->payuProdSalt), 'Gateway');
            $this->payuProdSalt = '';
        }

        Notification::make()
            ->title('PayU Live Gateway settings updated!')
            ->success()
            ->send();
    }

    public function saveGstSettings(): void
    {
        $this->setProfileAttr('gst_verification_provider', $this->gstProvider ?: 'auto', 'App');
        if (trim($this->sprintverifyPartner) !== '') {
            $this->setProfileAttr('sprintverify_partner_id', trim($this->sprintverifyPartner), 'App');
        }
        if (trim($this->sprintverifyKey) !== '') {
            $this->setProfileAttr('sprintverify_api_key', trim($this->sprintverifyKey), 'App');
            $this->sprintverifyKey = '';
        }
        if (trim($this->sprintverifySecret) !== '') {
            $this->setProfileAttr('sprintverify_jwt_secret', trim($this->sprintverifySecret), 'App');
            $this->sprintverifySecret = '';
        }
        if (trim($this->gstincheckKey) !== '') {
            $this->setProfileAttr('gstincheck_api_key', trim($this->gstincheckKey), 'App');
            $this->gstincheckKey = '';
        }

        Notification::make()
            ->title('GST Verification API settings saved!')
            ->success()
            ->send();
    }

    public function saveImageModerationSettings(): void
    {
        $this->setProfileAttr('allow_seller_banner_upload', $this->allowSellerBannerUpload ? '1' : '0', 'App');
        $this->setProfileAttr('image_contact_moderation_enabled', $this->imageContactModerationEnabled ? '1' : '0', 'App');
        if (trim($this->geminiApiKey) !== '') {
            $this->setProfileAttr('gemini_api_key', trim($this->geminiApiKey), 'App');
            $this->geminiApiKey = '';
        }
        if (trim($this->ocrSpaceApiKey) !== '') {
            $this->setProfileAttr('ocr_space_api_key', trim($this->ocrSpaceApiKey), 'App');
            $this->ocrSpaceApiKey = '';
        }
        if (trim($this->googleVisionApiKey) !== '') {
            $this->setProfileAttr('google_vision_api_key', trim($this->googleVisionApiKey), 'App');
            $this->googleVisionApiKey = '';
        }

        Notification::make()
            ->title('Image Contact Moderation & Seller Banner settings saved!')
            ->success()
            ->send();
    }

    public function sendTestWhatsapp(): void
    {
        if (trim($this->testWhatsappMobile) === '') {
            Notification::make()->title('WhatsApp number required')->body('Please enter a recipient 10-digit WhatsApp mobile number before sending.')->danger()->send();
            return;
        }

        if ($this->testWhatsappType === 'text') {
            $res = static::sendWhatsappTextMessage($this->testWhatsappMobile, $this->testWhatsappMessage, 'admin_test');
        } elseif ($this->testWhatsappType === 'template:otp_whatsapp' || $this->testWhatsappType === 'otp') {
            $otp = random_int(1000, 9999);
            $res = $this->sendotponwhatsapp($this->testWhatsappMobile, $otp);
        } else {
            $actionon = str_starts_with($this->testWhatsappType, 'template:')
                ? substr($this->testWhatsappType, 9)
                : $this->testWhatsappType;
            $sampleParams = $this->sampleParamsForTemplate($actionon);
            $res = static::sendDynamicWhatsappTemplate($this->testWhatsappMobile, $actionon, $sampleParams);
        }

        $this->whatsappTestResult = is_array($res) ? $res : ['sent' => false, 'error' => 'Invalid response'];

        if (!empty($this->whatsappTestResult['sent'])) {
            Notification::make()->title('Test WhatsApp dispatched successfully!')->success()->send();
        } else {
            Notification::make()
                ->title('WhatsApp delivery failed')
                ->body((string)($this->whatsappTestResult['error'] ?? 'Unable to deliver the test WhatsApp message. Verify your Meta API token, template name, and delivery logs below.'))
                ->danger()
                ->send();
        }
    }

    private function sampleParamsForTemplate(string $actionon): array
    {
        return match ($actionon) {
            'otp_whatsapp' => [(string)random_int(1000, 9999)],
            'order_placed', 'ordertransection_success' => ['AF-' . random_int(1000, 9999), '1,499.00'],
            'order_received' => ['AF-' . random_int(1000, 9999), 'ApniFactory Buyer'],
            'invoice_uploaded_seller' => ['AF-' . random_int(1000, 9999), 'INV-' . random_int(100, 999)],
            'welcome_registration' => ['ApniFactory Partner'],
            'order_status' => ['AF-' . random_int(1000, 9999), 'Confirmed'],
            default => ['AF-' . random_int(1000, 9999)],
        };
    }

    public function sendTestGmailOtp(): void
    {
        if (!filter_var($this->testEmail, FILTER_VALIDATE_EMAIL)) {
            Notification::make()->title('Invalid email address')->body('Please enter a valid recipient email address.')->danger()->send();
            return;
        }

        $otp = random_int(1000, 9999);
        $res = $this->sendemailfromapnifactory($this->testEmail, [
            'ApniFactory Test Email OTP',
            "<p>Hello,</p><p>Your ApniFactory test verification OTP is: <strong style='font-size:22px;'>{$otp}</strong></p>",
        ]);

        if ($res === true) {
            $this->mailTestResult = [
                'sent'    => true,
                'message' => "Test OTP ({$otp}) emailed to {$this->testEmail}.",
            ];
            Notification::make()->title("Test OTP ({$otp}) emailed to {$this->testEmail}!")->success()->send();
        } else {
            $err = is_string($res) && $res !== '' ? $res : 'Unable to send email. Verify SMTP credentials in Integration Settings.';
            $this->mailTestResult = [
                'sent'    => false,
                'message' => $err,
            ];
            Notification::make()->title('Email send failed')->body($err)->danger()->send();
        }
    }

    public function runTestGstLookup(): void
    {
        $this->gstResult = app(GstVerificationService::class)->verify($this->testGstin);
        if (!empty($this->gstResult['status'])) {
            Notification::make()->title('GSTIN Verified Successfully')->success()->send();
        } else {
            Notification::make()->title('GSTIN Verification Failed')->body($this->gstResult['message'] ?? 'Unable to verify this GSTIN right now. Check your GSTIN format or Integration Settings.')->danger()->send();
        }
    }

    public function runTestPayuVerify(): void
    {
        if (trim($this->testPayuTxnid) === '') {
            Notification::make()->title('Transaction ID required')->body('Please enter a PayU Order No or txnid to check payment status.')->danger()->send();
            return;
        }
        $this->payuVerifyResult = app(PayuConfigService::class)->verifyTransactionS2S(trim($this->testPayuTxnid));
        if (!empty($this->payuVerifyResult['verified'])) {
            Notification::make()->title('PayU Transaction Confirmed Paid')->success()->send();
        } else {
            Notification::make()->title('PayU Status: ' . ($this->payuVerifyResult['status'] ?? 'Unknown'))->warning()->send();
        }
    }

    public function getViewData(): array
    {
        $payu = app(PayuConfigService::class)->resolve();
        $wa = static::resolveWhatsappConfig();
        $gst = app(GstVerificationService::class)->resolveConfig();
        $mail = static::resolveMailConfig();

        $templates = [];
        try {
            $catalog = static::getWhatsappTemplateCatalog();
            foreach ($catalog as $actionon => $meta) {
                $templates[$actionon] = [
                    'actionon' => $actionon,
                    'label'    => $meta['label'] ?? ucwords(str_replace('_', ' ', $actionon)),
                    'template' => $meta['template'] ?? $actionon,
                ];
            }
            if (Schema::hasTable('whatsappmsgs')) {
                $dbTemplates = DB::table('whatsappmsgs')->orderBy('id', 'asc')->get();
                foreach ($dbTemplates as $row) {
                    $key = trim((string)($row->actionon ?? ''));
                    if ($key !== '') {
                        $templates[$key] = [
                            'actionon' => $key,
                            'label'    => $templates[$key]['label'] ?? ucwords(str_replace('_', ' ', $key)),
                            'template' => trim((string)($row->template_name ?: $row->templatename ?: $key)),
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        $logs = collect();
        try {
            if (Schema::hasTable('logsofpages') && Schema::hasColumn('logsofpages', 'actionon')) {
                $logs = DB::table('logsofpages')
                    ->whereNotNull('actionon')
                    ->orderBy('id', 'desc')
                    ->limit(15)
                    ->get()
                    ->map(function ($row) {
                        return (object)[
                            'actionon' => (string)($row->actionon ?? 'api'),
                            'request'  => (string)($row->request ?? '—'),
                            'response' => (string)($row->response ?? '—'),
                            'updateon' => (string)($row->updateon ?? $row->created_at ?? '—'),
                        ];
                    });
            }
        } catch (\Throwable $e) {
        }

        try {
            $logPath = storage_path('logs/api_delivery.jsonl');
            if ($logs->isEmpty() && is_file($logPath)) {
                $lines = @file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
                $recent = array_reverse(array_slice($lines, -15));
                $logs = collect($recent)->map(function ($line) {
                    $decoded = json_decode((string)$line, true);
                    return (object)[
                        'actionon' => (string)($decoded['actionon'] ?? 'api'),
                        'request'  => (string)($decoded['request'] ?? '—'),
                        'response' => (string)($decoded['response'] ?? '—'),
                        'updateon' => (string)($decoded['updateon'] ?? '—'),
                    ];
                });
            }
        } catch (\Throwable $e) {
        }

        $templatesUrl = null;
        try {
            $templatesUrl = route('filament.resources.whatsappmsgs.index');
        } catch (\Throwable $e) {
        }

        return [
            'payu'         => $payu,
            'wa'           => $wa,
            'gst'          => $gst,
            'mail'         => $mail,
            'mailReady'    => !empty($mail['ready']),
            'mailHost'     => $mail['host'] ?? 'smtp.hostinger.com',
            'mailUser'     => ($mail['username'] ?? '') ?: '(not set)',
            'templates'    => array_values($templates),
            'templatesUrl' => $templatesUrl,
            'logs'         => $logs,
        ];
    }
}
