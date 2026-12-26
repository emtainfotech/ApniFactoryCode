<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use App\Models\SubCatgory;
use App\Models\Category;
use App\Models\MainCategory;
use App\Models\Product;
use App\Models\ProductAttributes;
use App\Models\BoxPacking;
use App\Models\ShadeCard;
use App\Models\Company;
use App\Models\Customer;
use DB;
use App\Helper\helper;
use App\Models\CustomerAddress;
use Auth;
use App\Models\Profile;
use App\Services\PayuConfigService;
use App\Traits\WhatsappTraits;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
 require_once public_path().'/mpdf/vendor/autoload.php';
class OrderController extends Controller
{
     use WhatsappTraits;
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
   public function checkwhatsappmsg(Request $request){
       $mobile = trim((string)$request->query('mobile', ''));
       $cfg = static::resolveWhatsappConfig();
       if ($mobile !== '') {
           $res = static::sendWhatsappTextMessage($mobile, 'ApniFactory WhatsApp Cloud API live diagnostic test message.', 'diagnostic_test');
           return response()->json([
               'status' => !empty($res['sent']),
               'config_ready' => ($cfg['access_token'] !== '' && $cfg['phone_number_id'] !== ''),
               'result' => $res,
           ]);
       }
       return response()->json([
           'status' => true,
           'enabled' => (bool)$cfg['enabled'],
           'phone_number_id' => $cfg['phone_number_id'],
           'api_version' => $cfg['api_version'],
           'token_configured' => ($cfg['access_token'] !== ''),
           'templates' => [
               'otp' => $cfg['otp_template'],
               'order_status' => $cfg['order_status_template'],
               'order_received' => $cfg['order_received_template'],
               'invoice' => $cfg['invoice_template'],
           ],
       ]);
   }
   public function transectionsucess_app(Request $request){
       $resp = json_encode($request->all());
       $payid = $request->get('mihpayid') ?: $request->get('txnid');
       $mode = $request->get('mode');
       $status = $request->get('status', 'success');
       $order_id = $request->get('txnid');
       $cart_id = $request->get('udf3');
       $payment_source = $request->get('payment_source') ?: 'payu';

       $payuService = app(PayuConfigService::class);
       $isVerifiedHash = false;
       if ($request->filled('hash')) {
           $isVerifiedHash = $payuService->verifyReverseHash($request->all());
           if (!$isVerifiedHash && !empty($order_id)) {
               $s2s = $payuService->verifyTransactionS2S((string)$order_id);
               if (empty($s2s['verified'])) {
                   return response()->json([
                       'status'  => false,
                       'code'    => 400,
                       'message' => 'PayU reverse hash verification failed.',
                   ], 400);
               }
               $isVerifiedHash = true;
           }
       }

       $txndetail = json_encode(array(
                   "field9"=>$request->get('field9'),
                   "payment_source"=>$payment_source,
                   "PG_TYPE"=>$request->get('PG_TYPE'),
                   "bank_ref_num"=>$request->get('bank_ref_num'),
                   "bankcode"=>$request->get('bankcode'),
                   "mode"=>$mode,
                   "error"=>$request->get('error'),
                   "error_Message"=>$request->get('error_Message'),
                   "device_type"=>$request->get('device_type'),
                   "net_amount_debit"=>$request->get('net_amount_debit'),
                   "addedon"=>$request->get('addedon'),
                   "hash_verified"=>$isVerifiedHash,
           ));
        $customer = DB::table("transections")
            ->where("order_no", $order_id)
            ->orWhere("gateway_order_id", $order_id)
            ->first();
        if (!$customer) {
            return response()->json(["status" => false, "message" => "Transaction not found"], 404);
        }

        $isSuccess = in_array(strtolower((string)$status), ['success', 'captured', 'paid', 'successful'], true);
        DB::table("transections")->where("id", $customer->id)->update([
            "txnresponse"           => $resp,
            "status"                => $isSuccess ? 'success' : strtolower((string)$status),
            "txnid"                 => $payid,
            "gateway_payment_id"    => $payid,
            "gateway_name"          => 'payu',
            "verification_status"   => $isVerifiedHash ? 'verified' : 'unverified',
            "reconciliation_status" => $isSuccess ? 'matched' : 'pending',
            "verified_at"           => $isVerifiedHash ? now() : null,
            "callback_received_at"  => now(),
            "txndetail"             => $txndetail,
            "txnmethod"             => $payment_source,
            "updated_at"            => now()
        ]);

        $orderNo = $customer->order_no ?: $order_id;
        $customerid = $customer->customer_id;
        $sellerid = $customer->user_id;

        ///remove cart condition & mark order paid + create active seller order status ONLY on payment success
                if ($isSuccess) {
                    DB::table("orders")->where("orderno", $orderNo)->update([
                        "payment_status" => "Paid",
                        "paid_at"        => now(),
                        "updated_at"     => now(),
                    ]);

                    $orderRow = DB::table("orders")->where("orderno", $orderNo)->first();
                    $hasInitialStatus = DB::table("order_status")->where("order_no", $orderNo)->exists();
                    if (!$hasInitialStatus && $orderRow) {
                        DB::table("order_status")->insert([
                            'order_id'   => $orderRow->id,
                            'order_no'   => $orderNo,
                            'status'     => 'pending',
                            'msg'        => 'Wait For Confirmation',
                            'user_id'    => $sellerid,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                    try {
                        \Illuminate\Support\Facades\Cache::forget('admin_pending_orders_badge');
                        \Illuminate\Support\Facades\Cache::forget('admin_success_transactions_badge');
                    } catch (\Throwable $e) {}

                    DB::table("cart")->where("customer_id",$customerid)->delete();
                    DB::table("cartattribute")->where("customer_id",$customerid)->delete();

                    // Record financial ledger & agent order eligibility safely
                    try {
                        $orderModel = Order::where("orderno", $orderNo)->first();
                        $txnModel = \App\Models\Transection::find($customer->id);
                        if ($orderModel && $txnModel) {
                            app(\App\Services\FinancialLedgerService::class)->recordOrderPayment($orderModel, $txnModel);
                            app(\App\Services\AgentOrderEligibilityService::class)->handleOrderLifecycleEvent(
                                $orderModel,
                                'payment_verified',
                                (string)$payid,
                                ['transaction_id' => $txnModel->id, 'gateway' => 'payu']
                            );
                        }
                    } catch (\Throwable $e) {}
                }
            $token = Customer::where("id",$customerid)->first();
            $tokenid = app(\App\Services\NotificationService::class)->resolveCustomerToken($token) ?? '';
            if ($tokenid !== '') {
                try { $this->sendnotification($tokenid,'order_transectionsuccess',$orderNo); } catch (\Throwable $e) {}
            }
          
            $cmpmoblie = Company::where("user_id",$sellerid)->first();
            $orderRowForNotify = $orderRow ?? DB::table("orders")->where("orderno", $orderNo)->first();
            $orderInvoicePdfBytes = '';
            $orderInvoiceUrl = url('/invoice/order/' . $orderNo . '?doc=order_details');
            try {
                $ordModelForPdf = Order::where("orderno", $orderNo)->first();
                if ($ordModelForPdf) {
                    $orderInvoicePdfBytes = $this->renderOrderInvoicePdfBytes($ordModelForPdf, 'order_details');
                }
            } catch (\Throwable $e) {
                $orderInvoicePdfBytes = '';
            }
            $invoiceAttachment = $orderInvoicePdfBytes !== '' ? [[
                'data' => $orderInvoicePdfBytes,
                'name' => "Order-Details-Receipt-{$orderNo}.pdf",
                'mime' => 'application/pdf',
            ]] : [];

            $mobile = $cmpmoblie ? $cmpmoblie->mobile : '';
            if ($mobile) {
                try { $this->sendtosellerthatorderreceived($mobile,$orderNo,$cmpmoblie->name); } catch (\Throwable $e) {}
            }
            $sellerTargetUrl = $orderRowForNotify ? url('/seller/order/' . $orderRowForNotify->id) : url('/seller/invoices?tab=order-invoices');
            $body = "New Order #{$orderNo} Received. Order Details Receipt is attached — please accept and upload your Seller Invoice, Transport & LR details.";
            $savenotification = [
                "user_id"     => $sellerid,
                "customer_id" => null,
                "title"       => "New Order #{$orderNo} & Order Details Receipt",
                "msg"         => $body,
                "screen"      => "seller_order",
                "screenid"    => (string) ($orderRowForNotify?->id ?? $orderNo),
                "deep_link"   => $sellerTargetUrl,
                "msgread"     => 0,
                "type"        => "seller",
                "created_at"  => now(),
                "updated_at"  => now()
            ];
            try { DB::table("notifications")->insert($savenotification); } catch (\Throwable $e) {}

            // Send the permanent Order Details Receipt PDF to the seller via email as well
            try {
                $sellerUserRow = DB::table('users')->find($sellerid);
                $sellerEmail = $cmpmoblie?->email ?: ($sellerUserRow?->email ?? '');
                if ($sellerEmail && filter_var($sellerEmail, FILTER_VALIDATE_EMAIL)) {
                    $this->sendemailfromapnifactory($sellerEmail, [
                        "New Order #{$orderNo} - Order Details Receipt - Apni Factory",
                        "<h2>New Paid Order #{$orderNo} Received</h2>"
                        . "<p>Buyer: <strong>" . e($token?->name ?? 'Customer') . "</strong></p>"
                        . "<p>The Order Details Receipt (permanently formatted as Order Details without an invoice number) is attached with this email.</p>"
                        . "<p>Please open your <a href=\"{$sellerTargetUrl}\">Seller Order Panel</a> to accept the order and upload your <strong>Seller Invoice Number, Invoice Receipt, Transport Name/Number &amp; L.R. Number</strong>.</p>"
                        . "<p><a href=\"{$orderInvoiceUrl}\">View Order Details Receipt Online</a></p>",
                    ], $invoiceAttachment);
                }
            } catch (\Throwable $e) {}

            try {
                app(\App\Services\NotificationService::class)->notifyAdmins(
                    "New Paid Order #{$orderNo}",
                    "Order #{$orderNo} placed & paid via PayU by " . ($token?->name ?? 'Customer') . ".",
                    [
                        'deep_link' => url('/admin/orders'),
                        'screen'    => 'admin_order',
                        'screenid'  => (string) $orderNo,
                    ]
                );
            } catch (\Throwable $e) {}
            
            $buyermobile = $token ? ($token->whatsappno ?: $token->mobile) : '';
            if ($buyermobile) {
                try { $this->sendtobuyerthatorderstatuschangedororderplaced($buyermobile, 'Order Placed', $orderNo, 'Thank You for ordering with Apni Factory.'); } catch (\Throwable $e) {}
            }
            if ($token && !empty($token->email)) {
                try {
                    $this->sendemailfromapnifactory($token->email, [
                        "Order #{$orderNo} Confirmed - Order Details Receipt - Apni Factory",
                        "<h2>Thank you for your order!</h2>"
                        . "<p>Your payment for Order <strong>#{$orderNo}</strong> has been received via PayU.</p>"
                        . "<p>Transaction ID: {$payid}</p>"
                        . "<p>Your Order Details Receipt is attached and can also be viewed <a href=\"{$orderInvoiceUrl}\">here</a>. Your Seller Tax Invoice will be available once dispatched and delivered.</p>",
                    ], $invoiceAttachment);
                } catch (\Throwable $e) {}
            }
            $bodybuy = "Your Order #{$orderNo} Successfully Placed. Please Check The Details in Order History.";
            $savenotificationbuy = [
                "customer_id" => $token ? $token->id : $customerid,
                "user_id"     => null,
                "title"       => "Your Order #{$orderNo} Received",
                "msg"         => $bodybuy,
                "screen"      => "orderdetail",
                "screenid"    => (string) $orderNo,
                "deep_link"   => url('/app?' . http_build_query(['screen' => 'orderdetail', 'screenid' => (string) $orderNo])),
                "msgread"     => 0,
                "type"        => "customer",
                "created_at"  => now(),
                "updated_at"  => now()
            ];
            try { DB::table("notifications")->insert($savenotificationbuy); } catch (\Throwable $e) {}
        return response()->json(["status" => true, "code" => 100, "message" => "Payment verified successfully. Preparing your order...", "orderno" => $orderNo]);
   }
    public function transectionfailed_app_testingconvertassuccess(Request $request){
        if (!config('marketplace_integration.legacy_test_endpoints_enabled', false)) {
            return response()->json([
                'status'  => false,
                'message' => 'Legacy test transaction override endpoint is disabled for production safety.',
            ], 403);
        }

        $orderNo = (string)$request->get('txnid', '');
        if ($orderNo === '') {
            return response()->json(['status' => false, 'message' => 'Transaction reference txnid is required.'], 422);
        }

        return response()->json([
            'status'  => false,
            'message' => 'Use verified /api/v2/payments/webhook/{gateway} callback flow for authoritative payment status updates.',
        ], 410);
   }
   public function transectionfailed_app(Request $request){
        $resp = json_encode($request->all());
       $payid = $request->get('mihpayid') ?: $request->get('txnid');
       $mode = $request->get('mode');
       $rawStatus = strtolower(trim((string)($request->get('status') ?: 'failed')));
       $isCancelled = in_array($rawStatus, ['cancel', 'cancelled', 'usercancelled', 'aborted'], true);
       $txnStatus = $isCancelled ? 'cancelled' : 'failed';
       $orderPaymentStatus = $isCancelled ? 'Cancelled' : 'Failed';
       $order_id = $request->get('txnid');
       $payment_source = $request->get('payment_source') ?: 'payu';
        $txndetail = json_encode(array(
           "field9"=>$request->get('field9'),
           "payment_source"=>$payment_source,
           "PG_TYPE"=>$request->get('PG_TYPE'),
           "bank_ref_num"=>$request->get('bank_ref_num'),
           "bankcode"=>$request->get('bankcode'),
           "error"=>$request->get('error'),
           "error_Message"=>$request->get('error_Message') ?: $request->get('errorMsg') ?: ($isCancelled ? 'Payment cancelled by user' : 'Payment failed'),
           "device_type"=>$request->get('device_type'),
           "net_amount_debit"=>$request->get('net_amount_debit'),
           "addedon"=>$request->get('addedon')
           ));
        if (!empty($order_id)) {
            DB::table("transections")->where("order_no", $order_id)->update([
                "txnresponse"          => $resp,
                "status"               => $txnStatus,
                "txnid"                => $payid,
                "txndetail"            => $txndetail,
                "txnmethod"            => $payment_source,
                "verification_status"  => 'failed',
                "callback_received_at" => now(),
                "updated_at"           => now(),
            ]);
            DB::table("orders")->where("orderno", $order_id)
                ->whereRaw("LOWER(COALESCE(payment_status, 'pending')) NOT IN ('paid', 'success', 'completed')")
                ->update([
                    "payment_status" => $orderPaymentStatus,
                    "updated_at"     => now(),
                ]);
        }
        $customer = !empty($order_id) ? DB::table("transections")->where("order_no", $order_id)->first() : null;
        if ($customer) {
            $token = Customer::where("id", $customer->customer_id)->first();
            $tokenid = app(\App\Services\NotificationService::class)->resolveCustomerToken($token) ?? '';
            if ($tokenid !== '') {
                try { $this->sendnotification($tokenid, 'order_transectionfailed', $order_id); } catch (\Throwable $e) {}
            }
            $buyerPhone = $token ? ($token->whatsappno ?: ($token->mobile ?? '')) : '';
            if ($buyerPhone !== '') {
                try { $this->sendwhatsappmsg($buyerPhone, 'ordertransection_failed', $order_id); } catch (\Throwable $e) {}
            }
        }
        return response()->json([
            "status"  => false,
            "message" => $isCancelled
                ? "Payment was cancelled. Complete payment to place your order."
                : "Transections Failed !!! Please Try Again."
        ]);
   }
   public function orderstatus_app(Request $request){
             $orderid = $request->get('orderid');
             $orderdetail =  DB::table("order_status")->where("order_id",$orderid)->get();
          return response()->json(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$orderdetail]);
    }
    public function payuhash(Request $request)
    {
        $res = app(PayuConfigService::class)->computeSdkHash($request->all());
        $hashName = $res['hash_name'] ?: 'payment_hash';
        return response()->json([
            'status'           => true,
            'code'             => 100,
            'hash'             => $res['hash'],
            $hashName          => $res['hash'],
            'mode'             => $res['mode'],
            'payu_environment' => $res['payu_environment'],
            'is_uat'           => $res['is_uat'],
        ]);
    }

    public function payuConfig()
    {
        $cfg = app(PayuConfigService::class)->resolve();
        return response()->json([
            'status'            => true,
            'code'              => 100,
            'mode'              => $cfg['mode'],
            'payu_environment'  => $cfg['environment'],
            'is_uat'            => $cfg['is_uat'],
            'checkout_url'      => $cfg['checkout_url'],
            'credentials_ready' => $cfg['credentials_ready'],
            'key'               => $cfg['key'],
        ]);
    }

    public function payuVerify(Request $request)
    {
        $txnid = trim((string)($request->input('txnid') ?? $request->input('orderno') ?? ''));
        if ($txnid === '') {
            return response()->json(['status' => false, 'message' => 'txnid or orderno is required.'], 422);
        }
        $res = app(PayuConfigService::class)->verifyTransactionS2S($txnid);
        return response()->json([
            'status' => !empty($res['verified']),
            'data'   => $res,
        ]);
    }

    public function generateHash($params, $salt) {
                // Extract parameters or use empty string if not provided
                $key = $params['key'];
                $txnid = $params['txnid'];
                $amount = $params['amount'];
                $productinfo = $params['productinfo'];
                $firstname = $params['firstname'];
                $email = $params['email'];
                $udf1 = isset($params['udf1']) ? $params['udf1'] : '';
                $udf2 = isset($params['udf2']) ? $params['udf2'] : '';
                $udf3 = isset($params['udf3']) ? $params['udf3'] : '';
                $udf4 = isset($params['udf4']) ? $params['udf4'] : '';
                $udf5 = isset($params['udf5']) ? $params['udf5'] : '';
                
                // Construct hash string with exact parameter sequence
                $hashString = $key . '|' . $txnid . '|' . $amount . '|' . $productinfo . '|' . 
                              $firstname . '|' . $email . '|' . $udf1 . '|' . $udf2 . '|' . 
                              $udf3 . '|' . $udf4 . '|' . $udf5 . '||||||' . $salt;
                
                // Generate hash and convert to lowercase
               // return strtolower(hash('sha512', $hashString));
                return hash('sha512', $hashString);
        }

    public function placeorder(Request $request){
           $customerid = $request->get('userid');
           $addressid = $request->get('addressid');

           // Mandatory verified 15-digit GSTIN check before checkout / order creation
           $buyerCustomer = $customerid ? \App\Models\Customer::find($customerid) : null;
           if (!$buyerCustomer || !$buyerCustomer->isGstVerified()) {
               return response()->json([
                   "status"                    => false,
                   "code"                      => 422,
                   "gst_verification_required" => true,
                   "msg"                       => "Verified 15-digit GST number is mandatory before placing an order. Please enter and verify your GSTIN.",
                   "data"                      => [
                       "customer_id"  => $customerid,
                       "gstorpan"     => $buyerCustomer?->gstorpan ?? '',
                       "gst_verified" => false,
                   ],
               ], 422);
           }
           
           $txn_id = '0';       //$request->get('txn_id');
           $txnstatus ='0';         //$request->get('txnstatus');///success or failed
           $txnmethod = '0';        //$request->get('txnmethod');
           $txndetail = '0';        //json_encode($request->get('txndetail'));
           $txnresponse = '0';      //json_encode($request->get('txnresponse'));
           $proinfogatewy ='';
           ////////////////for customer trasport address
           $addre = CustomerAddress::where("id",$addressid)->first();
           $address = json_encode($addre);
           
             // Strictly alphanumeric txnid without hyphens so PayU CheckoutPro accepts it cleanly
             $orderno = 'AF' . date('Ymd') . rand(10000, 99999);
             ///////////////check data of this customer is in cart or not
             $cartdata = DB::table("cart")->where("customer_id",$customerid)->get();
             if($cartdata->isEmpty()){return response()->json(["status"=>false,"code"=>500,"msg"=>"Cart is Empty","data"=>""]);}
             if($cartdata->pluck('company_id')->filter()->unique()->count() > 1){
                 return response()->json(["status"=>false,"code"=>409,"msg"=>"You can order from only one company at a time. Please keep items from a single company in your cart.","data"=>""]);
             }
            //////////////////////for tax type
            $cmpy = DB::table("cart")->where("customer_id",$customerid)->first('company_id');
            $cmpnypin = $cmpy ? Company::where("id",$cmpy->company_id)->first() : null;
            if (!$cmpnypin || !$cmpnypin->isActiveStatus() || !$cmpnypin->isPurchaseAllowed()) {
                return response()->json(["status"=>false,"code"=>403,"msg"=>"This product or company is currently unavailable for purchase.","data"=>""]);
            }
            $cmp_minmumordervalue = $cmpnypin ? $cmpnypin->minordervalue : 0;
            
            // State-based GST calculation (Intra-state: CGST+SGST, Inter-state: IGST)
            $sellerState = strtolower(trim($cmpnypin->state ?? ''));
            $custState = strtolower(trim($addre->state ?? ''));
            if(!empty($sellerState) && !empty($custState) && $sellerState === $custState){
                $gsttype = 'csgst';
            }else{
                $gsttype = '';
            }
              ///////////////now start cart loop
                   $adstr='';$admincouponamount=$sellercouponamount=$carttotal=0.0;
                   $str='';
            DB::beginTransaction();
            try {
            foreach($cartdata as $key=>$cart){
                 $producthsn = Product::where("id",$cart->product_id)->first();
                 $phsn = $producthsn ? $producthsn->hsncode : '';  $productname = $cart->productname;
                 $cmpcatbrnd = Helper::getcompanyname($cart->company_id).'/'.Helper::getcatname($cart->category_id).'/'.Helper::getbrandname($cart->brand_id);
                 
                $cartattribut = DB::table("cartattribute")->where("cart_id",$cart->id)->get();
                $attributedata = array();
                foreach($cartattribut as $crtatrbt){
                    $attributedetail = ProductAttributes::where("id",$crtatrbt->product_attributes_id)->first();
                    $fndpcs = $attributedetail ? BoxPacking::where("id",$attributedetail->quantity)->first() : null;
                    $attr["product_attributes_id"] = $crtatrbt->product_attributes_id;
                    $attr["boxpacking"] = Helper::formatSizeInchMm($fndpcs ? $fndpcs->name : ($attributedetail->quantity ?? '1 Unit'));
                    $fndclr = $attributedetail ? ShadeCard::where("id",$attributedetail->color)->first() : null;
                    $attr["color"] = $fndclr ? $fndclr->name : ($attributedetail->color ?? 'Standard');
                    $attr["hexcode"] = $fndclr ? Helper::normalizeHexColor($fndclr->hexcode) : null;
                    if ($fndclr && !empty($fndclr->image)) {
                        $attr["shade_image"] = $fndclr->image;
                    }
                    $attr["qty"] = $crtatrbt->qty;
                    $attr["boxpcs"] = $crtatrbt->boxpcs;
                    $attr["prprice"] = $crtatrbt->prprice;
                    $attr["coupon"] = $crtatrbt->coupon ?? 0;
                    $attr["amntaftrcoupn"] = $crtatrbt->amntaftrcoupn ?? round(max(0, (float) $crtatrbt->prprice - (float) ($crtatrbt->coupon ?? 0)), 2);
                    $attr["unitprice"] = $crtatrbt->unitprice;
                    $attr["totalprice"] = $crtatrbt->totalprice;
                    $attr["tax"] = $crtatrbt->tax;
                    $attr["taxamount"] = $crtatrbt->taxamount;
                    if(!empty($crtatrbt->couponname ?? null)){
                    foreach((json_decode($crtatrbt->couponname,true) ?: []) as $coupondetail){ 
                        $str .= $coupondetail['code'].'('.$coupondetail['amount'].') ,';
                    }
                    }
                    $str = rtrim($str,',');
                    array_push($attributedata,$attr);
                    $carttotal += $crtatrbt->totalprice;
                }
                $attibuteary = array(
                                "order_id"=>"0",
                                "orderno"=>$orderno,
                                "customer_id"=>$customerid,
                                "product_id"=>$cart->product_id,
                                "productname"=>$productname,
                                "hsn"=>$phsn,
                                "brdcmpcat"=>$cmpcatbrnd,
                                "attribute"=>json_encode($attributedata),
                                "coupondetail"=>$str,
                                "productimage"=>$producthsn->image
                            );
            DB::table("orderdetail")->insert($attibuteary); 
              $attibuteary='';
                /////remove cart condition
                if($txnstatus=="success"){
                    // DB::table("cart")->where("id",$cart->id)->delete();
                    // DB::table("cartattribute")->where("cart_id",$cart->id)->delete();
                }
                ///////////////////calculate admincouponamount & admincoupondetail
                if(empty($cart->couponbyadmin)){
                     $netamount=$carttotal;$adstr='';
                     $sellercouponamount=$sellercouponamount=0;
                }else{
                        $admincoupon = json_decode($cart->couponbyadmin,true);
                        $adstr = $admincoupon['code'] .'('. $admincoupon['amount'] .')';
                        $admincouponamount =  $admincoupon['amount'];
                        $sellercouponamount = $admincoupon['sellercoupon'];
                        $netamount = $admincoupon['finalamount'];
                }
                $proinfogatewy .= $producthsn->hsncode.',';       
            }
            ////////////////////////min order value check
                //$cmp_minmumordervalue;
                if($netamount<$cmp_minmumordervalue){
                    DB::rollBack();
                    return response()->json(["status"=>false,"code"=>500,"msg"=>"Minimum order value for this factory is ₹{$cmp_minmumordervalue}. Please add more items to continue.","data"=>json_decode('{}')]);
                }
           /////////////tx calculation
           $finaltax=array();$taxamount=0;
                 if($gsttype=='csgst'){
                     $taxresults = DB::table('cartattribute')
                        ->selectRaw('COUNT(product_attributes_id) as product_count, tax, CAST(SUM(taxamount) AS FLOAT) as totaltax')
                        ->where("customer_id",$customerid)
                        ->groupBy('tax')
                        ->get();
                        foreach($taxresults as $result){
                                 $taxdetail["name"] = 'GST @'.$result->tax.'%';
                                 $taxdetail["value"] = floatval($result->totaltax);
                                 $taxamount += $result->totaltax;
                                 array_push($finaltax,$taxdetail);
                        }
                 }else{
                     $tax = 18; $taxamount = ($netamount*$tax)/100;
                     $taxdetail["name"] = 'IGST @18%';
                     $taxdetail["value"] = number_format($taxamount, 2);
                     array_push($finaltax,$taxdetail);
                 }
        $orderarray = array(
                            "orderno"=>$orderno,
                            "customer_id"=>$customerid,
                            "user_id"=>$producthsn->user_id,
                            "address"=>$address,
                            "sellercouponamount"=>$sellercouponamount,//$couponcode,
                            "admincouponamount"=>$admincouponamount,///floatval($granttotal),
                            "admincoupondetail"=>$adstr,///floatval($tax),
                            "netamount"=>$netamount,///floatval($granttotal+$caltax-$couponamnt),
                            "taxdetail"=>json_encode($finaltax),
                            "taxamount"=>$taxamount,
                            "grandtotal"=>$netamount + $taxamount,
                            "payment_status"=>"Pending",
                            "created_at"=>now(),
                            "updated_at"=>now()
                        );
        $realOrderId = Order::insertGetId($orderarray);    
        $updateorder_id = DB::table("orderdetail")->where("orderno",$orderno)->update(["order_id"=>$realOrderId]);
        ////////////////////////now create checkout transection history (order_status stays empty until PayU payment succeeds)
        $transection = array(
                             'order_id'=>$realOrderId, 
                             'order_no'=>$orderno, 
                             'customer_id'=>$customerid, 
                             'user_id'=>$producthsn->user_id, 
                             'status'=>'initiated', 
                             'txnid'=>$orderno,
                             'gateway_name'=>'payu',
                             'gateway_order_id'=>$orderno,
                             'amount'=>$netamount + $taxamount,
                             'currency'=>'INR',
                             'initiated_at'=>now(),
                             'verification_status'=>'unverified',
                             'reconciliation_status'=>'pending',
                             'txndetail'=>json_encode(['stage' => 'checkout_initiated']),
                             'txnresponse'=>$txnresponse, 
                             'txnmethod'=>'payu',
                             'created_at'=>now(),
                             'updated_at'=>now()
                             );
        DB::table("transections")->insert($transection);    
        DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Order placement failed: ' . $e->getMessage());
            return response()->json(["status"=>false,"code"=>500,"msg"=>"Unable to initiate your order right now. Please try again shortly.","data"=>null]);
        }
          $customer = Customer::where("id",$customerid)->first();
          $payuCfg = app(PayuConfigService::class)->resolve();
          $formattedAmount = number_format((float)($netamount + $taxamount), 2, '.', '');
          $rawProductInfo = trim($proinfogatewy, ',');
          $productInfoStr = preg_replace('/[^A-Za-z0-9 _.-]/', '', $rawProductInfo);
          $productInfoStr = trim((string)$productInfoStr);
          if ($productInfoStr === '') {
              $productInfoStr = 'Order_' . $orderno;
          }
          $rawFirstName = $customer ? ($customer->name ?: 'Buyer') : 'Buyer';
          $firstNameClean = trim((string)preg_replace('/[^A-Za-z0-9 ]/', '', $rawFirstName));
          if ($firstNameClean === '') {
              $firstNameClean = 'Buyer';
          }
          $phoneDigits = '';
          foreach ([$addre?->phoneno ?? '', $customer?->whatsappno ?? '', $customer?->mobile ?? ''] as $candidatePhone) {
              $digits = preg_replace('/\D+/', '', (string)$candidatePhone);
              if (strlen($digits) >= 10) {
                  $phoneDigits = substr($digits, -10);
                  break;
              }
          }

        $params = [
            'key'         => (string)$payuCfg['key'],
            'txnid'       => (string)$orderno,
            'amount'      => (string)$formattedAmount,
            'productinfo' => (string)substr($productInfoStr, 0, 95),
            'firstname'   => (string)substr($firstNameClean, 0, 55),
            'email'       => (string)($customer && filter_var($customer->email, FILTER_VALIDATE_EMAIL) ? $customer->email : 'buyer@apnifactory.com'),
            'phone'       => (string)$phoneDigits,
            'udf1'        => (string)($producthsn->user_id ?? ''),
            'udf2'        => (string)$realOrderId,
            'udf3'        => (string)($cart->id ?? ''),
            'udf4'        => '',
            'udf5'        => '',
        ];
        $hash = $this->generateHash($params, $payuCfg['salt']);
        $surl = url('/api/order/transection/success');
        $furl = url('/api/order/transection/failed');
         return response()->json([
             "status"           => true,
             "code"             => 100,
             "msg"              => "Checkout initiated. Complete payment to place order.",
             "data"             => $orderarray,
             "hash"             => $hash,
             "furl"             => $furl,
             "surl"             => $surl,
             "hashparameter"    => $params,
             "payu_environment" => $payuCfg['environment'],
             "is_uat"           => $payuCfg['is_uat'],
             "payu_mode"        => $payuCfg['mode'],
             "checkout_url"     => $payuCfg['checkout_url'],
         ]);
      }
    
    public function orderhistory(Request $request){
        $customerid = $request->get('userid');
        $order = Order::where("customer_id", $customerid)
            ->paidOrders()
            ->orderby("id","desc")
            ->get();
        $ordr = [];
        if($order->isNotEmpty()){
            $orderNos = $order->pluck('orderno')->toArray();
            $detailsByOrder = DB::table("orderdetail")->whereIn("orderno", $orderNos)->get()->groupBy('orderno');
            $tracksByOrder = DB::table("order_tracks")->whereIn("orderno", $orderNos)->get()->keyBy('orderno');
            $statusesByOrder = DB::table("order_status")->whereIn("order_no", $orderNos)->orderby("id","desc")->get()->groupBy('order_no');
            $orderIds = $order->pluck('id')->filter()->values()->toArray();
            $fulfilmentsByOrder = !empty($orderIds)
                ? \App\Models\SellerFulfilment::whereIn('order_id', $orderIds)->get()->keyBy('order_id')
                : collect();
            $sellerIds = $order->pluck('user_id')->filter()->unique()->values()->toArray();
            $companiesBySeller = !empty($sellerIds)
                ? Company::whereIn('user_id', $sellerIds)->get(['user_id', 'name', 'city', 'state'])->keyBy('user_id')
                : collect();
            $windowService = app(\App\Services\OrderWindowPolicyService::class);

            foreach($order as $ord){
                $details = $detailsByOrder->get($ord->orderno, collect())->values();
                $comp = $companiesBySeller->get($ord->user_id);
                $ordStatuses = $statusesByOrder->get($ord->orderno, collect())->sortBy('id')->values();
                $ordFulfilment = $fulfilmentsByOrder->get($ord->id);
                $ord["orderdetail"] = $details;
                $ord["ordertrack"] = $tracksByOrder->get($ord->orderno, null);
                $ord["orderstatus"] = $statusesByOrder->get($ord->orderno, collect())->values();
                $ord["company_name"] = $comp ? $comp->name : '';
                $ord["company_location"] = $comp ? trim(collect([$comp->city, $comp->state])->filter(fn ($v) => !in_array(strtoupper(trim((string)$v)), ['', 'NA', 'N/A', 'NULL'], true))->implode(', ')) : '';
                $ord["cancel_window"] = $windowService->computeCancelWindow($ord, $ordStatuses, $ordFulfilment);
                $ord["return_exchange_window"] = $windowService->computeReturnExchangeWindow($ord, $ordStatuses, $ordFulfilment);

                $isDeliv = $ordStatuses->contains(fn ($s) => str_contains(strtolower((string) ($s->status ?? '')), 'deliver') || str_contains(strtolower((string) ($s->status ?? '')), 'complet'))
                    || ($ordFulfilment && (!empty($ordFulfilment->buyer_acknowledged_at) || in_array(strtolower((string) $ordFulfilment->fulfilment_status), ['delivered', 'completed'], true)));
                $isCancelled = $ordStatuses->contains(fn ($s) => str_contains(strtolower((string) ($s->status ?? '')), 'cancel') || str_contains(strtolower((string) ($s->status ?? '')), 'reject'));
                $isOutOrDispatched = $ordStatuses->contains(fn ($s) => str_contains(strtolower((string) ($s->status ?? '')), 'out for') || str_contains(strtolower((string) ($s->status ?? '')), 'transit') || str_contains(strtolower((string) ($s->status ?? '')), 'dispatch'))
                    || ($ordFulfilment && $ordFulfilment->isDispatched());
                $ord["is_delivered"] = $isDeliv;
                $ord["can_acknowledge"] = !$isDeliv && !$isCancelled && $isOutOrDispatched;
                $ord["seller_fulfilment_id"] = $ordFulfilment?->id;
                $ord["order_details_receipt_url"] = url('/invoice/order/' . $ord->orderno . '?doc=order_details');
                $ord["invoice_format_url"] = url('/invoice/order/' . $ord->orderno . '?doc=invoice');

                $ordr[] = $ord;
            }
        }
        return response()->json(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$ordr]);
    }

    public function orderdetailforapi(Request $request){
        $orderdet = array();
        $orderno = $request->get('orderno');
        $order = Order::where("orderno",$orderno)->first();
        if (!$order) {
            return response()->json(["status"=>false,"code"=>404,"msg"=>"Order not found","data"=>null], 404);
        }
        $data = $order;
        $cartattribut = DB::table("orderdetail")
            ->select('id','product_id','productname','hsn','brdcmpcat','attribute','coupondetail','productimage')
            ->where("order_id", $order->id)
            ->get();
        if ($cartattribut->isEmpty()) {
            $cartattribut = DB::table("orderdetail")
                ->select('id','product_id','productname','hsn','brdcmpcat','attribute','coupondetail','productimage')
                ->where("orderno", $orderno)
                ->get();
        }

        foreach ($cartattribut as $orderdetail){
            $rawAttr = json_decode($orderdetail->attribute, true);
            $attrList = [];
            if (is_array($rawAttr)) {
                $attrList = array_is_list($rawAttr) ? $rawAttr : [$rawAttr];
            }
            $normalizedAttrs = [];
            foreach ($attrList as $row) {
                if (!is_array($row)) continue;
                $qtyVal = (int)($row['qty'] ?? $row['quantity'] ?? 1);
                $unitVal = (float)($row['unitprice'] ?? $row['unit_price'] ?? $row['prprice'] ?? $row['price'] ?? 0);
                $totalVal = (float)($row['totalprice'] ?? $row['total_price'] ?? $row['amntaftrcoupn'] ?? $row['amount'] ?? $row['total'] ?? ($unitVal * max(1, $qtyVal)));
                if ($unitVal <= 0 && $totalVal > 0 && $qtyVal > 0) {
                    $unitVal = round($totalVal / $qtyVal, 2);
                }
                $pack = trim((string)($row['boxpacking'] ?? $row['pack_size'] ?? $row['size'] ?? ''));
                $pcsRaw = $row['boxpcs'] ?? $row['pcs'] ?? null;
                $pcs = ($pcsRaw !== null && trim((string)$pcsRaw) !== '' && strtolower((string)$pcsRaw) !== 'null') ? (int)$pcsRaw : null;
                $shadeVisual = Helper::resolveOrderShadeVisual($row, $orderdetail->product_id ?? null);
                $pricingInfo = Helper::resolveOrderLinePricing($row, $qtyVal);
                if ($pcs === null && $pricingInfo['box_pcs'] > 0) {
                    $pcs = $pricingInfo['box_pcs'];
                }

                $normalizedAttrs[] = [
                    'product_attributes_id' => isset($row['product_attributes_id']) ? (int)$row['product_attributes_id'] : null,
                    'boxpacking'    => $pack !== '' ? $pack : 'Standard Pack',
                    'color'         => $shadeVisual['name'] !== 'N/A' ? $shadeVisual['name'] : 'Standard',
                    'hexcode'       => $shadeVisual['hex'],
                    'shade_image'   => $shadeVisual['image_url'],
                    'qty'           => $qtyVal,
                    'boxpcs'        => $pcs,
                    'prprice'       => $pricingInfo['rate'],
                    'coupon'        => $pricingInfo['discount'],
                    'amntaftrcoupn' => $pricingInfo['after_disc'],
                    'unitprice'     => $pricingInfo['box_price'],
                    'totalprice'    => $pricingInfo['subtotal'],
                    'tax'           => (int)preg_replace('/[^0-9]/', '', (string)($row['tax'] ?? '18')),
                    'taxamount'     => (float)($row['taxamount'] ?? 0),
                ];
            }

            $or['id'] = $orderdetail->id ?? null;
            $or['product_id'] = $orderdetail->product_id ?? null;
            $or['productname'] = $orderdetail->productname;
            $or['productimage'] = $orderdetail->productimage;
            $or['hsn'] = $orderdetail->hsn;
            $or['brdcmpcat'] = $orderdetail->brdcmpcat;
            $or['attribute'] = $normalizedAttrs;
            $or['coupondetail'] = $orderdetail->coupondetail;
            array_push($orderdet, $or);
        }
        $data['orderdetail'] = $orderdet;

        try {
            $sellerCompany = Company::where("user_id", $order->user_id)->first();
            $data['company'] = $sellerCompany ? [
                'id'      => $sellerCompany->id,
                'name'    => $sellerCompany->name ?? '',
                'mobile'  => $sellerCompany->mobile ?? '',
                'email'   => $sellerCompany->email ?? '',
                'city'    => $sellerCompany->city ?? '',
                'state'   => $sellerCompany->state ?? '',
                'gstno'   => $sellerCompany->gst ?? ($sellerCompany->gstno ?? ''),
                'pincode' => $sellerCompany->pincode ?? '',
            ] : null;
        } catch (\Throwable $e) {
            $data['company'] = null;
        }

        try {
            $buyerCustomer = Customer::where("id", $order->customer_id)->first();
            $data['customer'] = $buyerCustomer ? [
                'id'         => $buyerCustomer->id,
                'name'       => $buyerCustomer->name ?? '',
                'email'      => $buyerCustomer->email ?? '',
                'mobile'     => $buyerCustomer->mobile ?? '',
                'whatsappno' => $buyerCustomer->whatsappno ?? ($buyerCustomer->mobile ?? ''),
                'gstorpan'   => $buyerCustomer->gstorpan ?? '',
                'location'   => $buyerCustomer->location ?? '',
            ] : null;
        } catch (\Throwable $e) {
            $data['customer'] = null;
        }

        try {
            $txnRow = DB::table("transections")
                ->where("order_no", $orderno)
                ->orderByDesc('id')
                ->first();
            $data['transection'] = $txnRow ? (object)[
                'txnid'               => $txnRow->txnid ?? '',
                'status'              => $txnRow->status ?? '',
                'txndetail'           => $txnRow->txndetail ?? '',
                'txnmethod'           => $txnRow->txnmethod ?? '',
                'gateway_name'        => $txnRow->gateway_name ?? 'payu',
                'gateway_payment_id'  => $txnRow->gateway_payment_id ?? '',
                'verification_status' => $txnRow->verification_status ?? '',
                'created_at'          => $txnRow->created_at ?? null,
            ] : null;
        } catch (\Throwable $e) {
            $data['transection'] = null;
        }
        $data['track'] = DB::table("order_tracks")->where("order_id",$order->id)->first();
        $data['status'] = DB::table("order_status")->select('msg','status','created_at')->where("order_no",$orderno)->get();
        
        // Check if order was rejected or cancelled
        $rejectionStatus = DB::table("order_status")
            ->where("order_no", $orderno)
            ->where(function ($q) {
                $q->where('status', 'like', '%reject%')
                  ->orWhere('status', 'like', '%cancel%');
            })
            ->latest('id')
            ->first();

        if ($rejectionStatus) {
            $data['rejection_reason'] = $rejectionStatus->msg ?? 'Order was not fulfilled by seller.';
            $data['refund_option'] = [
                'eligible' => true,
                'status'   => 'Initiated / Available in Wallet',
                'amount'   => $order->grandtotal,
            ];
            $data['alternative_sellers'] = $this->findAlternativeSellers($order);
        } else {
            $data['rejection_reason'] = null;
            $data['refund_option'] = null;
            $data['alternative_sellers'] = [];
        }

        // Phase 5.1: Enrich with SellerFulfilment & multi-seller logistics summary
        $fulfilment = \App\Models\SellerFulfilment::where("order_id", $order->id)->first();
        if (empty($data['track']) && $fulfilment) {
            $data['track'] = (object)[
                'id'           => $fulfilment->id,
                'order_id'     => $order->id,
                'transname'    => $fulfilment->transporter_name,
                'transcontact' => $fulfilment->transporter_contact,
                'lrno'         => $fulfilment->lr_number,
                'billty'       => $fulfilment->lr_document_path,
                'status'       => $fulfilment->fulfilment_status === 'dispatched' ? 1 : 0,
                'orderno'      => $orderno,
                'text'         => $fulfilment->freight_terms,
            ];
        }
        $data['seller_fulfilment'] = $fulfilment;
        $data['freight_terms'] = $fulfilment?->freight_terms ?? 'To-Pay (Buyer-Paid Freight)';
        try {
            $data['logistics_summary'] = app(\App\Services\SellerFulfilmentService::class)->getParentOrderLogisticsSummary($order);
        } catch (\Throwable $e) {
            $data['logistics_summary'] = null;
        }

        $isDelivered = $data['status']->contains(function ($s) {
            $st = strtolower(trim((string) ($s->status ?? '')));
            return str_contains($st, 'deliver') || str_contains($st, 'complet');
        }) || ($fulfilment && (!empty($fulfilment->buyer_acknowledged_at) || in_array(strtolower((string) $fulfilment->fulfilment_status), ['delivered', 'completed'], true)));

        $isCancelled = $data['status']->contains(function ($s) {
            $st = strtolower(trim((string) ($s->status ?? '')));
            return str_contains($st, 'cancel') || str_contains($st, 'reject');
        });
        $isOutOrDispatched = $data['status']->contains(function ($s) {
            $st = strtolower(trim((string) ($s->status ?? '')));
            return str_contains($st, 'out for') || str_contains($st, 'transit') || str_contains($st, 'dispatch');
        }) || ($fulfilment && $fulfilment->isDispatched());

        $rawInvNo = trim((string) ($data['track']?->invoiceno ?? $fulfilment?->seller_invoice_no ?? ''));
        $rawInvFile = trim((string) ($data['track']?->invoice ?? $fulfilment?->seller_invoice_path ?? ''));
        $cleanSellerInvNo = ($rawInvNo !== '' && strtoupper($rawInvNo) !== 'NA') ? $rawInvNo : null;
        $hasSellerInvFile = ($rawInvFile !== '' && strtoupper($rawInvFile) !== 'NA');
        $sellerInvoiceDownloadUrl = ($isDelivered && $hasSellerInvFile) ? Helper::imageUrl($rawInvFile) : null;

        $rawEwayNo = trim((string) ($data['track']?->ewaybillno ?? $fulfilment?->ewaybill_no ?? ''));
        $rawEwayFile = trim((string) ($data['track']?->ewaybill_file ?? $fulfilment?->ewaybill_path ?? ''));
        $cleanEwayNo = ($rawEwayNo !== '' && strtoupper($rawEwayNo) !== 'NA') ? $rawEwayNo : null;
        $ewayUrl = ($isDelivered && $rawEwayFile !== '' && strtoupper($rawEwayFile) !== 'NA') ? Helper::imageUrl($rawEwayFile) : null;

        if(!empty($data['track'])){
            if($data['track']->lrno!='' && $data['track']->lrno!='NA'){
                $data['invoiceurl'] = url('/invoice/order/'.$orderno.'?doc=invoice');
            } else {
                $data['invoiceurl'] = $isDelivered ? url('/invoice/order/'.$orderno.'?doc=invoice') : null;
            }
        } else {
            $data['invoiceurl'] = $isDelivered ? url('/invoice/order/'.$orderno.'?doc=invoice') : null;
        }
        $data['order_details_receipt_url'] = url('/invoice/order/' . $orderno . '?doc=order_details');
        $data['is_delivered'] = $isDelivered;
        $data['can_acknowledge'] = !$isDelivered && !$isCancelled && $isOutOrDispatched;
        $data['seller_fulfilment_id'] = $fulfilment?->id;
        $data['seller_invoice_no'] = $isDelivered ? $cleanSellerInvNo : null;
        $data['seller_invoice_url'] = $sellerInvoiceDownloadUrl;
        $data['seller_invoice_uploaded'] = ($cleanSellerInvNo !== null || $hasSellerInvFile);
        $data['ewaybill_no'] = $isDelivered ? $cleanEwayNo : null;
        $data['ewaybill_url'] = $ewayUrl;

        $windowService = app(\App\Services\OrderWindowPolicyService::class);
        $data['cancel_window'] = $windowService->computeCancelWindow($order, $data['status'], $fulfilment, $data['track']);
        $data['return_exchange_window'] = $windowService->computeReturnExchangeWindow($order, $data['status'], $fulfilment);

        return response()->json(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$data]);
    }

