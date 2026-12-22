<?php

namespace App\Http\Controllers;
use App\Traits\WhatsappTraits;
use App\Models\Company;
use Illuminate\Http\Request;
use App\Models\BankDetails;
use Auth;
use DB;
use App\Helper\Helper;
class BankDetailsController extends Controller
{   use WhatsappTraits;
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $authUser = Auth::user();
        $sellerUserId = ($authUser && method_exists($authUser, 'resolveSellerUserId'))
            ? $authUser->resolveSellerUserId()
            : (int) Auth::user()->id;
        $banklist = BankDetails::where('user_id', $sellerUserId)->get();
        if(!empty($banklist[0])){$data["first"]=$banklist[0];}else{ $data["first"]='';}
        // if(!empty($banklist[1])){$data["second"]=$banklist[1];}else{ $data["second"]='';}
         $data['title'] = 'Bank Details';
         $data['otpsend']=0;
         /////otp send to registed mobile
        $cmpid = Company::where("user_id", $sellerUserId)->first();
        if(empty($cmpid)){
          
             return back()->withErrors(["Please Registered Your Company And its Mobile Number"]);
        }
         $mobile = $cmpid->mobile ?? '';
         $email  = $cmpid->email ?: ($authUser->email ?? '');
         $otpsend = $request->input('otpsend', $_GET['otpsend'] ?? null);
         $getotp = trim((string)$request->input('otp', $_GET['otp'] ?? ''));
         $channel = strtolower(trim((string)$request->input('channel', 'whatsapp')));

         $data['seller_mobile'] = $mobile;
         $data['seller_email']  = $email;
         $data['otp_channel']   = $channel;

         if (!empty($otpsend) && (int)$otpsend === 3) {
             $otp = random_int(1000, 9999);
             $target = ($channel === 'email' && !empty($email)) ? $email : $mobile;

             if (empty($target)) {
                 return back()->withErrors(['No registered mobile or email found for OTP verification.']);
             }

             DB::table('tbl_otp')->updateOrInsert(
                 ['otpon' => $target],
                 ['otpon' => $target, 'otp' => (string)$otp, 'updated_at' => now(), 'created_at' => now()]
             );

             if ($channel === 'email') {
                 $mailResult = $this->sendemailfromapnifactory($target, [
                     'Bank Details Verification OTP - ApniFactory',
                     "<p>Hello,</p><p>Use this OTP to unlock Bank Details updates on ApniFactory: <strong style='font-size:24px;'>{$otp}</strong></p><p>Valid for 15 minutes.</p>",
                 ]);
                 if ($mailResult === true) {
                     $data['otpsend'] = 2;
                     $data['otp_target_label'] = "Email ({$target})";
                 } else {
                     return back()->withErrors(['Unable to send verification email right now. Please try again shortly or verify using WhatsApp OTP.']);
                 }
             } else {
                 $waRes = $this->sendotponwhatsapp($target, $otp);
                 if (!empty($waRes['sent'])) {
                     $data['otpsend'] = 2;
                     $data['otp_target_label'] = "WhatsApp (+91 {$target})";
                 } else {
                     return back()->withErrors(['Unable to send WhatsApp OTP right now. Please try verifying via Email OTP instead.']);
                 }
             }
         }

         if (!empty($otpsend) && (int)$otpsend === 2) {
             $target = ($channel === 'email' && !empty($email)) ? $email : $mobile;
             $tbl = DB::table('tbl_otp')
                 ->whereIn('otpon', array_filter([$target, $mobile, $email]))
                 ->where('otp', $getotp)
                 ->orderBy('id', 'desc')
                 ->first();
             if (!empty($tbl)) {
                 $data['otpsend'] = 1;
             } else {
                 $data['otpsend'] = 2;
                 $data['otp_error'] = 'Invalid OTP. Please check and try again.';
             }
         }
        return view('seller.bank-detail',$data);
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
        $authUser = Auth::user();
        $sellerUserId = ($authUser && method_exists($authUser, 'resolveSellerUserId'))
            ? $authUser->resolveSellerUserId()
            : (int) Auth::user()->id;
        $cmpid = Company::where("user_id", $sellerUserId)->first();
                if(!empty($request->accountno1)){
                if($request->isprimary==1){$pr='Y';}else{$pr='N';}
                $array = array(
                                "accountholder"=>$request->accountholder1,
                                "accountno"=>$request->accountno1,
                                "bankname"=>$request->bankname1,
                                "branch"=>$request->branch1,
                                "ifsc"=>$request->ifsc1,
                                "isprimary"=>$pr,
                                "user_id"=>$sellerUserId,
                                "status"=>'1',
                                "company_id"=>$cmpid->id
                                );
                if($request->actionof1=='insert'){  BankDetails::insert($array);  }else{BankDetails::where("id",$request->actionof1)->update($array);}
                }
                if(!empty($request->accountno2)){
                if($request->isprimary==2){$pr='Y';}else{$pr='N';}
                $array2 = array(
                                "accountholder"=>$request->accountholder2,
                                "accountno"=>$request->accountno2,
                                "bankname"=>$request->bankname2,
                                "branch"=>$request->branch2,
                                "ifsc"=>$request->ifsc2,
                                "isprimary"=>$pr,
                                "user_id"=>$sellerUserId,
                                "status"=>'1',
                                "company_id"=>$cmpid->id
                                );
                if($request->actionof2=='insert'){  BankDetails::insert($array2);  }else{BankDetails::where("id",$request->actionof2)->update($array2);}
                }
                
            Helper::addnotificationindb($sellerUserId,'seller','Bank Detail Updated','Your Bank Details Are Successfully Updated Your Related Bank '.$request->bankname1);
            try {
                if (!empty($cmpid->mobile)) {
                    static::sendWhatsappTextMessage(
                        (string)$cmpid->mobile,
                        "Hello {$cmpid->name},\nYour bank account details (Bank: {$request->bankname1}) on ApniFactory Seller Panel have been updated successfully.",
                        'bank_detail_updated'
                    );
                }
            } catch (\Throwable $e) {}
         return back()->with('success', 'Bank details saved successfully.');
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\BankDetails  $bankDetails
     * @return \Illuminate\Http\Response
     */
    public function show(BankDetails $bankDetails)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\BankDetails  $bankDetails
     * @return \Illuminate\Http\Response
     */
    public function edit(BankDetails $bankDetails)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\BankDetails  $bankDetails
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, BankDetails $bankDetails)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\BankDetails  $bankDetails
     * @return \Illuminate\Http\Response
     */
    public function destroy(BankDetails $bankDetails)
    {
        //
    }
}
