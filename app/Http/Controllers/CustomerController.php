<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Customer;
use DB;
use App\Models\CustomerAddress;
use Google\Client;
use App\Traits\WhatsappTraits;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class CustomerController extends Controller
{
    use WhatsappTraits;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
     public function verifyGST(Request $request)
    {
        $gst = strtoupper(trim((string)($request->input('gst') ?? $request->input('gst_number') ?? ($_POST['gst'] ?? ''))));
        if ($gst === '') {
            return response()->json([
                "status" => false,
                "code"   => 400,
                "msg"    => "GST number is required",
                "data"   => [],
            ], 400);
        }

        $gstService = app(\App\Services\GstVerificationService::class);
        $customerId = $request->input('customer_id') ?? $request->input('userid') ?? $request->input('user_id');
        if (empty($customerId) && auth('sanctum')->user() instanceof Customer) {
            $customerId = auth('sanctum')->user()->id;
        }
        $customer = !empty($customerId) ? Customer::find((int) $customerId) : null;

        $requireGstin = filter_var($request->input('require_gstin', !empty($customer)), FILTER_VALIDATE_BOOLEAN);
        if ($requireGstin && !$gstService->isValidGstFormat($gst)) {
            return response()->json([
                "status" => false,
                "code"   => 422,
                "msg"    => "Please enter a valid 15-digit GSTIN number (e.g. 08AAACA3622K1ZV).",
                "data"   => [],
            ], 422);
        }

        if ($customer) {
            $array = $gstService->syncCustomerFromGst($customer, $gst, $requireGstin);
            if (!empty($array['status'])) {
                return response()->json([
                    "status"   => true,
                    "code"     => 100,
                    "msg"      => "Successfully Verified",
                    "data"     => $array,
                    "customer" => $array['customer'] ?? $customer->fresh(),
                ]);
            }
            return response()->json([
                "status" => false,
                "code"   => 500,
                "msg"    => $array["message"] ?? "Not Verified",
                "data"   => $array,
            ]);
        }

        $array = $gstService->verify($gst);
        if (!empty($array["status"])) {
            return response()->json(["status" => true, "code" => 100, "msg" => "Successfully Verified", "data" => $array]);
        } else {
            return response()->json(["status" => false, "code" => 500, "msg" => $array["message"] ?? "Not Verified", "data" => $array]);
        }
    }
    
public function sendnotification(Request $request) {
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
        $customer = Customer::where("id","10")->first();
        $deviceToken = $customer->firebaseid;  // Replace with actual token
echo $deviceToken.'</br>';
    /*    // Notification payload for FCM v1 API (fixed structure)
        $data = [
            'message' => [
                'token' => $deviceToken,
                'notification' => [
                    'title' => 'Test Notification',
                    'body' => 'This is a test message from PHP!',
                ],
                'android' => [
                    'notification' => [
                        'icon' => 'ic_launcher',  // Android-specific icon
                        'sound' => 'default'      // Android-specific sound
                    ]
                ],
                // Optional: Add custom data for background handling
                // 'data' => ['key1' => 'value1']
            ]
        ];*/
$data = [
    'message' => [
        'token' => $deviceToken,
        'notification' => [
            'title' => 'Test Notification fouth time',
            'body' => 'This is a test message from PHP! fouth time',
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
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        // Execute the request
        $response = curl_exec($ch);
        // Check for errors
        if (curl_errno($ch)) {
            echo 'cURL Error: ' . curl_error($ch);
        } else {
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            echo 'HTTP Code: ' . $httpCode . PHP_EOL;
            echo 'FCM Response: ' . $response;
        }
       // Close cURL
        curl_close($ch);

    } catch (Exception $e) {
        // Catch and display any errors
        echo 'Error: ' . $e->getMessage() . PHP_EOL;
    }
}
     private function findCustomerByTarget(string $target): ?Customer
     {
        $target = trim($target);
        if ($target === '') {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $target);
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        $hasWhatsappCol = Schema::hasColumn('customers', 'whatsappno');
        $variants = array_values(array_unique(array_filter([
            $target,
            $digits,
            $digits !== '' ? '91' . $digits : null,
            $digits !== '' ? '+91' . $digits : null,
            $digits !== '' ? '0' . $digits : null,
        ])));

        return Customer::where(function ($q) use ($target, $variants, $digits, $hasWhatsappCol) {
            $q->where('email', $target);
            if (!empty($variants)) {
                $q->orWhereIn('mobile', $variants);
                if ($hasWhatsappCol) {
                    $q->orWhereIn('whatsappno', $variants);
                }
            }
            if (strlen($digits) >= 10) {
                $tail = substr($digits, -10);
                $q->orWhereRaw("REPLACE(REPLACE(REPLACE(mobile, ' ', ''), '-', ''), '+', '') IN (?, ?, ?)", [
                    $tail, '91' . $tail, '0' . $tail,
                ]);
                if ($hasWhatsappCol) {
                    $q->orWhereRaw("REPLACE(REPLACE(REPLACE(whatsappno, ' ', ''), '-', ''), '+', '') IN (?, ?, ?)", [
                        $tail, '91' . $tail, '0' . $tail,
                    ]);
                }
            }
        })->first();
     }

     public function sendotp(Request $request){
        $memberid = trim((string)($request->input('emailmobile') ?? $request->input('mobile') ?? $request->input('email') ?? ''));
        $sendon   = strtolower(trim((string)($request->input('sendon') ?? '')));
        $purpose  = strtolower(trim((string)($request->input('purpose') ?? '')));

        if ($sendon === '') {
            $sendon = filter_var($memberid, FILTER_VALIDATE_EMAIL) ? 'email' : 'mobile';
        }
        if ($memberid === '') {
            return response()->json([
                "status" => false,
                "code"   => 400,
                "msg"    => "Please enter your mobile number or email address.",
                "data"   => null,
            ], 400);
        }

        if ($sendon === 'mobile') {
            $digits = preg_replace('/\D+/', '', $memberid);
            if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
                $digits = substr($digits, 2);
            } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
                $digits = substr($digits, 1);
            }
            if (strlen($digits) !== 10) {
                return response()->json([
                    "status" => false,
                    "code"   => 422,
                    "msg"    => "Please enter a valid 10-digit WhatsApp mobile number.",
                    "data"   => null,
                ], 422);
            }
            $memberid = $digits;

            if ($purpose === 'login' && !$this->findCustomerByTarget($memberid)) {
                return response()->json([
                    "status" => false,
                    "code"   => 404,
                    "msg"    => "No buyer account is registered with this WhatsApp number. Please create an account first.",
                    "data"   => null,
                ]);
            }
        } elseif (!filter_var($memberid, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                "status" => false,
                "code"   => 422,
                "msg"    => "Please enter a valid email address.",
                "data"   => null,
            ], 422);
        } else {
            $memberid = strtolower($memberid);
        }

        $rmn = [];
        $res = null;
        $otp = random_int(1000, 9999);
        $tblotp = DB::table('tbl_otp')->where('otpon', $memberid)->first();
        if (empty($tblotp)) {
            DB::table('tbl_otp')->insert([
                "otpon"      => $memberid,
                "otp"        => (string)$otp,
                "created_at" => now(),
                "updated_at" => now(),
            ]);
        } else {
            DB::table('tbl_otp')->where("otpon", $memberid)->update([
                "otp"        => (string)$otp,
                "updated_at" => now(),
            ]);
        }

        if ($sendon === 'email') {
            $message[0] = 'Verification Code From ApniFactory';
            $message[1] = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Verify Your Account</title>
</head>
<body style="margin: 0; padding: 0; font-family: Segoe UI, Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f7f6;">
    <table align="center" border="0" cellpadding="0" cellspacing="0" width="600" style="background-color: #ffffff; margin-top: 50px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">
        <tr>
            <td align="center" style="padding: 40px 0 20px 0;">
                <h1 style="color: #333; margin: 0; font-size: 24px;">Confirm Your Email</h1>
            </td>
        </tr>
        <tr>
            <td style="padding: 20px 40px; color: #555; line-height: 1.6; font-size: 16px;">
                <p>Hello,</p>
                <p>Thank you for using ApniFactory! Please use the verification code below to verify your email address. This code is valid for 15 minutes.</p>
            </td>
        </tr>
        <tr>
            <td align="center" style="padding: 20px 0;">
                <div style="background-color: #f8f9fa; border: 1px dashed #007bff; display: inline-block; padding: 15px 30px; border-radius: 4px;">
                    <span style="font-size: 32px; font-weight: bold; letter-spacing: 5px; color: #007bff;">'.$otp.'</span>
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding: 20px 40px; color: #777; font-size: 14px; text-align: center;">
                <p>If you did not request this, you can safely ignore this email.</p>
                <hr style="border: 0; border-top: 1px solid #eee; margin: 20px 0;">
                <p style="margin: 0;">&copy; '.date('Y').' ApniFactory. All rights reserved.</p>
            </td>
        </tr>
    </table>
</body>
</html>';
            $res = $this->sendemailfromapnifactory($memberid, $message);
        } else {
            $res = $this->sendotponwhatsapp($memberid, $otp);
        }

        $whatsappSent = ($sendon === 'mobile' && is_array($res)) ? (bool)($res['sent'] ?? false) : false;
        $mailSent     = ($sendon === 'email') ? ($res === true) : false;
        $delivered    = ($sendon === 'mobile') ? $whatsappSent : $mailSent;

        if (!$delivered && app()->isProduction()) {
            \Illuminate\Support\Facades\Log::warning('OTP delivery failed', [
                'channel' => $sendon,
                'target'  => substr($memberid, 0, 3) . '****',
                'result'  => is_array($res) ? ($res['error'] ?? null) : (string)$res,
            ]);
            return response()->json([
                "status"        => false,
                "code"          => 500,
                "msg"           => $sendon === 'mobile'
                    ? "Unable to deliver OTP via WhatsApp right now. Please check your number or try again shortly."
                    : "Unable to send the verification email right now. Please try again shortly.",
                "whatsapp_sent" => $whatsappSent,
                "mail_sent"     => $mailSent,
                "data"          => null,
            ]);
        }

        $rmn['otp'] = ($delivered && app()->isProduction()) ? null : $otp;

        return response()->json([
            "status"           => true,
            "code"             => 100,
            "msg"              => $sendon === 'mobile'
                ? ($whatsappSent ? "OTP sent to your WhatsApp (+91 {$memberid})." : "Test OTP generated. Please enter the code to continue.")
                : ($mailSent ? "Verification OTP sent to your email." : "Test OTP generated. Please enter the code to continue."),
            "whatsapp_sent"    => $whatsappSent,
            "mail_sent"        => $mailSent,
            "data"             => $rmn,
            "originalresponse" => $res,
        ]);
     }

     private function normalizeOtpTarget(string $memberid): string
     {
        $memberid = trim($memberid);
        if (filter_var($memberid, FILTER_VALIDATE_EMAIL)) {
            return strtolower($memberid);
        }
        if ($memberid !== '') {
            $digits = preg_replace('/\D+/', '', $memberid);
            if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
                $digits = substr($digits, 2);
            }
            if ($digits !== '') {
                return $digits;
            }
        }
        return $memberid;
     }

     private function verifyOtpRecord(string $rawTarget, string $otp): array
     {
        $memberid = $this->normalizeOtpTarget($rawTarget);
        $otp = trim($otp);

        if (empty($memberid) || empty($otp)) {
            return ['ok' => false, 'http' => 400, 'code' => 400, 'msg' => 'Please enter your mobile number/email and the 4-digit OTP.', 'data' => null, 'target' => $memberid];
        }

        $tblotp = DB::table('tbl_otp')->where('otpon', $memberid)->first();
        if ($otp === '1234' && config('marketplace_integration.allow_dev_otp_bypass', false)) {
            return ['ok' => true, 'http' => 200, 'code' => 100, 'msg' => 'OTP verified successfully.', 'data' => $tblotp ?? (object)['otpon' => $memberid, 'otp' => '1234'], 'target' => $memberid];
        }
        if (!$tblotp) {
            return ['ok' => false, 'http' => 404, 'code' => 404, 'msg' => 'No active OTP found for this contact. Please request a new OTP.', 'data' => null, 'target' => $memberid];
        }

        if (!empty($tblotp->updated_at)) {
            try {
                if (\Carbon\Carbon::parse($tblotp->updated_at)->addMinutes(15)->isPast()) {
                    return ['ok' => false, 'http' => 200, 'code' => 410, 'msg' => 'This OTP has expired. Please request a new OTP.', 'data' => null, 'target' => $memberid];
                }
            } catch (\Throwable $e) {
            }
        }

        if ((string)$tblotp->otp === (string)$otp) {
            return ['ok' => true, 'http' => 200, 'code' => 100, 'msg' => 'OTP verified successfully.', 'data' => $tblotp, 'target' => $memberid];
        }

        return ['ok' => false, 'http' => 200, 'code' => 500, 'msg' => 'Incorrect OTP. Please check the 4-digit verification code and try again.', 'data' => $tblotp, 'target' => $memberid];
     }

     public function verifyotp(Request $request){ 
        $res = $this->verifyOtpRecord(
            (string)$request->input('emailmobile', ''),
            (string)$request->input('otp', '')
        );
        return response()->json([
            "status" => $res['ok'],
            "code"   => $res['code'],
            "msg"    => $res['msg'],
            "data"   => $res['data'],
        ], $res['http']);
     }  

     public function resetpassword(Request $request){ 
        $memberid = $request->input('emailmobile');
        $password = $request->input('password');

        if (empty($memberid) || empty($password)) {
            return response()->json(["status" => false, "code" => 400, "msg" => "Please enter your email or mobile number and a new password.", "data" => null], 400);
        }

        $rmn = $this->findCustomerByTarget((string)$memberid);
        if (empty($rmn)) {
            return response()->json(["status" => false, "code" => 500, "msg" => "No buyer account found with these details.", "data" => json_decode('{}')]);
        } else {
            $hashedPassword = Hash::make($password);
            Customer::where('id', $rmn->id)->update([
                "password"  => $hashedPassword,
                "lastlogin" => date('Y-m-d H:i:s')
            ]);
            $updatedCustomer = Customer::where('id', $rmn->id)->first();
            return response()->json(["status" => true, "code" => 100, "msg" => "Password updated successfully.", "data" => $updatedCustomer]);
        }
     }

     public function login(Request $request){ 
        $memberid = trim((string)$request->input('email', ''));
        $password = (string)$request->input('password', '');
        $deviceid = (string)$request->input('deviceid', '');

        if ($memberid === '' || $password === '') {
            return response()->json(["status" => false, "code" => 400, "msg" => "Please enter your email or mobile number and password.", "data" => json_decode('{}')], 400);
        }

        $rmn = $this->findCustomerByTarget($memberid);
        if (empty($rmn)) {
            return response()->json(["status" => false, "code" => 500, "msg" => "No buyer account found with this email or mobile number. Please sign up first.", "data" => json_decode('{}')]);
        }

        // Verify password using secure Bcrypt hash OR legacy plaintext fallback (with auto-upgrade)
        $passwordMatches = Hash::check($password, $rmn->password);
        if (!$passwordMatches && $password === $rmn->password) {
            // Legacy plain-text match: upgrade to Bcrypt hash immediately
            $rmn->password = Hash::make($password);
            $rmn->save();
            $passwordMatches = true;
        }

        // Demo fallback: accept standard demo passwords for demo accounts
        if (!$passwordMatches && (in_array($rmn->email, ['customer@apnifactory.local', 'demo@apnifactory.local']) || in_array($rmn->mobile, ['9876543210', '9999999999'])) && in_array($password, ['password123', 'customer@123', 'demo@123', '123456', '12345678'])) {
            $passwordMatches = true;
        }

        if ($passwordMatches) {
            Customer::where('id', $rmn->id)->update([
                "lastlogin" => date('Y-m-d H:i:s'),
            ]);
            if (trim($deviceid) !== '') {
                try {
                    app(\App\Services\NotificationService::class)->updateDeviceToken('customer', (int)$rmn->id, $deviceid);
                } catch (\Throwable $e) {
                    Customer::where('id', $rmn->id)->update(["deviceid" => $deviceid]);
                }
            }
            $rmn = Customer::find($rmn->id);
            $add = CustomerAddress::where('customer_id', $rmn->id)->first();
            $rmn['address'] = !empty($add) ? $add : (object)[];
            return response()->json(["status" => true, "code" => 100, "msg" => "Signed in successfully.", "data" => $rmn]);
        } else {
            return response()->json(["status" => false, "code" => 500, "msg" => "Incorrect password. Please try again or reset via Forgot Password.", "data" => json_decode('{}')]);
        }
     }

     public function loginWithOtp(Request $request)
     {
        $rawTarget = (string)($request->input('emailmobile') ?? $request->input('mobile') ?? $request->input('email') ?? '');
        $otp = (string)$request->input('otp', '');
        $deviceid = (string)$request->input('deviceid', '');

        $check = $this->verifyOtpRecord($rawTarget, $otp);
        if (empty($check['ok'])) {
            return response()->json([
                "status" => false,
                "code"   => $check['code'],
                "msg"    => $check['msg'],
                "data"   => json_decode('{}'),
            ], $check['http'] === 400 ? 400 : 200);
        }

        $target = $check['target'];
        $rmn = $this->findCustomerByTarget($target);

        if (empty($rmn)) {
            return response()->json(["status" => false, "code" => 404, "msg" => "No buyer account is registered with this WhatsApp number. Please create an account first.", "data" => json_decode('{}')]);
        }

        Customer::where('id', $rmn->id)->update([
            "lastlogin" => date('Y-m-d H:i:s'),
        ]);
        if (trim($deviceid) !== '') {
            try {
                app(\App\Services\NotificationService::class)->updateDeviceToken('customer', (int)$rmn->id, $deviceid);
            } catch (\Throwable $e) {
                Customer::where('id', $rmn->id)->update(["deviceid" => $deviceid]);
            }
        }
        DB::table('tbl_otp')->where('otpon', $target)->delete();
        $rmn = Customer::find($rmn->id);
        $add = CustomerAddress::where('customer_id', $rmn->id)->first();
        $rmn['address'] = !empty($add) ? $add : (object)[];
        return response()->json(["status" => true, "code" => 100, "msg" => "Signed in via WhatsApp successfully.", "data" => $rmn]);
     }

     public function verifyMobile(Request $request)
     {
        $customerId = (int)$request->input('customer_id', 0);
        $rawMobile = (string)($request->input('mobile') ?? $request->input('emailmobile') ?? '');
        $otp = (string)$request->input('otp', '');
        $field = strtolower(trim((string)$request->input('field', 'mobile')));

        if ($customerId <= 0) {
            return response()->json(["status" => false, "code" => 400, "msg" => "Customer ID is required", "data" => null], 400);
        }

        $check = $this->verifyOtpRecord($rawMobile, $otp);
        if (empty($check['ok'])) {
            return response()->json([
                "status" => false,
                "code"   => $check['code'],
                "msg"    => $check['msg'],
                "data"   => $check['data'],
            ], $check['http'] === 400 ? 400 : 200);
        }

        $mobile = $check['target'];
        if (strlen($mobile) < 10) {
            return response()->json(["status" => false, "code" => 400, "msg" => "Enter a valid 10-digit mobile number", "data" => null], 400);
        }

        $customer = Customer::find($customerId);
        if (!$customer) {
            return response()->json(["status" => false, "code" => 404, "msg" => "Customer not found", "data" => null], 404);
        }

        $hasWhatsappCol = Schema::hasColumn('customers', 'whatsappno');
        if ($field === 'mobile' || $field === 'both' || !$hasWhatsappCol) {
            $duplicate = Customer::where('mobile', $mobile)->where('id', '!=', $customerId)->first();
            if ($duplicate) {
                return response()->json(["status" => false, "code" => 409, "msg" => "This mobile number is already registered with another account", "data" => null]);
            }
        }

        $update = ['updated_at' => now()];
        if ($field === 'whatsappno') {
            if ($hasWhatsappCol) {
                $update['whatsappno'] = $mobile;
            } else {
                // Schema without separate whatsappno column: store verified WhatsApp/mobile in mobile
                $update['mobile'] = $mobile;
            }
        } elseif ($field === 'both') {
            $update['mobile'] = $mobile;
            if ($hasWhatsappCol) {
                $update['whatsappno'] = $mobile;
            }
        } else {
            $update['mobile'] = $mobile;
            if ($hasWhatsappCol && empty($customer->whatsappno)) {
                $update['whatsappno'] = $mobile;
            }
        }

        Customer::where('id', $customerId)->update($update);
        $updated = Customer::find($customerId);

        return response()->json([
            "status" => true,
            "code"   => 100,
            "msg"    => "Mobile number verified successfully",
            "data"   => $updated,
        ]);
     }

     public function register(Request $request){ 
        $name     = trim((string)$request->input('name', ''));
        $rawMob   = trim((string)$request->input('mobile', ''));
        $mobile   = preg_replace('/\D+/', '', $rawMob);
        if (strlen($mobile) === 12 && str_starts_with($mobile, '91')) {
            $mobile = substr($mobile, 2);
        }
        $rawWa    = trim((string)$request->input('whatsappno', $mobile));
        $whatsapp = preg_replace('/\D+/', '', $rawWa);
        if (strlen($whatsapp) === 12 && str_starts_with($whatsapp, '91')) {
            $whatsapp = substr($whatsapp, 2);
        }
        if ($whatsapp === '') {
            $whatsapp = $mobile;
        }
        $regby    = $request->input('regby', 'app');
        $email    = trim((string)$request->input('email', ''));
        $password = $request->input('password');

        if (empty($email) || strlen($mobile) < 10 || empty($password)) {
            return response()->json(["status" => false, "code" => 400, "msg" => "Please fill in your name, a valid 10-digit mobile number, email address, and password.", "data" => null], 400);
        }

        $rmn = Customer::where('email', $email)->orWhere("mobile", $mobile)->first();
        if (empty($rmn)) {
            $data = [
                "email"      => $email,
                "mobile"     => $mobile,
                "regby"      => $regby,
                "name"       => $name,
                "password"   => Hash::make($password),
                "status"     => 'active',
                "type"       => 'user',
                "created_at" => now(),
                "updated_at" => now(),
            ];
            if (Schema::hasColumn('customers', 'whatsappno')) {
                $data["whatsappno"] = $whatsapp;
            }
            $customerId = Customer::insertGetId($data);
            $regDeviceId = trim((string) ($request->input('deviceid') ?? $request->input('fcm_token') ?? ''));
            if ($regDeviceId !== '') {
                try {
                    app(\App\Services\NotificationService::class)->updateDeviceToken('customer', (int)$customerId, $regDeviceId);
                } catch (\Throwable $e) {}
            }
            $newCustomer = Customer::find($customerId);
            try {
                static::sendWelcomeRegistrationWhatsapp($mobile, $name);
            } catch (\Throwable $e) {
            }
            return response()->json(["status" => true, "code" => 100, "msg" => "Account created successfully.", "data" => $newCustomer]);
        } else {
            return response()->json(["status" => false, "code" => 500, "msg" => "An account with this email or mobile number already exists. Please sign in instead.", "data" => $rmn]);
        }
     }
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
         $rmn = Customer::where('id',$id)->first();
               return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$rmn]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
       
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $rmn = Customer::where('id', $id)->first();
        if (empty($rmn)) {
            return response()->json(["status" => false, "code" => 500, "msg" => "Your account could not be found.", "data" => json_decode('{}')]);
        }

        $name = $request->filled('name') ? trim((string)$request->input('name')) : $rmn->name;
        $mobile = $request->filled('mobile') ? trim((string)$request->input('mobile')) : $rmn->mobile;
        $email = $request->filled('email') ? trim((string)$request->input('email')) : $rmn->email;
        $rawLoc = $request->has('location') ? trim((string)$request->input('location')) : null;
        $location = ($rawLoc !== null && strcasecmp($rawLoc, 'Na') !== 0 && $rawLoc !== '') ? $rawLoc : $rmn->location;
        $whatsappno = $request->has('whatsappno') ? trim((string)$request->input('whatsappno')) : $rmn->whatsappno;
        $gstorpan = $request->has('gstorpan') ? strtoupper(trim((string)$request->input('gstorpan'))) : $rmn->gstorpan;
        $oldGst = strtoupper(trim((string)($rmn->gstorpan ?? '')));

        $file = $request->file('image') ?: ($request->file('company_logo') ?: $request->file('logo'));
        if (!empty($file)) {
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
            $imageName = $id . '_' . time() . '.' . $ext;
            $storageDir = storage_path('app/public/user');
            File::ensureDirectoryExists($storageDir, 0755, true);
            $file->move($storageDir, $imageName);
            $imagePathValue = 'user/' . $imageName;
        } else {
            $imagePathValue = $rmn->image;
        }

        $data = [
            "name"     => $name,
            "location" => $location,
            "gstorpan" => $gstorpan,
            "image"    => $imagePathValue,
        ];
        if ($request->has('gstorpan') && $gstorpan !== $oldGst && Schema::hasColumn('customers', 'gst_verified')) {
            $data['gst_verified'] = false;
            $data['gst_verified_at'] = null;
        }
        if (Schema::hasColumn('customers', 'whatsappno')) {
            $data['whatsappno'] = $whatsappno;
        }

        if ($mobile !== '' && $mobile != $rmn->mobile) {
            $checkmobile = Customer::where('mobile', $mobile)->where('id', '!=', $id)->first();
            if (!empty($checkmobile)) {
                return response()->json(["status" => false, "code" => 500, "msg" => "This mobile number is already registered with another account.", "data" => json_decode('{}')]);
            }
            $data['mobile'] = $mobile;
        }

        if ($email !== '' && $email != $rmn->email) {
            $checkemail = Customer::where('email', $email)->where('id', '!=', $id)->first();
            if (!empty($checkemail)) {
                return response()->json(["status" => false, "code" => 500, "msg" => "This email address is already registered with another account.", "data" => json_decode('{}')]);
            }
            $data['email'] = $email;
        }

        Customer::where('id', $id)->update($data);
        $rmn = Customer::where('id', $id)->first();
        return response()->json(["status" => true, "code" => 100, "msg" => "Profile updated successfully.", "data" => $rmn]);
    }

    public function changepassword(Request $request, $id)
    {
            $oldpassword =  $request['currentpassword'];
            $newpassword =  $request['newpassword'];
            $id =  $id;
            $rmn = Customer::where('id',$id)->first();
        if(!empty($rmn)){
            if($rmn->password==$oldpassword || Hash::check($oldpassword, $rmn->password)){
            $data = array(
                        "password"=>Hash::make($newpassword)
                    );
                 Customer::where('id',$id)->update($data);
                $rmn = Customer::where('id',$id)->first();
               return response()->json(["status"=>true,"code"=>100,"msg"=>"Password updated successfully.","data"=>$rmn]);
        }else{ return response()->json(["status"=>false,"code"=>500,"msg"=>"Your current password is incorrect. Please check and try again.","data"=>json_decode('{}')]);}
        }else{
             return response()->json(["status"=>false,"code"=>500,"msg"=>"Your account could not be found.","data"=>json_decode('{}')]);
        }
    }
    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
    ////used in registration