    /**
     * GET /api/order/cancel-reasons
     * Return standard cancellation window hours & common cancellation reasons.
     */
    public function cancelReasons()
    {
        $service = app(\App\Services\OrderWindowPolicyService::class);
        return response()->json([
            'status' => true,
            'code'   => 100,
            'data'   => [
                'cancel_window_hours' => (int) config('returns.cancel_window_hours', 24),
                'reasons'             => $service->getCancelReasons(),
            ],
        ]);
    }

    /**
     * POST /api/order/cancel
     * Cancel a buyer order within 24 hours with a mandatory reason (and 'why' details when Other is chosen).
     */
    public function cancelOrder(Request $request)
    {
        $orderNo = trim((string) ($request->input('orderno') ?? ''));
        $orderId = (int) $request->input('order_id', 0);
        $customerId = (int) ($request->input('customer_id') ?? $request->input('userid') ?? $request->user()?->id ?? 0);
        $reasonCode = trim((string) ($request->input('reason_code') ?? $request->input('reason') ?? ''));
        $otherReason = $request->input('other_reason') ?? $request->input('reason_note') ?? $request->input('why');

        if ($orderId <= 0 && $orderNo === '') {
            return response()->json(['status' => false, 'code' => 422, 'msg' => 'Order number or ID is required.'], 422);
        }
        if ($reasonCode === '') {
            return response()->json(['status' => false, 'code' => 422, 'msg' => 'Please select a cancellation reason.'], 422);
        }

        $order = $orderId > 0 ? Order::find($orderId) : Order::where('orderno', $orderNo)->first();
        if (!$order) {
            return response()->json(['status' => false, 'code' => 404, 'msg' => 'Order not found.'], 404);
        }

        try {
            $result = app(\App\Services\OrderWindowPolicyService::class)->cancelBuyerOrder(
                $order,
                $customerId,
                $reasonCode,
                is_string($otherReason) ? $otherReason : null
            );

            return response()->json([
                'status' => true,
                'code'   => 100,
                'msg'    => "Order #{$order->orderno} has been cancelled successfully.",
                'data'   => $result,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $errors = $e->errors();
            $firstMsg = collect($errors)->flatten()->first() ?: 'Unable to cancel this order.';
            $statusCode = isset($errors['customer']) ? 403 : 422;
            return response()->json([
                'status' => false,
                'code'   => $statusCode,
                'msg'    => $firstMsg,
                'errors' => $errors,
            ], $statusCode);
        }
    }

    /**
     * POST /api/order/acknowledge
     * Buyer acknowledges delivery from Order History, marking status as Successfully Delivered.
     */
    public function acknowledgeDelivery(Request $request)
    {
        $orderNo = trim((string) ($request->input('orderno') ?? ''));
        $orderId = (int) $request->input('order_id', 0);
        $customerId = (int) ($request->input('customer_id') ?? $request->input('userid') ?? $request->user()?->id ?? 0);
        $notes = trim((string) ($request->input('notes') ?? ''));

        if ($orderId <= 0 && $orderNo === '') {
            return response()->json(['status' => false, 'code' => 422, 'msg' => 'Order number or ID is required.'], 422);
        }

        $order = $orderId > 0
            ? Order::find($orderId)
            : Order::where('orderno', $orderNo)->first();

        if (!$order) {
            return response()->json(['status' => false, 'code' => 404, 'msg' => 'Order not found.'], 404);
        }

        $effectiveCustomerId = $customerId > 0 ? $customerId : (int) $order->customer_id;
        if ((int) $order->customer_id !== $effectiveCustomerId) {
            return response()->json(['status' => false, 'code' => 403, 'msg' => 'Unauthorized to acknowledge this order.'], 403);
        }

        try {
            $fulfilmentService = app(\App\Services\SellerFulfilmentService::class);
            $fulfilment = $fulfilmentService->getOrCreateFulfilment($order);
            $customerName = (string) ($order->customer?->name ?? 'Buyer');
            $updated = $fulfilmentService->acknowledgeReceipt(
                $fulfilment,
                $effectiveCustomerId,
                $customerName,
                $notes !== '' ? $notes : null
            );

            return response()->json([
                'status' => true,
                'code'   => 100,
                'msg'    => 'Order acknowledged and marked Successfully Delivered.',
                'data'   => $updated,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $errors = $e->errors();
            $firstMsg = collect($errors)->flatten()->first() ?: 'Unable to acknowledge delivery.';
            return response()->json([
                'status' => false,
                'code'   => 422,
                'msg'    => $firstMsg,
                'errors' => $errors,
            ], 422);
        }
    }

    /**
     * Get 3 alternative sellers offering similar products when an order is rejected or unavailable.
     */
    public function getAlternativeSellersForOrder(Request $request, $orderno = null)
    {
        $orderno = $orderno ?? $request->get('orderno');
        $order = Order::where("orderno", $orderno)->first();

        if (!$order) {
            return response()->json(["status" => false, "code" => 404, "msg" => "Order not found", "data" => []], 404);
        }

        $alternatives = $this->findAlternativeSellers($order);

        return response()->json([
            "status" => true,
            "code"   => 200,
            "msg"    => "Alternative sellers retrieved successfully",
            "data"   => [
                "orderno"             => $order->orderno,
                "rejection_reason"    => DB::table("order_status")->where("order_no", $orderno)->where('status', 'like', '%reject%')->value('msg'),
                "alternative_sellers" => $alternatives,
            ]
        ]);
    }

    /**
     * Helper to find up to 3 alternative sellers in the same category/catalog.
     */
    public function findAlternativeSellers($order)
    {
        $orderItems = DB::table('orderdetail')->where('order_id', $order->id)->get();
        $categoryIds = [];

        foreach ($orderItems as $item) {
            $prod = Product::where('name', $item->productname)->first();
            if ($prod && $prod->category_id) {
                $categoryIds[] = $prod->category_id;
            }
        }

        $sellerUserIds = Product::where('user_id', '!=', $order->user_id)
            ->when(!empty($categoryIds), fn ($q) => $q->whereIn('category_id', $categoryIds))
            ->pluck('user_id')
            ->unique();

        $companies = Company::whereIn('user_id', $sellerUserIds)->take(3)->get();

        // Fallback to any active companies if fewer than 3 found in exact category
        if ($companies->count() < 3) {
            $needed = 3 - $companies->count();
            $fallbacks = Company::where('user_id', '!=', $order->user_id)
                ->whereNotIn('id', $companies->pluck('id'))
                ->take($needed)
                ->get();
            $companies = $companies->merge($fallbacks);
        }

        return $companies->map(function ($s) {
            $sampleProd = Product::where('user_id', $s->user_id)->first();
            return [
                'seller_id'      => $s->user_id,
                'company_name'   => $s->name ?? 'Verified Seller',
                'city'           => $s->city ?? 'National Hub',
                'state'          => $s->state ?? 'India',
                'rating'         => 4.8,
                'sample_product' => $sampleProd ? $sampleProd->name : 'Similar Catalog Item',
                'delivery_est'   => '2-4 Business Days',
            ];
        })->values();
    }
    
    public function sellerorderlist(Request $request)
    {
        $authUser = Auth::user();
        $sellerId = ($authUser && method_exists($authUser, 'resolveSellerUserId'))
            ? $authUser->resolveSellerUserId()
            : (int) Auth::user()->id;
        $query = Order::where("user_id", $sellerId)->paidOrders();

        // Filter by Order Number
        if ($request->filled('orderno')) {
            $query->where('orderno', 'like', '%' . trim($request->input('orderno')) . '%');
        }

        // Filter by Date Range
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereDate('created_at', '>=', $request->input('from_date'))
                  ->whereDate('created_at', '<=', $request->input('to_date'));
        } elseif ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->input('from_date'));
        } elseif ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->input('to_date'));
        }

