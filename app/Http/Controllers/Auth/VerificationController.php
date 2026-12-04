<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use App\Services\GstVerificationService;
use App\Traits\WhatsappTraits;
use Illuminate\Foundation\Auth\VerifiesEmails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VerificationController extends Controller
{
    use VerifiesEmails;
    use WhatsappTraits;

    /**
     * Where to redirect users after verification.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('signed')->only('verify');
        $this->middleware('throttle:6,1')->only('verify', 'resend');
    }

    public function verifyGST(Request $request)
    {
        $gst = (string)($request->input('gst') ?? $request->input('gst_number') ?? '');
        $array = app(GstVerificationService::class)->verify($gst);

        if (!empty($array['status'])) {
            return response()->json([
                'status'  => true,
                'message' => $array['message'] ?? 'GST verified successfully',
                'data'    => [
                    'company_name' => $array['data']['business_name'] ?? '',
                    'legal_name'   => $array['data']['legal_name'] ?? '',
                    'city'         => $array['data']['address']['city'] ?? '',
                    'state'        => $array['data']['address']['state'] ?? '',
                    'pincode'      => $array['data']['address']['pincode'] ?? '',
                ],
            ]);
        }

        return response()->json([
            'status'  => false,
            'code'    => 500,
            'message' => $array['message'] ?? 'GST verification failed',
            'data'    => $array,
        ]);
    }

    public function sendEmailOtp(Request $request)
    {
        $email = trim((string)$request->input('email', ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['status' => false, 'message' => 'Valid email address is required.'], 422);
        }

        $otp = random_int(1000, 9999);
        session(['email_otp' => $otp, 'email_otp_target' => $email]);
        DB::table('tbl_otp')->updateOrInsert(
            ['otpon' => $email],
            ['otpon' => $email, 'otp' => (string)$otp, 'updated_at' => now(), 'created_at' => now()]
        );

        $mailResult = $this->sendemailfromapnifactory($email, [
            'Verification Code From ApniFactory',
            "<p>Hello,</p><p>Your ApniFactory email verification OTP is: <strong style='font-size:20px;'>{$otp}</strong></p><p>Valid for 15 minutes.</p>",
        ]);

        return response()->json([
            'status'    => ($mailResult === true),
            'mail_sent' => ($mailResult === true),
            'message'   => ($mailResult === true) ? 'OTP sent to your email.' : ('Unable to send email OTP: ' . (is_string($mailResult) ? $mailResult : 'SMTP not configured')),
        ]);
    }

    public function sendMobileOtp(Request $request)
    {
        $mobile = static::formatWhatsappPhone((string)$request->input('mobile', ''));
        if ($mobile === '') {
            return response()->json(['status' => false, 'message' => 'Valid mobile number is required.'], 422);
        }

        $otp = random_int(1000, 9999);
        session(['mobile_otp' => $otp, 'mobile_otp_target' => $mobile]);
        DB::table('tbl_otp')->updateOrInsert(
            ['otpon' => $mobile],
            ['otpon' => $mobile, 'otp' => (string)$otp, 'updated_at' => now(), 'created_at' => now()]
        );

        $waResult = $this->sendotponwhatsapp($mobile, $otp);

        return response()->json([
            'status'        => !empty($waResult['sent']),
            'whatsapp_sent' => !empty($waResult['sent']),
            'message'       => !empty($waResult['sent']) ? 'OTP sent via WhatsApp.' : ($waResult['error'] ?? 'WhatsApp delivery unavailable.'),
        ]);
    }
}