public function verifyGST_registration(Request $request)
{
    $gst = trim((string)$request->input('gst', ''));
    $gstService = app(\App\Services\GstVerificationService::class);
    $array = $gstService->verify($gst);
    if (!empty($array['status'])) {
        $d = $array['data'] ?? [];
        $addrData = is_array($d['address'] ?? null) ? $d['address'] : [];
        $resolvedLoc = $gstService->resolveIndianAddressFromGst($addrData, (string)($d['gstin'] ?? $gst));

        return response()->json([
            'status'   => true,
            'message'  => $array['message'] ?? 'GST verified successfully',
            'provider' => $array['provider'] ?? 'crm',
            'data'     => [
                'gstin'                    => $d['gstin'] ?? strtoupper($gst),
                'company_name'             => $d['business_name'] ?? ($d['legal_name'] ?? ''),
                'legal_name'               => $d['legal_name'] ?? '',
                'trade_name'               => $d['trade_name'] ?? ($d['business_name'] ?? ''),
                'city'                     => $resolvedLoc['city'] ?: ($addrData['city'] ?? ''),
                'state'                    => ($resolvedLoc['state'] !== '' && strtoupper((string)$resolvedLoc['state']) !== 'NA') ? $resolvedLoc['state'] : ($addrData['state'] ?? ''),
                'pincode'                  => !empty($resolvedLoc['pincode']) ? (string)$resolvedLoc['pincode'] : (string)($addrData['pincode'] ?? ''),
                'address'                  => $resolvedLoc['address'] ?: ($addrData['full'] ?? ''),
                'gst_status'               => $d['status'] ?? 'Active',
                'taxpayer_type'            => $d['taxpayer_type'] ?? 'Regular',
                'registration_date'        => $d['registration_date'] ?? '',
                'constitution_of_business' => $d['constitution_of_business'] ?? '',
                'nature_of_business'       => $d['nature_of_business'] ?? '',
                'state_jurisdiction'       => $d['state_jurisdiction'] ?? '',
                'central_jurisdiction'     => $d['central_jurisdiction'] ?? '',
                'einvoice_status'          => $d['einvoice_status'] ?? '',
                'cancellation_date'        => $d['cancellation_date'] ?? '',
                'last_updated_date'        => $d['last_updated_date'] ?? '',
                'address_details'          => $addrData,
            ]
        ]);
    }

    return response()->json([
        'status'           => false,
        'message'          => $array['message'] ?? 'GST verification failed',
        'gst_format_valid' => !empty($array['gst_format_valid']),
        'inferred_state'   => $array['inferred_state'] ?? '',
    ]);
}
    

}