        // Filter by Status (from GET param e.g. status=Order Received or dropdown)
        $statusFilter = $request->input('status');
        if (empty($statusFilter)) {
            // Handle if status came from route string like status=Order Received
            foreach ($request->all() as $k => $v) {
                if (is_string($v) && str_starts_with($v, 'status=')) {
                    $statusFilter = substr($v, 7);
                    break;
                }
            }
        }

        if (!empty($statusFilter)) {
            $cleanStatus = trim(urldecode($statusFilter));
            $matchingOrderNos = DB::table('order_status as os1')
                ->whereIn('os1.id', function ($sub) {
                    $sub->selectRaw('MAX(id)')->from('order_status')->groupBy('order_no');
                })
                ->where(function ($q) use ($cleanStatus) {
                    $lowerStatus = strtolower($cleanStatus);
                    $q->where('os1.status', $cleanStatus)
                      ->orWhere('os1.status', $lowerStatus);
                    if (in_array($lowerStatus, ['order received', 'pending', 'wait for confirmation'])) {
                        $q->orWhereIn('os1.status', ['pending', 'Wait For Confirmation', 'Order Received']);
                    } elseif (in_array($lowerStatus, ['order processing', 'order processed'])) {
                        $q->orWhereIn('os1.status', ['Order Processing', 'Order Processed']);
                    } elseif (in_array($lowerStatus, ['out for delivery', 'in transit'])) {
                        $q->orWhereIn('os1.status', ['Out For Delivery', 'Out for Delivery', 'In Transit']);
                    } elseif (in_array($lowerStatus, ['delivered', 'successfully delivered', 'completed'])) {
                        $q->orWhereIn('os1.status', ['Delivered', 'Successfully Delivered', 'completed', 'Completed']);
                    }
                })
                ->pluck('order_no');

            $query->whereIn('orderno', $matchingOrderNos);
        }

