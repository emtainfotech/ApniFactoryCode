<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use App\Models\User;
use App\Models\Company;
use App\Models\CompanyAuditLog;
use App\Models\MainCategory;
use App\Services\GstVerificationService;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

use App\Helper\Helper;
use App\Traits\WhatsappTraits;

class RegisterController extends Controller
{
    use RegistersUsers;
    use WhatsappTraits;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
   // protected $redirectTo = RouteServiceProvider::HOME;
protected function redirectTo()
{
    if (auth()->user()->id == 1) {
        return '/admin/dashboard';
    }
    return '/seller/dashboard';
}
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }
    
    public function showRegistrationForm()
    {
        // Fetch active main categories (supports both 'Active' and legacy '1' statuses)
        $mainCategories = MainCategory::whereIn('status', ['Active', 'active', '1', 1])
            ->orderBy('sequence')
            ->orderBy('name')
            ->get();

        if ($mainCategories->isEmpty()) {
            $mainCategories = MainCategory::orderBy('sequence')->orderBy('name')->get();
        }

        return view('auth.register', compact('mainCategories'));
    }

    protected function validator(array $data)
    {
        return Validator::make($data, [
            'category_id' => ['required', 'integer', 'exists:main_categories,id'],
            'name' => ['required', 'string', 'max:255', 'unique:users'],
            'cmpname' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'mobile' => ['required', 'string', 'min:10'], // Adjust regex if specific format needed
            ///'crnno' => ['required', 'string', 'max:50'],
            'gstno' => ['required', 'string', 'min:15', 'max:15'], // GST is usually 15 chars
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:15'],
            'address' => ['nullable', 'string', 'max:1000'],
            'terms' => ['required', 'accepted'], // Enforces terms checkbox
        ]);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @param  array  $data
     * @return \App\Models\User
     */
    protected function create(array $data)
    {
        // 1. Create the User
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
        
        // 2. Create the Company associated with the user and auto-populate all GST API details
        $crn = trim((string) ($data['crnno'] ?? ''));
        if ($crn === '') {
            $crn = 'NA';
        }
        $gstNo = strtoupper(trim((string) ($data['gstno'] ?? '')));

        $gstAttrs = [];
        $gstVerified = false;
        $gstProvider = null;
        if ($gstNo !== '') {
            try {
                $gstService = app(GstVerificationService::class);
                $gstRes = $gstService->verify($gstNo);
                if (!empty($gstRes['status'])) {
                    $gstVerified = true;
                    $gstProvider = (string) ($gstRes['provider'] ?? 'crm');
                    $gstAttrs = $gstService->extractCompanyAttributesFromGstResult($gstRes);
                }
            } catch (\Throwable $e) {
                $gstAttrs = [];
            }
        }

        $submittedAddress = trim((string) ($data['address'] ?? ''));
        $submittedState = trim((string) ($data['state'] ?? ''));
        $submittedCity = trim((string) ($data['city'] ?? ''));
        $submittedPin = preg_replace('/\D+/', '', (string) ($data['pincode'] ?? ''));

        $cmpary = array_merge($gstAttrs, [
            'name'            => trim((string) $data['cmpname']) ?: ($gstAttrs['name'] ?? ($gstAttrs['gst_legal_name'] ?? 'Seller Factory')),
            'email'           => $data['email'],
            'mobile'          => $data['mobile'],
            'crn'             => $crn,
            'gst'             => $gstNo,
            'city'            => !empty($gstAttrs['city']) ? $gstAttrs['city'] : $submittedCity,
            'state'           => (!empty($gstAttrs['state']) && strtoupper((string)$gstAttrs['state']) !== 'NA') ? $gstAttrs['state'] : ($submittedState !== '' ? $submittedState : 'NA'),
            'pincode'         => !empty($gstAttrs['pincode']) ? (int) $gstAttrs['pincode'] : ($submittedPin !== '' ? (int) $submittedPin : 0),
            'address'         => !empty($gstAttrs['address']) ? $gstAttrs['address'] : ($submittedAddress !== '' ? $submittedAddress : null),
            'user_id'         => $user->id,
            'status'          => '0',
            'allow_purchase'  => false,
            'minordervalue'   => '9999',
            'maincategory_id' => $data['category_id'],
        ]);

        try {
            if (Schema::hasTable('companies')) {
                $existingCols = array_flip(Schema::getColumnListing('companies'));
                $cmpary = array_intersect_key($cmpary, $existingCols);
            }
        } catch (\Throwable $e) {
        }

        $company = Company::create($cmpary);

        if ($gstVerified && $company) {
            try {
                CompanyAuditLog::logChange(
                    $company->id,
                    'gst_verification_sync',
                    'GST Verified & Synced at Registration',
                    "Auto-fetched GST details via {$gstProvider} during factory registration ({$company->city}, {$company->state} - {$company->pincode}).",
                    [],
                    array_intersect_key($cmpary, array_flip(['gst', 'address', 'city', 'state', 'pincode', 'gst_legal_name', 'gst_status', 'gst_taxpayer_type', 'gst_registration_date']))
                );
            } catch (\Throwable $e) {
            }
        }
        $msg = 'Welcome To ApniFactory Family! Login Email: ' . $data['email'] . ' | Company: ' . $data['cmpname'];
        Helper::addnotificationindb($user->id, 'seller', 'Welcome To Apnifactory', $msg);

        try {
            if (!empty($data['mobile'])) {
                static::sendWhatsappTextMessage(
                    (string)$data['mobile'],
                    "Welcome to ApniFactory, {$data['name']}!\nYour Seller Account for {$data['cmpname']} (GST: {$data['gstno']}) is registered.\nLogin: " . url('/login'),
                    'seller_registration_welcome'
                );
            }
            $this->sendemailfromapnifactory($data['email'], [
                'Welcome to ApniFactory Seller Portal',
                "<h2>Welcome to ApniFactory, {$data['name']}!</h2><p>Your seller account for <strong>{$data['cmpname']}</strong> has been registered.</p><p>Login URL: <a href='" . url('/login') . "'>" . url('/login') . "</a></p>",
            ]);
        } catch (\Throwable $e) {
        }

        return $user;
    }
}

