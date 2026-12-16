<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use App\Models\User;
use App\Models\Company;
use App\Models\MainCategory;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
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
        
        // 2. Create the Company associated with the user
        $crn = trim((string) ($data['crnno'] ?? ''));
        if ($crn === '') {
            $crn = 'NA';
        }
        $cmpary = array(
            'name' => $data['cmpname'],
            'email' => $data['email'],
            'mobile' => $data['mobile'],
            'crn' => $crn,
            'gst' => $data['gstno'],
            'city' => $data['city'],
            'user_id' => $user->id,
            'status' => '1',
            'minordervalue' => '9999',
            'maincategory_id'=>$data['category_id']
        );
        
        Company::create($cmpary);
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

