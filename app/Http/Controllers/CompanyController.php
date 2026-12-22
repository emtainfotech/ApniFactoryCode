<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Auth;
use DB;
use Illuminate\Support\Facades\Hash;

use App\Models\CompanyAuditLog;
use App\Services\GstVerificationService;
use App\Services\ImageContactModerationService;
use App\Traits\WhatsappTraits;

class CompanyController extends Controller
{
    use WhatsappTraits;
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
     public function updateImage(Request $request)
    {
        // 1. Validate the incoming file & dimensions/contact rules
        $request->validate([
            'profile_picture' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048', // max 2MB
        ]);

        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');
            $moderation = app(ImageContactModerationService::class)->inspectUploadedFile(
                $file,
                'logo',
                $request->input('ocr_text')
            );
            if (empty($moderation['allowed'])) {
                return response()->json([
                    'success' => false,
                    'message' => $moderation['message'] ?? 'Image rejected.',
                ], 422);
            }

            $filename = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
            
            // Move file to storage/app/public/product directory
            $file->move('storage/app/public/product', $filename);
            $photoPath = 'product/' . $filename;

            // Update parent seller / company logo record (works for both owner and active staff)
            $authUser = Auth::user();
            $sellerUserId = $authUser && method_exists($authUser, 'resolveSellerUserId')
                ? $authUser->resolveSellerUserId()
                : (int) Auth::id();
            $company = ($authUser && method_exists($authUser, 'resolveSellerCompany') ? $authUser->resolveSellerCompany() : null)
                ?: Company::where('user_id', $sellerUserId)->first();
            $user = User::find($sellerUserId) ?: $authUser;
            $oldPhoto = $user?->profilephoto;
            if ($user) {
                $user->profilephoto = $photoPath;
                $user->save();
            }

            // Log change
            if ($company) {
                $company->logo = $photoPath;
                $company->save();

                CompanyAuditLog::logChange(
                    $company->id,
                    'profile_update',
                    'Profile Photo / Logo Updated',
                    "User {$authUser->name} updated their 500x500 profile logo.",
                    ['old_photo' => $oldPhoto],
                    ['new_photo' => $photoPath]
                );
            }

            return response()->json([
                'success'   => true,
                'message'   => 'Company logo updated successfully!',
                'image_url' => \App\Helper\Helper::imageUrl($photoPath),
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No image file uploaded.'
        ], 400);
    }

