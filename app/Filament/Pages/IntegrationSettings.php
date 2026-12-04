<?php

namespace App\Filament\Pages;

use App\Services\GstVerificationService;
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
    protected static ?string $title = 'WhatsApp, Gmail OTP, GST Verification & PayU Live Settings';
    protected static ?int $navigationSort = 99;

    // WhatsApp test inputs
    public string $testWhatsappMobile = '';
    public string $testWhatsappType = 'otp';
    public string $testWhatsappMessage = 'Hello from ApniFactory Admin Panel! WhatsApp integration is active.';

    // Gmail OTP test input
    public string $testEmail = '';

    // GST test input
    public string $testGstin = '08AAACA3622K1ZV';
    public ?array $gstResult = null;

    // PayU Verify S2S input
    public string $testPayuTxnid = '';
    public ?array $payuVerifyResult = null;

    // Live overrides saved in `profiles`
    public string $payuMode = 'production';
    public string $payuProdKey = '';
    public string $payuProdSalt = '';
    public string $whatsappPhoneNumberId = '';
    public string $whatsappAccessToken = '';
    public string $gstProvider = 'auto';
    public string $sprintverifyKey = '';
    public string $sprintverifyPartner = '';
    public string $sprintverifySecret = '';

    public function mount(): void
    {
        $payu = app(PayuConfigService::class)->resolve();
        $wa = static::resolveWhatsappConfig();
        $gst = app(GstVerificationService::class)->resolveConfig();

        $this->payuMode = $payu['mode'] ?? 'production';
        $this->payuProdKey = $this->getProfileAttr('payu_prod_key') ?: '';
        $this->payuProdSalt = '';
        $this->whatsappPhoneNumberId = $wa['phone_number_id'] ?? '';
        $this->whatsappAccessToken = '';
        $this->gstProvider = $gst['provider'] ?? 'auto';
        $this->sprintverifyKey = '';
        $this->sprintverifyPartner = $gst['sprintverify_partner'] ?? 'CORP00001';
        $this->sprintverifySecret = '';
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

    public function saveWhatsappSettings(): void
    {
        if (trim($this->whatsappPhoneNumberId) !== '') {
            $this->setProfileAttr('whatsapp_phone_number_id', trim($this->whatsappPhoneNumberId), 'WhatsApp');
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

    public function saveGstSettings(): void
    {
        $this->setProfileAttr('gst_verification_provider', $this->gstProvider ?: 'auto', 'App');
        if (trim($this->sprintverifyKey) !== '') {
            $this->setProfileAttr('sprintverify_api_key', trim($this->sprintverifyKey), 'App');
            $this->sprintverifyKey = '';
        }
        if (trim($this->sprintverifyPartner) !== '') {
            $this->setProfileAttr('sprintverify_partner_id', trim($this->sprintverifyPartner), 'App');
        }
        if (trim($this->sprintverifySecret) !== '') {
            $this->setProfileAttr('sprintverify_jwt_secret', trim($this->sprintverifySecret), 'App');
            $this->sprintverifySecret = '';
        }

        Notification::make()
            ->title('GST Verification API settings saved!')
            ->success()
            ->send();
    }

    public function sendTestWhatsapp(): void
    {
        if (trim($this->testWhatsappMobile) === '') {
            Notification::make()->title('Enter a recipient WhatsApp mobile number')->danger()->send();
            return;
        }

        if ($this->testWhatsappType === 'otp') {
            $otp = random_int(1000, 9999);
            $res = $this->sendotponwhatsapp($this->testWhatsappMobile, $otp);
            $ok = !empty($res['sent']);
            $err = $res['error'] ?? 'Unknown error';
        } else {
            $res = static::sendWhatsappTextMessage($this->testWhatsappMobile, $this->testWhatsappMessage, 'admin_test');
            $ok = !empty($res['sent']);
            $err = $res['error'] ?? 'Unknown error';
        }

        if ($ok) {
            Notification::make()->title('Test WhatsApp sent successfully!')->success()->send();
        } else {
            Notification::make()->title('WhatsApp send failed')->body((string)$err)->danger()->send();
        }
    }

    public function sendTestGmailOtp(): void
    {
        if (!filter_var($this->testEmail, FILTER_VALIDATE_EMAIL)) {
            Notification::make()->title('Enter a valid email address')->danger()->send();
            return;
        }

        $otp = random_int(1000, 9999);
        $res = $this->sendemailfromapnifactory($this->testEmail, [
            'ApniFactory Test Gmail OTP',
            "<p>Hello,</p><p>Your ApniFactory test verification OTP is: <strong style='font-size:22px;'>{$otp}</strong></p>",
        ]);

        if ($res === true) {
            Notification::make()->title("Test OTP ({$otp}) emailed to {$this->testEmail}!")->success()->send();
        } else {
            Notification::make()->title('Email send failed')->body((string)$res)->danger()->send();
        }
    }

    public function runTestGstLookup(): void
    {
        $this->gstResult = app(GstVerificationService::class)->verify($this->testGstin);
        if (!empty($this->gstResult['status'])) {
            Notification::make()->title('GSTIN Verified Successfully')->success()->send();
        } else {
            Notification::make()->title('GSTIN Verification Failed')->body($this->gstResult['message'] ?? 'Check logs/config')->danger()->send();
        }
    }

    public function runTestPayuVerify(): void
    {
        if (trim($this->testPayuTxnid) === '') {
            Notification::make()->title('Enter a PayU Order No / txnid')->danger()->send();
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

        $mailUsername = (string)config('mail.mailers.smtp.username', '');
        $mailReady = config('mail.default') !== 'smtp' || (
            $mailUsername !== ''
            && !str_contains(strtolower($mailUsername), 'your-gmail')
            && !str_contains(strtolower($mailUsername), 'your-email')
        );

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

        // Fallback/supplemental recent API delivery logs from storage/logs/api_delivery.jsonl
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

        return [
            'payu'      => $payu,
            'wa'        => $wa,
            'gst'       => $gst,
            'mailReady' => $mailReady,
            'mailHost'  => config('mail.mailers.smtp.host'),
            'mailUser'  => $mailUsername ?: '(not set)',
            'logs'      => $logs,
        ];
    }
}