        $orders = $query->orderBy('id', 'desc')->get();
        $data['list'] = $orders;
        $data['request'] = $request;

        return view('order.list', $data);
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
     * @param  \App\Models\order  $order
     * @return \Illuminate\Http\Response
     */
    public function show($identifier)
    {
        $order = is_numeric($identifier)
            ? (Order::find($identifier) ?: Order::where("orderno", $identifier)->first())
            : Order::where("orderno", $identifier)->first();

        if (!$order) {
            abort(404, 'Order not found.');
        }

        $orderno = $order->orderno;
        $cartattribut = DB::table("orderdetail")
            ->where(function($q) use ($orderno, $order) {
                $q->where("orderno", $orderno)
                  ->orWhere("order_id", $order->id);
            })
            ->get();

        $data['title'] = 'ORDERS';
        $data['order'] = $order;
        $data['orderdetail'] = $cartattribut;
        $data['profile'] = Profile::where("viewon", 'Invoice')->get();
        $authUser = Auth::user();
        $resolvedSellerId = ($authUser && method_exists($authUser, 'resolveSellerUserId'))
            ? $authUser->resolveSellerUserId()
            : (int) $authUser->id;
        $data['seller'] = Company::where("user_id", $resolvedSellerId)->first() ?: Company::where("user_id", $order->user_id)->first();
        $data['buyer'] = $order->customer_id ? Customer::where("id", $order->customer_id)->first() : null;
        $data['track'] = DB::table("order_tracks")
            ->where(function($q) use ($orderno, $order) {
                $q->where("orderno", $orderno)
                  ->orWhere("order_id", $order->id);
            })
            ->first();

        $data['fulfilment'] = \Illuminate\Support\Facades\Schema::hasTable('seller_fulfilments')
            ? \App\Models\SellerFulfilment::where("order_id", $order->id)->first()
            : null;

        $data['status'] = DB::table("order_status")
            ->where(function($q) use ($orderno, $order) {
                $q->where("order_no", $orderno)
                  ->orWhere("order_id", $order->id);
            })
            ->orderBy('id', 'asc')
            ->get();
        
        $coupon_code = !empty($order->coupon_code) ? json_decode($order->coupon_code) : null; 
        return view('order.detail', $data);
    }
    public function renderOrderInvoicePdfBytes(Order $order, string $docType = 'invoice'): string
    {
        require_once public_path().'/mpdf/vendor/autoload.php';
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8','format' => 'A4','margin_left' => 10, 'margin_right' => 10, 'margin_top' => 12, 'margin_bottom' => 12,
        ]);

        $orderno = $order->orderno;
        $orderdetail = DB::table("orderdetail")->where("order_id", $order->id)->get();
        if ($orderdetail->isEmpty()) {
            $orderdetail = DB::table("orderdetail")->where("orderno", $orderno)->get();
        }
        $seller = Company::where("user_id", $order->user_id)->first();
        $sellerUser = DB::table('users')->find($order->user_id);
        $buyer = Customer::where("id", $order->customer_id)->first();
        $track = DB::table("order_tracks")->where("order_id", $order->id)->first()
            ?: DB::table("order_tracks")->where("orderno", $orderno)->first();
        $fulfilment = \Illuminate\Support\Facades\Schema::hasTable('seller_fulfilments')
            ? \App\Models\SellerFulfilment::where("order_id", $order->id)->first()
            : null;

        $sellerName = $seller?->name ?: ($sellerUser?->name ?: 'Apni Factory');
        $sellerAddressParts = array_filter([$seller?->city, $seller?->state, $seller?->pincode]);
        $sellerAddress = !empty($sellerAddressParts) ? implode(' , ', $sellerAddressParts) : "353 - A, Vijay Nagar, Sector A, Mahalaxmi Nagar, Indore, Madhya Pradesh 452010";
        $sellerGstin = $seller?->gst ?: '23AAHCH5310E1Z5';
        $sellerState = $seller?->state ?: 'Madhya Pradesh';
        $dispatchFrom = $seller ? trim("{$seller->city} , {$seller->state} , {$seller->pincode} , India", " ,") : 'Indore , Madhya Pradesh , 452010 , India';

        $buyerName = $buyer?->name ?: ($order->customer_name ?? 'Customer');
        $buyerAddress = $order->location ?: 'NA';
        $buyerGstin = $order->gstorpan ?: 'NA';

        $rawAddr = $order->address;
        $addres = is_string($rawAddr) ? json_decode($rawAddr) : (is_object($rawAddr) ? $rawAddr : null);
        $placeOfDelivery = $addres?->state ?: ($order->state ?? 'NA');
        if ($addres) {
            $dispatchToParts = array_filter([
                $addres->name ?? null,
                $addres->landmark1 ?? null,
                $addres->landmark2 ?? null,
                $addres->city ?? null,
                $addres->state ?? null,
                $addres->pincode ?? null,
                $addres->country ?? null,
                $addres->phoneno ?? null,
            ]);
            $dispatchTo = implode(', ', $dispatchToParts);
        } else {
            $dispatchTo = $order->address ?: ($buyerName . ', ' . $buyerAddress);
        }

        $taxis = 'csgst';
        $taxamount = floatval($order->taxamount ?? 0);
        $cgst = '-';
        $sgst = '-';
        $igst = '-';

        $rawTax = !empty($order->taxdetail) ? (is_string($order->taxdetail) ? json_decode($order->taxdetail) : $order->taxdetail) : [];
        if (!empty($rawTax) && is_array($rawTax) && isset($rawTax[0])) {
            $firstTax = $rawTax[0];
            $tName = is_object($firstTax) ? ($firstTax->name ?? '') : ($firstTax['name'] ?? '');
            $tVal = floatval(is_object($firstTax) ? ($firstTax->value ?? 0) : ($firstTax['value'] ?? 0));
            if ($tVal > 0) { $taxamount = $tVal; }

            if (stripos($tName, 'IGST') !== false) {
                $taxis = 'igst';
                $igst = number_format($taxamount, 2);
            } else {
                $taxis = 'csgst';
                $half = round($taxamount / 2, 2);
                $cgst = number_format($half, 2);
                $sgst = number_format($half, 2);
            }
        } elseif ($taxamount > 0) {
            $half = round($taxamount / 2, 2);
            $cgst = number_format($half, 2);
            $sgst = number_format($half, 2);
        }

        $amount_in_words = 'INR ' . number_format((float)$order->grandtotal, 2);
        if (class_exists('\NumberFormatter')) {
            try {
                $formatter = new \NumberFormatter("en_IN", \NumberFormatter::SPELLOUT);
                $formatted = $formatter->format(round((float)$order->grandtotal, 2));
                if ($formatted) {
                    $amount_in_words = ucwords($formatted) . ' Rupees Only';
                }
            } catch (\Throwable $e) {}
        }

        $rawInvNo = trim((string) ($track?->invoiceno ?? $fulfilment?->seller_invoice_no ?? ''));
        $sellerInvNo = ($rawInvNo !== '' && strtoupper($rawInvNo) !== 'NA') ? $rawInvNo : '';
        $isPermanentOrderDetails = in_array(strtolower(trim($docType)), ['order_details', 'details', 'receipt', 'order_receipt'], true);
        $isTaxInvoice = !$isPermanentOrderDetails && ($sellerInvNo !== '');

        $documentTitle = $isTaxInvoice ? 'TAX INVOICE' : 'ORDER DETAILS';
        $invoiceNoDisplay = $isTaxInvoice ? $sellerInvNo : '';
        $invoiceDate = $track?->updated_at
            ? Helper::formatIndianDateTime($track->updated_at, 'd M Y', '', false)
            : Helper::formatIndianDateTime($order->created_at ?? now(), 'd M Y', now()->setTimezone('Asia/Kolkata')->format('d M Y'), false);
        $orderDate = Helper::formatIndianDateTime($order->created_at ?? now(), 'd M Y, h:i A', now()->setTimezone('Asia/Kolkata')->format('d M Y, h:i A'));
        $dispatchDateRaw = $fulfilment?->dispatched_at ?: ($track?->updated_at ?: $track?->created_at);
        $dispatchDate = $dispatchDateRaw
            ? Helper::formatIndianDateTime($dispatchDateRaw, 'd M Y', $orderDate, false)
            : 'Pending Dispatch';

        $rawEwayNo = trim((string) ($track?->ewaybillno ?? $fulfilment?->ewaybill_no ?? ''));
        $ewayBillNo = ($rawEwayNo !== '' && strtoupper($rawEwayNo) !== 'NA') ? $rawEwayNo : '';

        $rawTransName = trim((string) ($track?->transname ?? $fulfilment?->transporter_name ?? ''));
        $rawLrNo = trim((string) ($track?->lrno ?? $fulfilment?->lr_number ?? ''));
        $rawTransContact = trim((string) ($track?->transcontact ?? $fulfilment?->transporter_contact ?? ''));

        $data = [
            'document_title'          => $documentTitle,
            'is_tax_invoice'          => $isTaxInvoice,
            'is_permanent_details'    => $isPermanentOrderDetails,
            'seller_name'             => $sellerName,
            'seller_address'          => $sellerAddress,
            'seller_gstin'            => $sellerGstin,
            'buyer_name'              => $buyerName,
            'buyer_address'           => $buyerAddress,
            'buyer_gstin'             => $buyerGstin,
            'invoice_no'              => $invoiceNoDisplay,
            'invoice_date'            => $invoiceDate,
            'eway_bill_no'            => $ewayBillNo,
            'order_id'                => $orderno,
            'order_date'              => $orderDate,
            'placeofsupply'           => $sellerState,
            'placeofdelivery'         => $placeOfDelivery,
            'orderdetail'             => $orderdetail,
            'subtotal'                => floatval($order->netamount ?? 0),
            'sellercouponamount'      => floatval($order->sellercouponamount ?? 0),
            'admincouponamount'       => floatval($order->admincouponamount ?? 0),
            'nettaxableamount'        => floatval($order->netamount ?? 0),
            'taxis'                   => $taxis,
            'cgst'                    => $cgst,
            'sgst'                    => $sgst,
            'igst'                    => $igst,
            'tax'                     => $taxamount,
            'grandtotal'              => floatval($order->grandtotal ?? 0),
            'amount_in_words'         => $amount_in_words,
            'dispatch_date'           => $dispatchDate,
            'transporter'             => ($rawTransName !== '' && strtoupper($rawTransName) !== 'NA') ? $rawTransName : 'Pending Dispatch',
            'lr_no'                   => ($rawLrNo !== '' && strtoupper($rawLrNo) !== 'NA') ? $rawLrNo : 'Pending',
            'transportno'             => ($rawTransContact !== '' && strtoupper($rawTransContact) !== 'NA') ? $rawTransContact : '—',
            'note'                    => trim((string) ($track?->text ?? '')) ?: '—',
            'dispatchfrom'            => $dispatchFrom,
            'dispatchto'              => $dispatchTo,
        ];

        $html = view('order.orderinvoice', $data)->render();
        $mpdf->WriteHTML($html);
        $prefix = $isTaxInvoice ? 'tax-invoice' : 'order-details';
        return $mpdf->Output("{$prefix}-{$orderno}.pdf", 'S');
    }

    public function invoiceforappuser(Request $request, $orderno){
        $order = is_numeric($orderno)
            ? (Order::find($orderno) ?: Order::where("orderno", $orderno)->first())
            : Order::where("orderno", $orderno)->first();
        if (!$order) {
            abort(404, 'Order not found.');
        }

        $docType = (string) $request->query('doc', $request->query('mode', 'invoice'));
        $pdfContent = $this->renderOrderInvoicePdfBytes($order, $docType);
        $slug = in_array(strtolower(trim($docType)), ['order_details', 'details', 'receipt', 'order_receipt'], true) ? 'order-details' : 'invoice';

        return Response::make($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $slug . '-' . $order->orderno . '.pdf"'
        ]); 
    }

    public function OrderInvoiceForSeller(Request $request, $identifier)
    {
        $order = is_numeric($identifier)
            ? (Order::find($identifier) ?: Order::where("orderno", $identifier)->first())
            : Order::where("orderno", $identifier)->first();
        if (!$order) {
            abort(404, 'Order not found.');
        }

        $user = Auth::user();
        $resolvedSellerId = ($user && method_exists($user, 'resolveSellerUserId')) ? $user->resolveSellerUserId() : (int) ($user?->id ?? 0);
        if ($user && !$user->isAdmin() && (int) $order->user_id !== $resolvedSellerId) {
            abort(403, 'Unauthorized.');
        }

        $docType = (string) $request->query('doc', $request->query('mode', 'invoice'));
        $pdfContent = $this->renderOrderInvoicePdfBytes($order, $docType);
        $slug = in_array(strtolower(trim($docType)), ['order_details', 'details', 'receipt', 'order_receipt'], true) ? 'order-details' : 'order-invoice-format';

        return Response::make($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $slug . '-' . $order->orderno . '.pdf"'
        ]);
    }

    /**
     * Sync seller invoice number, invoice file, transport, and LR across order_tracks,
     * seller_fulfilments, seller_settlements, and invoices.
     */
    public function syncOrderInvoiceAndTrackingLinkage(Order $order, array $fields = []): void
    {
        $invNo = trim((string) ($fields['invoiceno'] ?? $fields['seller_invoice_no'] ?? ''));
        $invPath = trim((string) ($fields['invoice_path'] ?? $fields['seller_invoice_path'] ?? ''));
        $transName = trim((string) ($fields['transname'] ?? $fields['transporter_name'] ?? ''));
        $transContact = trim((string) ($fields['transcontact'] ?? $fields['transporter_contact'] ?? ''));
        $lrNo = trim((string) ($fields['lrno'] ?? $fields['lr_number'] ?? ''));
        $billtyPath = trim((string) ($fields['billty'] ?? $fields['lr_document_path'] ?? ''));
        $ewayBillNo = trim((string) ($fields['ewaybillno'] ?? $fields['ewaybill_no'] ?? ''));
        $ewayBillPath = trim((string) ($fields['ewaybill_file'] ?? $fields['ewaybill_path'] ?? ''));

        $cleanInvNo = ($invNo !== '' && strtoupper($invNo) !== 'NA') ? $invNo : null;
        $cleanInvPath = ($invPath !== '' && strtoupper($invPath) !== 'NA') ? $invPath : null;
        $cleanEwayNo = ($ewayBillNo !== '' && strtoupper($ewayBillNo) !== 'NA') ? $ewayBillNo : null;
        $cleanEwayPath = ($ewayBillPath !== '' && strtoupper($ewayBillPath) !== 'NA') ? $ewayBillPath : null;

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('seller_fulfilments')) {
                $fulfilment = app(\App\Services\SellerFulfilmentService::class)->getOrCreateFulfilment($order);
                $fUpdates = [];
                if ($cleanInvNo && \Illuminate\Support\Facades\Schema::hasColumn('seller_fulfilments', 'seller_invoice_no')) {
                    $fUpdates['seller_invoice_no'] = $cleanInvNo;
                }
                if ($cleanInvPath && \Illuminate\Support\Facades\Schema::hasColumn('seller_fulfilments', 'seller_invoice_path')) {
                    $fUpdates['seller_invoice_path'] = $cleanInvPath;
                    $fUpdates['seller_invoice_uploaded_at'] = now();
                }
                if ($cleanEwayNo && \Illuminate\Support\Facades\Schema::hasColumn('seller_fulfilments', 'ewaybill_no')) {
                    $fUpdates['ewaybill_no'] = $cleanEwayNo;
                }
                if ($cleanEwayPath && \Illuminate\Support\Facades\Schema::hasColumn('seller_fulfilments', 'ewaybill_path')) {
                    $fUpdates['ewaybill_path'] = $cleanEwayPath;
                }
                if ($transName !== '') {
                    $fUpdates['transporter_name'] = $transName;
                }
                if ($transContact !== '') {
                    $fUpdates['transporter_contact'] = $transContact;
                }
                if ($lrNo !== '' && strtoupper($lrNo) !== 'NA') {
                    $fUpdates['lr_number'] = $lrNo;
                }
                if ($billtyPath !== '' && strtoupper($billtyPath) !== 'NA') {
                    $fUpdates['lr_document_path'] = $billtyPath;
                    $fUpdates['lr_uploaded_at'] = $fulfilment->lr_uploaded_at ?? now();
                }
                if (!empty($fUpdates)) {
                    $fulfilment->update($fUpdates);
                }
            }
        } catch (\Throwable $e) {}

        try {
            if ($cleanInvNo && \Illuminate\Support\Facades\Schema::hasTable('seller_settlements') && \Illuminate\Support\Facades\Schema::hasColumn('seller_settlements', 'seller_invoice_no')) {
                \App\Models\SellerSettlement::where('order_id', $order->id)->update([
                    'seller_invoice_no' => $cleanInvNo,
                ]);
            }
        } catch (\Throwable $e) {}

        try {
            if ($cleanInvNo && \Illuminate\Support\Facades\Schema::hasTable('invoices') && \Illuminate\Support\Facades\Schema::hasColumn('invoices', 'linked_seller_invoice_no')) {
                \App\Models\Invoice::where('order_id', $order->id)->update([
                    'linked_seller_invoice_no' => $cleanInvNo,
                ]);
            }
        } catch (\Throwable $e) {}
    }
    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\order  $order
     * @return \Illuminate\Http\Response
     */
    public function edit(Order $order)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\order  $order
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $order)
    {  
        if (!$order instanceof Order) {
            $order = is_numeric($order)
                ? (Order::find($order) ?: Order::where("orderno", $order)->first())
                : Order::where("orderno", $order)->first();
        }
        if (!$order) {
            abort(404, 'Order not found.');
        }

        $action = $request->action;
        $company = Company::where("user_id", $order->user_id)->first();
    /*   
    //////pending comission updates
    if($action=='trackstatus'){
                $status = $request->status;
            if($status=='1'){
                $transname = $request->transname;
                $transcontact = $request->transcontact;
                $lrno = $request->lrno;
                $invoiceno = $request->invoiceno;
                $note = $request->anote;
                $orderno = $order->orderno;
                $credit = $request->credit;
                $status = '1';
                if ($request->hasFile('builty_file')) {
                    $billty = $request->file('builty_file')->store('uploads', 'public');
                }
                if ($request->hasFile('invoice_file')) {
                    $invoice = $request->file('invoice_file')->store('uploads', 'public');
                }
            }else{
                $transname = 'NA';
                $transcontact = 'NA';
                $lrno = 'NA';
                $invoiceno = 'NA';
                $status = '0';
                $note = $request->rnote;
                $orderno = $order->orderno;
                $credit = $request->credit;
                $invoice = 'NA';
                $billty = 'NA';
            }
            $arry = array( 
                            "order_id"=>$order->id,
                            "transname"=>$transname,
                            "text"=>$note,
                            "transcontact"=>$transcontact,
                            "lrno"=>$lrno,
                            "invoiceno"=>$invoiceno,
                            "status"=>$status,
                            "orderno"=>$orderno,
                            "creditamnt"=>$credit,
                            "billty"=>$billty,
                            "invoice"=>$invoice,
                        );
        $track = DB::table("order_tracks")->where([ "order_id"=>$order->id])->update($arry);
        $refundbuyer = 0;
        if($track){
                $order = Order::where("id",$order->id)->first();
                $grandtotal = $order->grandtotal;
                $commission = 100 - $company->comission;
                $com = ($grandtotal*$commission)/100;
                $curbalance = DB::table("wallet")->where("user_id",$order->user_id)->orderby("id","desc")->first();
                if(empty($curbalance)){$curbalance=0;}else{$curbalance=$curbalance->balance;}
            if($status){
                 ////////////////send to seller that he accept the order/////////////////
                $sendwhatsapp = $this->sendwhatsappmsg($company->mobile,'trackingdetail_updated',$order->orderno);
                $credit = $grandtotal - $com;
                $msg = 'Successfully Credited For #'.$orderno;
                $debit = $refundbuyer = 0;
                $balance = $curbalance+$credit;
            }else{
                $debit = 0;
                $credit = 0;
                $refundbuyer = $grandtotal;
                $balance = $curbalance-$debit;
                $msg = 'Successfully Debited For #'.$orderno;
                 ////////////////send to seller that he reject the order/////////////////
                $sendwhatsapp = $this->sendwhatsappmsg($company->mobile,'order_rejected',$order->orderno);
            }
             $creditary = array( 
                            "user_id"=>$order->user_id,
                            "order_id"=>$order->id,
                            "orderno"=>$orderno,
                            "value"=>$grandtotal,
                            "commission"=>$com,
                            "refundtobuyer"=>$refundbuyer,
                            "debit"=>$debit,
                            "credit"=>$credit,
                            "balance"=>$balance,
                            "addby"=>'system',
                            "msg"=>$msg,
                        );
                 $trackio = DB::table("wallet")->insert($creditary);
        }
        }       */
        if($action=='stausupdate'){ 
            $newStatus = trim((string) $request->status);
            $allowedSellerStatuses = ['Order Received', 'Order Processing', 'Out For Delivery'];
            if ($newStatus === '' || !in_array($newStatus, $allowedSellerStatuses, true)) {
                return back()->withErrors(["Please select one of the allowed statuses: Order Received, Order Processing, or Out For Delivery."]);
            }

            if ($newStatus === 'Out For Delivery') {
                $existingTrack = DB::table('order_tracks')
                    ->where(function ($q) use ($order) {
                        $q->where('order_id', $order->id)->orWhere('orderno', $order->orderno);
                    })
                    ->first();
                $existingFulfilment = \Illuminate\Support\Facades\Schema::hasTable('seller_fulfilments')
                    ? \App\Models\SellerFulfilment::where('order_id', $order->id)->first()
                    : null;

                $savedInvNo = trim((string) ($existingTrack?->invoiceno ?? $existingFulfilment?->seller_invoice_no ?? ''));
                $savedInvFile = trim((string) ($existingTrack?->invoice ?? $existingFulfilment?->seller_invoice_path ?? ''));
                $hasInvNo = $savedInvNo !== '' && strtoupper($savedInvNo) !== 'NA';
                $hasInvFile = $savedInvFile !== '' && strtoupper($savedInvFile) !== 'NA';

                if (!$hasInvNo || !$hasInvFile) {
                    return back()->withErrors([
                        'To change order status to Out For Delivery, please upload both your Seller Invoice Number and Invoice Receipt file in the Invoice Details section first.'
                    ]);
                }
            }

            $statusMsg = trim((string) ($request->msg ?? ''));
            $nowTs = now();
            $arry = array( 
                "order_id"   => $request->orderid ?: $order->id,
                "order_no"   => $request->orderno ?: $order->orderno,
                "user_id"    => $request->userid ?: $order->user_id,
                "status"     => $newStatus,
                "msg"        => $statusMsg,
                "created_at" => $nowTs,
                "updated_at" => $nowTs,
            );
            $track = DB::table("order_status")->insert($arry);
            try {
                \Illuminate\Support\Facades\Cache::forget("seller_pending_orders_{$order->user_id}");
                \App\Helper\Helper::$orderStatusCache = [];
                if ($newStatus === 'Out For Delivery') {
                    app(\App\Services\SellerPayoutService::class)->anchorDispatchWindow($order, $nowTs);
                    if (\Illuminate\Support\Facades\Schema::hasTable('seller_fulfilments')) {
                        $fulfilment = app(\App\Services\SellerFulfilmentService::class)->getOrCreateFulfilment($order);
                        if (!$fulfilment->dispatched_at) {
                            $fulfilment->update([
                                'fulfilment_status' => \App\Models\SellerFulfilment::STATUS_DISPATCHED,
                                'dispatched_at'     => $nowTs,
                            ]);
                        }
                    }
                }
            } catch (\Throwable $e) {}
         ///////////////////SEND TO buyer that order status updated
            $formatted_date = \App\Helper\Helper::formatIndianDateTime($nowTs, 'F j, Y, h:i A');
         $extra[0] = $request->orderno;
         $extra[1] = $newStatus;
         $extra[2] = $formatted_date;
         $extra[3] = $statusMsg; 
         $sendwhatsapp = static::sendtobuyerthatorderstatuschangedororderplaced((string)$request->buyermobile, (string)$newStatus, (string)$request->orderno, (string)$statusMsg);
         ///////////////panel notification to seller
         try {
             $bodybuy = "Your Order #{$request->orderno} Status has changed to : {$request->status}. Please Check The Details in Order Detail.";
             $savenotificationbuy = [
                 "user_id"     => $request->userid,
                 "customer_id" => null,
                 "title"       => "Your Order #{$request->orderno} Status Changed",
                 "msg"         => $bodybuy,
                 "msgread"     => 0,
                 "type"        => "seller",
                 "created_at"  => now(),
                 "updated_at"  => now()
             ];
             DB::table("notifications")->insert($savenotificationbuy); 
         } catch (\Throwable $e) {}

         //////////////firebase notification to buyermobile
         try {
             $token = Customer::where("mobile", $request->buyermobile)->first();
             if ($token) {
                 $tokenid = app(\App\Services\NotificationService::class)->resolveCustomerToken($token) ?? '';
                 $title = 'Your Order Status is Updated !!!';
                 $screendataid = (string)$request->orderno;
                 $mobilescreen = 'track_order';
                 $body = 'Your Order of OrderID #' . $request->orderno . ' status has Changed to ' . $request->status . ' Please Check Your Order Details';
                 if ($tokenid !== '') {
                     app(\App\Services\NotificationService::class)->sendFcmPush($tokenid, $title, $body, [
                         'screen' => $mobilescreen,
                         'screenid' => $screendataid,
                     ]);
                 }
                 $savenotification = [
                     "customer_id" => $token->id,
                     "user_id"     => null,
                     "title"       => "Your Order #{$request->orderno} Status Changed",
                     "msg"         => $body,
                     "msgread"     => 0,
                     "type"        => "customer",
                     "created_at"  => now(),
                     "updated_at"  => now()
                 ];
                 DB::table("notifications")->insert($savenotification); 
             }
         } catch (\Throwable $e) {}
            return back()->withSuccess(["Order status updated to {$newStatus}."]);
        }
        // =========================================================================
        // ORDER WORKFLOW ACTIONS: Accept, Dispatch/Tracking, Update Tracking, Reject
        // =========================================================================
        $orderno = $order->orderno;
        $buyer = $order->customer_id ? Customer::find($order->customer_id) : null;
        $buyerMobile = $request->buyermobile ?: ($buyer?->mobile ?: '');

        // 1. REJECT ORDER ACTION
        if ($action == 'reject_order' || ($action == 'trackstatus' && $request->input('status') == 'Reject')) {
            $note = $request->input('rnote') ?: $request->input('anote') ?: 'Order rejected by seller.';
            
            DB::table("order_status")->insert([
                "order_id"   => $order->id,
                "order_no"   => $orderno,
                "user_id"    => $order->user_id,
                "status"     => 'Rejected',
                "msg"        => $note,
                "created_at" => now(),
                "updated_at" => now(),
            ]);

            $trackData = [
                "order_id"     => $order->id,
                "transname"    => '',
                "text"         => $note,
                "transcontact" => '',
                "lrno"         => '',
                "invoiceno"    => '',
                "status"       => '0',
                "orderno"      => $orderno,
                "creditamnt"   => '0',
                "billty"       => 'NA',
                "invoice"      => 'NA',
            ];
            \App\Helper\Helper::upsertOrderTrack((int) $order->id, $trackData, (string) $orderno);

            try {
                if ($company?->mobile) {
                    $this->sendwhatsappmsg($company->mobile, 'order_rejected', $orderno);
                }
                if ($buyerMobile) {
                    static::sendtobuyerthatorderstatuschangedororderplaced((string)$buyerMobile, 'Rejected', (string)$orderno, "Order rejected. Reason: {$note}");
                }
                if ($buyer) {
                    \App\Helper\Helper::addnotificationindb(
                        $buyer->id,
                        'customer',
                        "Your Order #{$orderno} was Rejected",
                        "Order #{$orderno} was rejected by seller. Reason: {$note}",
                        [
                            'screen'    => 'orderdetail',
                            'screenid'  => (string) $orderno,
                            'deep_link' => url('/app?' . http_build_query(['screen' => 'orderdetail', 'screenid' => (string) $orderno])),
                        ]
                    );
                }
                \Illuminate\Support\Facades\Cache::forget("seller_pending_orders_{$order->user_id}");
                \App\Helper\Helper::$orderStatusCache = [];
            } catch (\Throwable $e) {}

            return back()->withSuccess(["Order #{$orderno} has been rejected."]);
        }

        // 2a. DEDICATED INVOICE DETAILS ACTION (Invoice No, Invoice Receipt, Optional E-Way Bill No & File)
        if ($action == 'save_invoice_details') {
            $request->validate([
                'invoiceno'     => 'required|string|max:100',
                'invoice_file'  => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',
                'ewaybillno'    => 'nullable|string|max:100',
                'ewaybill_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',
            ]);

            $record = DB::table('order_tracks')->where('order_id', $order->id)->first();
            $fulfilmentExisting = \Illuminate\Support\Facades\Schema::hasTable('seller_fulfilments')
                ? \App\Models\SellerFulfilment::where('order_id', $order->id)->first()
                : null;

            $existingInvoicePath = trim((string) ($record?->invoice ?? $fulfilmentExisting?->seller_invoice_path ?? ''));
            $hasExistingInvoiceFile = ($existingInvoicePath !== '' && strtoupper($existingInvoicePath) !== 'NA');

            if (!$request->hasFile('invoice_file') && !$hasExistingInvoiceFile) {
                return back()->withErrors(['Please upload your Seller Invoice Receipt file (PDF or image) along with the Invoice Number.']);
            }

            $invoicePath = $request->hasFile('invoice_file')
                ? \App\Helper\Helper::storeUploadedDocument($request->file('invoice_file'), 'tracking')
                : ($existingInvoicePath !== '' ? $existingInvoicePath : 'NA');

            $existingEwayPath = trim((string) ($record?->ewaybill_file ?? $fulfilmentExisting?->ewaybill_path ?? ''));
            $ewayPath = $request->hasFile('ewaybill_file')
                ? \App\Helper\Helper::storeUploadedDocument($request->file('ewaybill_file'), 'tracking')
                : ($existingEwayPath !== '' ? $existingEwayPath : null);

            $invNoClean = trim((string) $request->input('invoiceno'));
            $ewayNoClean = trim((string) $request->input('ewaybillno', ''));

            $trackData = [
                'order_id'      => $order->id,
                'orderno'       => $orderno,
                'invoiceno'     => $invNoClean,
                'invoice'       => $invoicePath,
                'ewaybillno'    => $ewayNoClean !== '' ? $ewayNoClean : null,
                'ewaybill_file' => $ewayPath,
                'status'        => $record?->status ?? '1',
                'creditamnt'    => $record?->creditamnt ?? '0',
                'transname'     => $record?->transname ?? '',
                'transcontact'  => $record?->transcontact ?? '',
                'lrno'          => $record?->lrno ?? '',
                'billty'        => $record?->billty ?? 'NA',
                'text'          => $record?->text ?? 'Seller Invoice Details Saved',
            ];

            \App\Helper\Helper::upsertOrderTrack((int) $order->id, $trackData, (string) $orderno);

            $this->syncOrderInvoiceAndTrackingLinkage($order, [
                'invoiceno'     => $invNoClean,
                'invoice_path'  => $invoicePath,
                'ewaybillno'    => $trackData['ewaybillno'] ?? '',
                'ewaybill_file' => $ewayPath ?? '',
            ]);

            return back()->withSuccess(["Invoice details saved for Order #{$orderno}. Tax Invoice is now ready with Invoice No. {$invNoClean}."]);
        }

        // 2. DISPATCH ORDER ACTION (Tracking Details separated from Invoice Details)
        $isDispatchAction = ($action == 'dispatch_order') || 
                            ($action == 'trackstatus' && $request->input('status') == 'Accept' && ($request->filled('lrno') || $request->filled('dispatch_now')));

        if ($isDispatchAction) {
            $transname    = trim((string) $request->input('transname', ''));
            $transcontact = trim((string) $request->input('transcontact', ''));
            $lrno         = trim((string) $request->input('lrno', ''));
            $invoiceno    = trim((string) $request->input('invoiceno', ''));
            $note         = trim((string) $request->input('anote', ''));

            $billty = $request->hasFile('builty_file') ? \App\Helper\Helper::storeUploadedDocument($request->file('builty_file'), 'tracking') : null;
            $invoice = $request->hasFile('invoice_file') ? \App\Helper\Helper::storeUploadedDocument($request->file('invoice_file'), 'tracking') : null;

            $record = DB::table('order_tracks')->where("order_id", $order->id)->first();
            $effectiveInvoiceNo = $invoiceno !== '' ? $invoiceno : ($record?->invoiceno ?? '');
            $trackData = [
                "order_id"     => $order->id,
                "transname"    => $transname,
                "text"         => $note ?: "Dispatched via {$transname}",
                "transcontact" => $transcontact,
                "lrno"         => $lrno,
                "invoiceno"    => $effectiveInvoiceNo,
                "status"       => '1',
                "orderno"      => $orderno,
                "creditamnt"   => $record?->creditamnt ?? '0',
            ];

            if ($billty) {
                $trackData['billty'] = $billty;
            } elseif (is_null($record)) {
                $trackData['billty'] = 'NA';
            }

            if ($invoice) {
                $trackData['invoice'] = $invoice;
            } elseif (is_null($record)) {
                $trackData['invoice'] = 'NA';
            }

            \App\Helper\Helper::upsertOrderTrack((int) $order->id, $trackData, (string) $orderno);

            // Insert "In Transit" status
            $dispatchMsg = "Order dispatched via {$transname}. LR No: {$lrno}" . ($invoiceno ? ", Invoice No: {$invoiceno}" : "");
            DB::table("order_status")->insert([
                "order_id"   => $order->id,
                "order_no"   => $orderno,
                "user_id"    => $order->user_id,
                "status"     => "In Transit",
                "msg"        => $dispatchMsg,
                "created_at" => now(),
                "updated_at" => now()
            ]);

            try {
                if ($company?->mobile) {
                    $this->orderinvoiceuploadmsgtoseller($company->mobile, Auth::user()->name ?? 'Seller', $orderno, $invoiceno);
                }
                if ($buyerMobile) {
                    static::sendtobuyerthatorderstatuschangedororderplaced(
                        (string)$buyerMobile,
                        'In Transit',
                        (string)$orderno,
                        "Order dispatched via {$transname}. LR No: {$lrno}"
                    );
                }
                if ($buyer) {
                    \App\Helper\Helper::addnotificationindb(
                        $buyer->id,
                        'customer',
                        "Your Order #{$orderno} has been Dispatched",
                        "Your order #{$orderno} has been dispatched via {$transname} (LR No: {$lrno}).",
                        [
                            'screen'    => 'orderdetail',
                            'screenid'  => (string) $orderno,
                            'deep_link' => url('/app?' . http_build_query(['screen' => 'orderdetail', 'screenid' => (string) $orderno])),
                        ]
                    );
                }
                \Illuminate\Support\Facades\Cache::forget("seller_pending_orders_{$order->user_id}");
                \App\Helper\Helper::$orderStatusCache = [];
                app(\App\Services\SellerPayoutService::class)->anchorDispatchWindow($order, now());
            } catch (\Throwable $e) {}

            $this->syncOrderInvoiceAndTrackingLinkage($order, [
                'invoiceno'    => $invoiceno,
                'invoice_path' => $invoice,
                'transname'    => $transname,
                'transcontact' => $transcontact,
                'lrno'         => $lrno,
                'billty'       => $billty,
            ]);

            return back()->withSuccess(["Order #{$orderno} successfully dispatched with tracking details! Status changed to In Transit. Your 21-day payout countdown has started."]);
        }

        // 2b. SELLER INVOICE & LOGISTICS UPLOAD (can be uploaded before or after dispatch)
        if ($action == 'upload_seller_invoice') {
            $transname    = $request->input('transname', '');
            $transcontact = $request->input('transcontact', '');
            $lrno         = $request->input('lrno', '');
            $invoiceno    = trim((string) $request->input('invoiceno', ''));
            $note         = $request->input('anote', '');

            if ($invoiceno === '' && !$request->hasFile('invoice_file') && $lrno === '') {
                return back()->with('error', 'Please enter your Seller Invoice Number or attach an Invoice / LR file.');
            }

            $record = DB::table('order_tracks')->where("order_id", $order->id)->first();
            $invoicePath = $request->hasFile('invoice_file')
                ? \App\Helper\Helper::storeUploadedDocument($request->file('invoice_file'), 'tracking')
                : ($record?->invoice ?? 'NA');
            $billtyPath = $request->hasFile('builty_file')
                ? \App\Helper\Helper::storeUploadedDocument($request->file('builty_file'), 'tracking')
                : ($record?->billty ?? 'NA');

            $trackData = [
                "order_id"     => $order->id,
                "transname"    => $transname !== '' ? $transname : ($record?->transname ?? ''),
                "text"         => $note !== '' ? $note : ($record?->text ?? 'Seller Invoice & Transport Details Uploaded'),
                "transcontact" => $transcontact !== '' ? $transcontact : ($record?->transcontact ?? ''),
                "lrno"         => $lrno !== '' ? $lrno : ($record?->lrno ?? ''),
                "invoiceno"    => $invoiceno !== '' ? $invoiceno : ($record?->invoiceno ?? ''),
                "status"       => $record?->status ?? '1',
                "orderno"      => $orderno,
                "creditamnt"   => $record?->creditamnt ?? '0',
                "invoice"      => $invoicePath,
                "billty"       => $billtyPath,
            ];

            \App\Helper\Helper::upsertOrderTrack((int) $order->id, $trackData, (string) $orderno);

            $this->syncOrderInvoiceAndTrackingLinkage($order, [
                'invoiceno'    => $trackData['invoiceno'],
                'invoice_path' => $invoicePath,
                'transname'    => $trackData['transname'],
                'transcontact' => $trackData['transcontact'],
                'lrno'         => $trackData['lrno'],
                'billty'       => $billtyPath,
            ]);

            return back()->with('success', "Seller Invoice & transport details saved for Order #{$orderno}.");
        }

        // 3. UPDATE TRACKING DETAILS (Transport / LR / Bilty only, preserving Invoice Details)
        if ($action == 'update_tracking') {
            $record = DB::table('order_tracks')->where('order_id', $order->id)->first();
            $transname    = trim((string) $request->input('transname', ''));
            $transcontact = trim((string) $request->input('transcontact', ''));
            $lrno         = trim((string) $request->input('lrno', ''));
            $invoiceno    = $request->has('invoiceno') ? trim((string) $request->input('invoiceno', '')) : (string) ($record?->invoiceno ?? '');
            $note         = trim((string) $request->input('anote', ''));

            $trackData = [
                "transname"    => $transname,
                "text"         => $note,
                "transcontact" => $transcontact,
                "lrno"         => $lrno,
                "invoiceno"    => $invoiceno,
            ];

            if ($request->hasFile('builty_file')) {
                $trackData['billty'] = \App\Helper\Helper::storeUploadedDocument($request->file('builty_file'), 'tracking');
            }
            if ($request->hasFile('invoice_file')) {
                $trackData['invoice'] = \App\Helper\Helper::storeUploadedDocument($request->file('invoice_file'), 'tracking');
            }

            \App\Helper\Helper::upsertOrderTrack((int) $order->id, $trackData, (string) $orderno);

            $this->syncOrderInvoiceAndTrackingLinkage($order, [
                'invoiceno'    => $invoiceno,
                'invoice_path' => $trackData['invoice'] ?? '',
                'transname'    => $transname,
                'transcontact' => $transcontact,
                'lrno'         => $lrno,
                'billty'       => $trackData['billty'] ?? '',
            ]);

            return back()->withSuccess(["Tracking details updated successfully."]);
        }

        // 4. ACCEPT ORDER ACTION (Initial confirmation - no tracking required yet)
        if ($action == 'accept_order' || ($action == 'trackstatus' && $request->input('status') == 'Accept')) {
            $note = $request->input('anote', '');
            $acceptMsg = !empty($note) ? $note : "Order accepted by seller and is now being processed.";

            // Insert "Order Processed" status into order_status table
            DB::table("order_status")->insert([
                "order_id"   => $order->id,
                "order_no"   => $orderno,
                "user_id"    => $order->user_id,
                "status"     => "Order Processed",
                "msg"        => $acceptMsg,
                "created_at" => now(),
                "updated_at" => now()
            ]);

            // Save / update order_tracks with accepted status (1)
            $record = DB::table('order_tracks')->where("order_id", $order->id)->first();
            $trackData = [
                "order_id"     => $order->id,
                "status"       => '1',
                "text"         => $note ?: 'Order Accepted',
                "orderno"      => $orderno,
                "creditamnt"   => '0',
            ];
            if (is_null($record)) {
                $trackData['transname']    = '';
                $trackData['transcontact'] = '';
                $trackData['lrno']         = '';
                $trackData['invoiceno']    = '';
                $trackData['billty']       = 'NA';
                $trackData['invoice']      = 'NA';
            }
            \App\Helper\Helper::upsertOrderTrack((int) $order->id, $trackData, (string) $orderno);

            try {
                if ($company?->mobile) {
                    $this->sendwhatsappmsg($company->mobile, 'trackingdetail_updated', $orderno);
                }
                if ($buyerMobile) {
                    static::sendtobuyerthatorderstatuschangedororderplaced(
                        (string)$buyerMobile,
                        'Order Processed',
                        (string)$orderno,
                        'Your order has been confirmed and accepted by the seller.'
                    );
                }
                if ($buyer) {
                    \App\Helper\Helper::addnotificationindb(
                        $buyer->id,
                        'customer',
                        "Your Order #{$orderno} has been Accepted",
                        "The seller has accepted order #{$orderno}. It is now in processing.",
                        [
                            'screen'    => 'orderdetail',
                            'screenid'  => (string) $orderno,
                            'deep_link' => url('/app?' . http_build_query(['screen' => 'orderdetail', 'screenid' => (string) $orderno])),
                        ]
                    );
                }
                \Illuminate\Support\Facades\Cache::forget("seller_pending_orders_{$order->user_id}");
                \App\Helper\Helper::$orderStatusCache = [];
            } catch (\Throwable $e) {}

            return back()->withSuccess(["Order accepted successfully! Status changed to Order Processed. You can enter tracking details when the order is ready for dispatch."]);
        }
         return back()->withSuccess(["Request Successfully Updated"]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\order  $order
     * @return \Illuminate\Http\Response
     */
    public function destroy(Order $order)
    {
        //
    }
     public function generatePdf_ofcreditnotetoseller($id)
    {
        $walletRow = DB::table("wallet")->find($id);
        if (!$walletRow) {
            abort(404, 'Commission invoice / settlement statement not found.');
        }

        $service = app(\App\Services\CommissionSettlementInvoiceService::class);
        $data = $service->buildStatementDataFromWallet($walletRow);
        $pdfContent = $service->renderPdfBytes($data);

        $safeNo = preg_replace('/[^A-Za-z0-9_-]/', '-', (string) $data['invoice_no']);
        return \Illuminate\Support\Facades\Response::make($pdfContent, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="commission-settlement-' . $safeNo . '.pdf"',
        ]);
    }
   /* public function invoiceforappuser($orderno){
         $record = DB::table('order_tracks')->where("orderno", $orderno)->first('invoice');
         // If the record doesn't exist or invoice is null
    if (!$record || !$record->invoice) {
        abort(404, 'Invoice not found.');
    }

    // Get the full physical path of the invoice (e.g., storage/app/invoices/inv_123.pdf)
    // Adjust storage_path() depending on where you store your documents
    $filePath = storage_path('/app/public/' . $record->invoice);

    // Verify if the file actually exists on the server
    if (!file_exists($filePath)) {
        abort(404, 'File not found on server.');
    }

    // Determine the correct MIME type dynamically
    $mimeType = mime_content_type($filePath);

    // Return the file as an inline response (opens directly in the browser)
    return response()->file($filePath, [
        'Content-Type' => $mimeType,
        'Content-Disposition' => 'inline; filename="' . $record->invoice . '"',
    ]);
    }*/
}