    public function  update_restrictedcity(Request $request){
            $city = json_encode($request->get('city'));
            $sellerUserId = Auth::user()->resolveSellerUserId();
            $rt = Company::where('user_id', $sellerUserId)->update(["restricted_city"=>$city]);
              return back()->withErrors(["Cities Successfully Updated"]);
      }
      public function  restrictedcity(){
     $sellerUserId = Auth::user()->resolveSellerUserId();
     $rt = Company::where('user_id', $sellerUserId)->first();
     if(!empty($rt->restricted_city)){    $cityy = json_decode($rt->restricted_city,true); }else{$citty = '';}
            $html='';
       $onlystate = DB::table("india_pincode")->select('state')->groupBy('state')->orderBy("state", "asc")->get();
           foreach($onlystate as $key=>$st){
            $html .= '<div class="accordion-item">
    <h2 class="accordion-header" id="headingOne">
      <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne'.$key.'"  aria-controls="collapseOne'.$key.'">
       '.$st->state.' </button>
    </h2>
    <div id="collapseOne'.$key.'" class="accordion-collapse collapse " aria-labelledby="headingOne" data-bs-parent="#accordionExample">
      <div class="accordion-body">';
                 $city = DB::table("india_pincode")->select('city')->where('state',$st->state)->groupBy('city')->get();
                 foreach($city as $ct){
                     if(!empty($rt->restricted_city)){  
                         if (in_array($ct->city, $cityy))  {  $ch = 'checked';  }else  {  $ch = '';  }
                     }else  {  $ch = '';  }
                      $html .= '<li><input type="checkbox" name="city[]" value="'.$ct->city.'" class="allcitycheck'.$key.'" '.$ch.'>'.$ct->city.'</li>';
                 }
                 $html .=  ' </div>
    </div>
  </div>';
           }
          $data['html'] = $html;
        $data['title'] = 'Restricted Cities';
        return view('seller.citynotallow',$data);
      }
     public function profile_sellerview()
    {  
        $authUser = Auth::user();
        $sellerUserId = $authUser->resolveSellerUserId();
        $company = Company::with('maincategory')->where('user_id', $sellerUserId)->first()
            ?: $authUser->resolveSellerCompany();
        if (!$company) {
            $company = new Company();
            $company->name = $authUser->name;
            $company->email = $authUser->email;
            $company->mobile = $authUser->phone ?? $authUser->mobile ?? '';
        }
        $gstUpper = strtoupper(trim((string) ($company->gst ?? '')));
        $extractedPan = strlen($gstUpper) === 15 ? substr($gstUpper, 2, 10) : '';
        $moderation = app(ImageContactModerationService::class);

        $data['detail'] = $company;
        $data['title'] = 'Company Profile';
        $data['extractedPan'] = $extractedPan;
        $data['mainCategoryName'] = $company->maincategory?->name ?? (\App\Helper\Helper::getmaincatname($company->maincategory_id) ?: 'N/A');
        $data['allowSellerBannerUpload'] = $moderation->isSellerBannerUploadEnabled();
        $data['contactModerationEnabled'] = $moderation->isContactModerationEnabled();
        return view('seller.profile', $data);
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
     * @param  \App\Models\Company  $company
     * @return \Illuminate\Http\Response
     */
    public function show(Company $company)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Company  $company
     * @return \Illuminate\Http\Response
     */
    public function edit(Company $company)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Company  $company
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Company $company)
    {
        $user = Auth::user();
        $sellerUserId = $user->resolveSellerUserId();
        $detail = Company::where('user_id', $sellerUserId)->firstOrFail();

        if($request->action == 'minordervalue'){
            $oldMin = $detail->minordervalue;
            $newMin = $request->input('minvalue');
            $detail->update(["minordervalue" => $newMin]);

            CompanyAuditLog::logChange(
                $detail->id,
                'min_order_value_change',
                'Minimum Order Value Updated',
                "Changed minimum order threshold from ₹" . number_format((float)$oldMin, 2) . " to ₹" . number_format((float)$newMin, 2),
                ['old_minordervalue' => $oldMin],
                ['new_minordervalue' => $newMin]
            );

            return redirect()->back()->with('success', 'Minimum order value updated successfully!');
        }

        if ($request->action == 'contact_gst_update') {
            $newMobile = preg_replace('/\D+/', '', (string)$request->input('mobile', $detail->mobile));
            $newGst = strtoupper(trim((string)$request->input('gst', $detail->gst)));
            $otpCode = trim((string)$request->input('otp', ''));

            if ($newMobile !== '' && $newMobile !== preg_replace('/\D+/', '', (string)$detail->mobile)) {
                if ($otpCode === '') {
                    return redirect()->back()->withErrors(['OTP verification is required when changing your WhatsApp/Mobile number.']);
                }
                $tblOtp = DB::table('tbl_otp')->where('otpon', $newMobile)->where('otp', $otpCode)->orderBy('id', 'desc')->first();
                if (!$tblOtp) {
                    return redirect()->back()->withErrors(['Invalid OTP for the new mobile number.']);
                }
            }

            $gstSyncedAttrs = [];
            if ($newGst !== '' && $newGst !== strtoupper((string)$detail->gst)) {
                $gstRes = app(GstVerificationService::class)->verify($newGst);
                if (empty($gstRes['status'])) {
                    return redirect()->back()->withErrors(['GST Verification Failed: ' . ($gstRes['message'] ?? 'Invalid GSTIN')]);
                }
                $gstSyncedAttrs = app(GstVerificationService::class)->extractCompanyAttributesFromGstResult($gstRes, $detail);
            }

            $detail->update(array_merge($gstSyncedAttrs, [
                'mobile' => $newMobile ?: $detail->mobile,
                'gst'    => $newGst ?: $detail->gst,
            ]));

            CompanyAuditLog::logChange(
                $detail->id,
                'profile_update',
                'Contact / GST Updated',
                'Seller updated verified WhatsApp/Mobile or GSTIN.',
                ['mobile' => $detail->mobile],
                ['mobile' => $newMobile, 'gst' => $newGst]
            );

            return redirect()->back()->with('success', 'Company Contact & GST details updated successfully!');
        }

        if($request->action == 'passwordupdate'){
            $request->validate([
                'currentpassword' => 'required|string',
                'newpassword'     => 'required|string|min:6',
            ]);

            if (!Hash::check($request->currentpassword, $user->password)) {
                return back()->withErrors(['current_password' => 'Your current password is incorrect. Please check and try again.']);
            }

            $user->update([
                'password' => Hash::make($request->newpassword)
            ]);

            CompanyAuditLog::logChange(
                $detail->id,
                'profile_update',
                'Password Changed',
                "Seller account password was updated successfully."
            );

            return back()->with('success', 'Password updated successfully!');
        }

        // Handle Banner Upload (Admin-only by default unless enabled in Integration Settings with contact moderation)
        if ($request->input('action') === 'update_banner') {
            $moderation = app(ImageContactModerationService::class);
            if (!$moderation->isSellerBannerUploadEnabled()) {
                return redirect()->back()->withErrors([
                    'Store Banner uploads are disabled for sellers and can only be uploaded from the Admin Panel (1000 × 500 px).'
                ]);
            }

            $request->validate([
                'banner_image' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048', // 2MB Max
            ]);
            if ($request->hasFile('banner_image')) {
                $file = $request->file('banner_image');
                $inspection = $moderation->inspectUploadedFile($file, 'banner', $request->input('ocr_text'));
                if (empty($inspection['allowed'])) {
                    return redirect()->back()->withErrors([$inspection['message'] ?? 'Store Banner rejected.']);
                }

                $filename = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
                $file->move('storage/app/public/product', $filename);

                $oldBanner = $detail->photo;
                if ($detail->photo && file_exists('storage/app/public/' . $detail->photo)) {
                    @unlink('storage/app/public/' . $detail->photo);
                }
                $detail->photo = 'product/'.$filename;
                $detail->save();

                CompanyAuditLog::logChange(
                    $detail->id,
                    'banner_update',
                    'Store Banner Updated',
                    "Seller uploaded a new 1000x500 store banner.",
                    ['old_banner' => $oldBanner],
                    ['new_banner' => 'product/'.$filename]
                );

                return redirect()->back()->with('success', 'Store Banner updated successfully!');
            }
        }

        // Handle Logo Upload (Strictly 500x500 + Contact Info Detection)
        if ($request->input('action') === 'update_logo') {
            $request->validate([
                'company_logo' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048', // 2MB Max
            ]);

            if ($request->hasFile('company_logo')) {
                $file = $request->file('company_logo');
                $moderation = app(ImageContactModerationService::class);
                $inspection = $moderation->inspectUploadedFile($file, 'logo', $request->input('ocr_text'));
                if (empty($inspection['allowed'])) {
                    return redirect()->back()->withErrors([$inspection['message'] ?? 'Company Logo rejected.']);
                }

                $filename = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
                $file->move('storage/app/public/product', $filename);

                $oldLogo = $detail->logo;
                if ($detail->logo && file_exists('storage/app/public/' . $detail->logo)) {
                    @unlink('storage/app/public/' . $detail->logo);
                }
                $detail->logo = 'product/'.$filename;
                $detail->save();
                User::where("id", $user->id)->update(["profilephoto" => 'product/'.$filename]);

                CompanyAuditLog::logChange(
                    $detail->id,
                    'profile_update',
                    'Company Logo Updated',
                    "Seller updated their 500x500 brand logo.",
                    ['old_logo' => $oldLogo],
                    ['new_logo' => 'product/'.$filename]
                );

                return redirect()->back()->with('success', 'Company Logo updated successfully!');
            }
        }

        return redirect()->back()->withErrors('Invalid action.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Company  $company
     * @return \Illuminate\Http\Response
     */
    public function destroy(Company $company)
    {
        //
    }
}
