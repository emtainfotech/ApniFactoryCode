<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SubCatgory;
use App\Models\Category;
use App\Models\MainCategory;
use App\Models\Product;
use App\Models\ProductAttributes;
use App\Models\BoxPacking;
use App\Models\ShadeCard;
use App\Models\Company;
use DB;
use App\Helper\helper;
use App\Models\CustomerAddress;
class CartController extends Controller
{   
    public function relatedproductlistincart(Request $request){
        $userid = $request->userid;
        $related = array();
        $cartRows = DB::table("cart")
            ->where("customer_id", $userid)
            ->get(['product_id', 'category_id']);

        if ($cartRows->isEmpty()) {
            return response()->json(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>[]]);
        }

        $cartProductIds = $cartRows->pluck('product_id')->filter()->unique()->values()->toArray();
        $cartCatIds = $cartRows->pluck('category_id')->filter()->unique()->values()->toArray();
        $companyUserId = (int)(Product::whereIn('id', $cartProductIds)->value('user_id') ?: 0);

        if ($companyUserId <= 0) {
            return response()->json(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>[]]);
        }

        $comp = Company::where('user_id', $companyUserId)->first(['id', 'name']);

        // Strictly scope upsell/related products ONLY to the company currently in cart
        $relatedpr = Product::whereIn("status", ["Active", "active", "1"])
            ->where("user_id", $companyUserId)
            ->whereNotIn("id", $cartProductIds)
            ->orderByDesc("id")
            ->limit(8)
            ->get();

        // Put same-category items from the SAME company first
        if (!empty($cartCatIds) && $relatedpr->isNotEmpty()) {
            $relatedpr = $relatedpr->sortByDesc(function ($p) use ($cartCatIds) {
                return in_array($p->category_id, $cartCatIds) ? 1 : 0;
            })->values();
        }

        foreach($relatedpr as $rel){
            $price = ProductAttributes::where("product_id",$rel->id)->orderby('price','asc')->first();
            if(!$price) continue;
            $rlt = [];
            $rlt['id'] = $rel->id;
            $rlt['name'] = $rel->name;
            $rlt['image'] = $rel->image;
            $rlt['company_id'] = $comp ? (int)$comp->id : 0;
            $rlt['company_name'] = $comp ? (string)$comp->name : '';
            $rlt['color']= Helper::getcolorsnamebyid($price->color);
            $rlt['colorid']= $price->color;
            $quantity=BoxPacking::where("id",$price->quantity)->first();
            $qtyName = $quantity ? $quantity->name : '1 Unit';
            $numPrice = round((float)$price->price, 2);
            $formattedPrice = number_format($numPrice, 2, '.', '');
            $rlt['price'] = '₹' . $formattedPrice . ' (' . $qtyName . ')';
            array_push($related,$rlt);
        }
        return response()->json(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$related]);
    }
    public function updatecartaddress(Request $request){ 
         $addressid =  $request->get('addressid');
         $customerid =  $request->get('userid');
             DB::table("cart")->where("customer_id",$customerid)->update(["addressid"=>$addressid]);
             return response()->json(["status"=>true,"code"=>100,"msg"=>"Successfully Updated"]);
    }
     public function checkavailability(Request $request){ 
         $addressid =  $request->get('addressid');
         $customerid =  $request->get('userid');
         $cart = DB::table("cart")->where("customer_id",$customerid)->first();
         $company_id = $cart->company_id;
         $company = Company::where("id",$company_id)->first();
         $cities = $company->restricted_city;
         if(empty($cities)){ return response()->json(["status"=>true,"code"=>100,"msg"=>"Available in your City"]);}
          $cityy = json_decode($company->restricted_city,true);
         $cusaddress = CustomerAddress::where("id",$addressid)->first();
         $city = $cusaddress->city;
         if (in_array($city, $cityy)) {
                 return response()->json(["status"=>false,"code"=>500,"msg"=>"Not Available in your City"]);
            }else{
                 return response()->json(["status"=>true,"code"=>100,"msg"=>"Available in your City"]);
            }
         return response()->json(["status"=>true,"code"=>100,"msg"=>"Successfully Show","grandtotal"=>$totalprice]);
     }
        public function increasecartqty(Request $request){ 
         $cartid = $request->input('cartattributeid') ?: $request->input('cartid') ?: $request->input('id');
         $qty = (int)($request->input('qty') !== null ? $request->input('qty') : 0);
         $totalprice = 0;

         $attribute = DB::table("cartattribute")->where("id", $cartid)->first();
         if (!$attribute) {
             return response()->json([
                 "status" => false,
                 "code" => 404,
                 "msg" => "Cart item not found",
                 "grandtotal" => 0.0
             ]);
         }

         if ($qty <= 0) {
             $caid = $attribute->cart_id;
             DB::table("cartattribute")->where("id", $cartid)->delete();
             $remainingCount = DB::table("cartattribute")->where("cart_id", $caid)->count();
             if ($remainingCount <= 0) {
                 DB::table("cart")->where("id", $caid)->delete();
             }
             $totalprice = 0;
         } else {
             $unitprice = (float)$attribute->unitprice;
             $totalprice = $unitprice * $qty;
             $tax = (float)($attribute->tax ?: 0);
             $tae = ($totalprice * $tax) / 100;
             DB::table("cartattribute")->where("id", $cartid)->update([
                 "qty" => $qty,
                 "totalprice" => $totalprice,
                 "taxamount" => $tae
             ]);
         }

         $customerid = $attribute->customer_id;
         $grandtotal = (float)DB::table("cartattribute")->where("customer_id", $customerid)->sum('totalprice');

         return response()->json([
             "status" => true,
             "code" => 100,
             "msg" => "Successfully Updated",
             "grandtotal" => (float)$totalprice,
             "cart_total" => (float)$grandtotal
         ]);
     }
     public function checkcartconditions($customerid,$bid,$pid){
         $existing = DB::table("cart")->where("customer_id", $customerid)->first(['company_id']);
         if (!$existing || empty($existing->company_id)) {
             return true;
         }
         $prod = Product::where("id", $pid)->first(['user_id']);
         if (!$prod) {
             return false;
         }
         $company = Company::where("user_id", $prod->user_id)->first(['id']);
         if (!$company) {
             return false;
         }
         return (int)$existing->company_id === (int)$company->id;
     }
       public function addtocart(Request $request){ 
         $attribute=$rt=array();$granttotal=0;$cnt=0;
         $reqdata = $request->json()->all();
         $productid = $reqdata['productid'];
         $userid = $reqdata['userid'];
         $attribute = $reqdata['attributes'];
         $brandid = $reqdata['brandid'] ?? 0;
         $replaceCart = filter_var($reqdata['replace_cart'] ?? false, FILTER_VALIDATE_BOOLEAN);

         $prod = Product::where("id", $productid)->first();
         if (!$prod) {
             return response()->json(["status"=>false,"code"=>500,"msg"=>"Product not found","grandtotal"=>0.0,"counter"=>0,"data"=>[]]);
         }
         $company = Company::where("user_id", $prod->user_id)->first();
         if (!$company) {
             return response()->json(["status"=>false,"code"=>500,"msg"=>"Company not found for product","grandtotal"=>0.0,"counter"=>0,"data"=>[]]);
         }

         $existingCart = DB::table("cart")->where("customer_id", $userid)->first(['company_id']);
         if ($existingCart && !empty($existingCart->company_id) && (int)$existingCart->company_id !== (int)$company->id) {
             if (!$replaceCart) {
                 $existingCompanyName = Helper::getcompanyname($existingCart->company_id) ?: 'another company';
                 return response()->json([
                     "status" => false,
                     "code" => 409,
                     "conflict" => true,
                     "msg" => "Your cart already has items from {$existingCompanyName}. Replace cart to order from {$company->name} instead?",
                     "existing_company_id" => (int)$existingCart->company_id,
                     "existing_company_name" => $existingCompanyName,
                     "new_company_id" => (int)$company->id,
                     "new_company_name" => $company->name,
                     "grandtotal" => 0.0,
                     "counter" => (int)DB::table("cart")->where("customer_id", $userid)->count('id'),
                     "data" => [],
                 ]);
             }
             DB::table("cartattribute")->where("customer_id", $userid)->delete();
             DB::table("cart")->where("customer_id", $userid)->delete();
         }

         // Automatically resolve the least (lowest) product price attribute if none specified
         if (empty($reqdata['attributes'])) {
             $lowestAttr = ProductAttributes::where("product_id", $productid)
                 ->where(function($q) {
                     $q->whereNull('status')->orWhereIn('status', ['active', 'Active', '1']);
                 })
                 ->whereRaw('CAST(price AS DECIMAL(12,2)) > 0')
                 ->orderByRaw('CAST(price AS DECIMAL(12,2)) asc')
                 ->first();
             if ($lowestAttr) {
                 $reqdata['attributes'] = [
                     ['id' => $lowestAttr->id, 'qty' => 1]
                 ];
             }
         }

         $check = DB::table("cart")->where("customer_id",$userid)->where("product_id",$productid)->first();
        if(empty($check)){
             ////////////////////////////////////////if attribute array empty h to entry na ho////
             if(empty($reqdata['attributes'])){
                  return response()->json(["status"=>false,"code"=>500,"msg"=>"Please Add Quantity","grandtotal"=>0.0,"counter"=>0,"data"=>[]]);
                  exit();
             }
             $company = Company::where("user_id",$prod->user_id)->first();
             $company_id = $company->id;
             $cartid = DB::table("cart")->insertGetId(
                array(
                        "product_id"=>$productid,
                        "customer_id"=>$userid,
                        "company_id"=>$company_id,
                        "brand_id"=>$prod->brand_id,
                        "category_id"=>$prod->category_id,
                        "productname"=>$prod->name
                    )
                ); 
              foreach($reqdata['attributes'] as $atrbty){
                  $totalprice=0;
                  $attributedetail = ProductAttributes::where("id",$atrbty['id'])->first();
                  if(!$attributedetail) continue;
                  $price = $attributedetail->price;
                  $fndpcs = BoxPacking::where("id",$attributedetail->quantity)->first();
                  $pcs = $fndpcs ? (int)$fndpcs->pcs : 1;
                  $unitprice = $price*$pcs;
                  $totalprice = $unitprice*$atrbty['qty'];
                  $tot = $totalprice*($prod ? $prod->tax : 0);
                  $cartattribt = array(
                                         "customer_id"=>$userid,
                                         "cart_id"=>$cartid,
                                         "product_attributes_id"=>$atrbty['id'],
                                         "qty"=>$atrbty['qty'],
                                         "boxpcs"=>$pcs,
                                         "unitprice"=>$unitprice,
                                         "totalprice"=>$totalprice,
                                         "prprice"=>$price,
                                         "tax"=>$prod ? $prod->tax : 0,
                                         "taxamount"=>$tot/100
                                      );
                 DB::table("cartattribute")->insert($cartattribt);                   
              }
              $granttotal = DB::table("cartattribute")->where("customer_id",$userid)->sum('totalprice');
              $cnt = DB::table("cart")->where("customer_id",$userid)->count('id');
          return response()->json(["status"=>true,"code"=>100,"msg"=>"Added to Cart","grandtotal"=>floatval($granttotal),"counter"=>$cnt]);
          }else{
              ////product already h but attribute new aa rha h tb
              $cartid = $check->id;
               foreach($reqdata['attributes'] as $atrbty){
                   $atid = $atrbty['id'];
                   $checkattri = DB::table("cartattribute")->where("product_attributes_id",$atid)->where("customer_id",$userid)->first();
                      if(empty($checkattri)){
                          $totalprice=0;
                           $attributedetail = ProductAttributes::where("id",$atrbty['id'])->first();
                           if(!$attributedetail) continue;
                              $price = $attributedetail->price;
                              $fndpcs = BoxPacking::where("id",$attributedetail->quantity)->first();
                              $pcs = $fndpcs ? (int)$fndpcs->pcs : 1;
                              $unitprice = $price*$pcs;
                              $totalprice = $unitprice*$atrbty['qty'];
                              $tot = $totalprice*($prod ? $prod->tax : 0);
                              $cartattribt = array(
                                                     "customer_id"=>$userid,
                                                     "cart_id"=>$cartid,
                                                     "product_attributes_id"=>$atrbty['id'],
                                                     "qty"=>$atrbty['qty'],
                                                     "boxpcs"=>$pcs,
                                                     "unitprice"=>$unitprice,
                                                     "totalprice"=>$totalprice,
                                                     "prprice"=>$price,
                                                     "tax"=>$prod ? $prod->tax : 0,
                                                     "taxamount"=>$tot/100 
                                                  );
                             DB::table("cartattribute")->insert($cartattribt);   
                        $granttotal = DB::table("cartattribute")->where("customer_id",$userid)->sum('totalprice');
                        $cnt = DB::table("cart")->where("customer_id",$userid)->count('id');
                        return response()->json(["status"=>true,"code"=>100,"msg"=>"Added to Cart","grandtotal"=>floatval($granttotal),"counter"=>$cnt]);     
                     } else {
                        $addQty = (int)($atrbty['qty'] ?? 1);
                        $newQty = (int)$checkattri->qty + $addQty;
                        $unitprice = (float)$checkattri->unitprice;
                        $newTotal = $unitprice * $newQty;
                        $tax = $prod ? (float)$prod->tax : 0;
                        $tot = ($newTotal * $tax) / 100;
                        DB::table("cartattribute")->where("id", $checkattri->id)->update([
                            "qty" => $newQty,
                            "totalprice" => $newTotal,
                            "taxamount" => $tot
                        ]);
                        $granttotal = DB::table("cartattribute")->where("customer_id", $userid)->sum('totalprice');
                        $cnt = DB::table("cart")->where("customer_id", $userid)->count('id');
                        return response()->json(["status"=>true,"code"=>100,"msg"=>"Quantity updated in Cart","grandtotal"=>floatval($granttotal),"counter"=>$cnt]);
                     }
              }
         $granttotal = DB::table("cartattribute")->where("customer_id", $userid)->sum('totalprice');
         $cnt = DB::table("cart")->where("customer_id", $userid)->count('id');
         return response()->json(["status"=>true,"code"=>100,"msg"=>"Cart updated","grandtotal"=>floatval($granttotal),"counter"=>$cnt]);
         }
     }
    
    public function usercart(Request $request){ 
        //DB::enableQueryLog();
        $userid = $request->input('userid'); $granttotal=0.0;$netamount=$cnt=$tax=$cpnamt=0.0;$rt=json_decode('{}');
          $couponbyadmin=0;$combinecoupon='0';$cgst=$igst=$sgst=0;  
        //   $cartdetail = DB::table("cart")->select("category_id","id")->where("customer_id",$userid)->groupby("category_id","id")->get();
           $cartdetail = DB::table("cart")->select("category_id")->where("customer_id",$userid)->groupby("category_id")->get();
          if(!empty($cartdetail[0])){
              $rt=array();
          foreach($cartdetail as $crtdt){
              $categoryname = Helper::getcatname($crtdt->category_id);
              $rt[$categoryname]=array();$proarry=array();
                $cartprod = DB::table("cart")->where("customer_id",$userid)->where("category_id",$crtdt->category_id)->get();
                foreach($cartprod as $prod){ 
                    $cnt++;
                    $catary["cartid"]=$prod->id;
                    $pnme = Product::where("id",$prod->product_id)->first();
                    if (!$pnme) {
                        DB::table("cart")->where("id", $prod->id)->delete();
                        DB::table("cartattribute")->where("cart_id", $prod->id)->delete();
                        continue;
                    }
                    $catary["productid"]=$pnme->id;
                    $catary["productname"]=$pnme->name;
                    $catary["productimage"]=$pnme->image;//echo '</br>'.$prod->id;
                    // $cartattribut = DB::table("cartattribute")->where("cart_id",$crtdt->id)->get();
                    $cartattribut = DB::table("cartattribute")->where("cart_id",$prod->id)->get();
                    $catary["attributedata"]=[];
                    foreach($cartattribut as $crtatrbt){
                        $t=$amountwithoutcoupn=0;$totalqty=1;$cpamount=0;
                        $totalqty =  $crtatrbt->qty * $crtatrbt->boxpcs;
                        $paid = $crtatrbt->product_attributes_id;
                        $attributedetail = ProductAttributes::where("id",$paid)->first();
                        $fndpcs = $attributedetail ? BoxPacking::where("id",$attributedetail->quantity)->first() : null;
                        $attr["boxpacking"] = $fndpcs ? $fndpcs->name : ($attributedetail->quantity ?? '1 Unit');
                        $fndclr = $attributedetail ? ShadeCard::where("id",$attributedetail->color)->first() : null;
                        $attr["color"] = $fndclr ? $fndclr->name : ($attributedetail->color ?? 'Standard');
                        $attr["totalprice"] = round(floatval($crtatrbt->totalprice), 2);
                         $attr["qty"] = intval($crtatrbt->qty);
                         $attr["attributeid"] = intval($crtatrbt->id);
                         $attr["prprice"] = round(floatval($crtatrbt->prprice), 2);
                         $attr["boxpcs"] = intval($crtatrbt->boxpcs);
                         $attr["unitprice"] = round(floatval($crtatrbt->unitprice), 2);
                         $attr["productattributeid"] = intval($paid);
                         $attr["couponamount"] = round(floatval($crtatrbt->coupon ?? 0) * $totalqty, 2);
                          $granttotal += $crtatrbt->totalprice;
                        array_push($catary["attributedata"],$attr);
                        //   print_r($attr);
                        //////////////calculate tax on ProductAttributes
                        $t = ($crtatrbt->totalprice*$pnme->tax)/100;
                        $tax += $t;
                        //////////////calculate total couponamount on ProductAttributes
                        $cpamount = $crtatrbt->coupon * $totalqty;
                        $cpnamt += $cpamount;
                     ///////////////calculate net amount(without coupon apply) to show in apply
                     $amountwithoutcoupn = $totalqty * $crtatrbt->prprice ;
                     $netamount = $netamount+$amountwithoutcoupn;
                    }

                    // Query other available pack sizes/attributes for this product not in cart
                    $inCartAttrIds = $cartattribut->pluck('product_attributes_id')->toArray();
                    $otherAttrs = [];
                    $otherRows = DB::table('product_attributes')
                        ->leftJoin('box_packings', function($join) {
                            $join->on('box_packings.id', '=', DB::raw('CAST(product_attributes.quantity AS UNSIGNED)'));
                        })
                        ->select(
                            'product_attributes.id',
                            'product_attributes.product_id',
                            'product_attributes.color',
                            'box_packings.name as pack_size',
                            'product_attributes.price'
                        )
                        ->where('product_attributes.product_id', $pnme->id)
                        ->whereNotIn('product_attributes.id', $inCartAttrIds)
                        ->where(function($q) {
                            $q->whereNull('product_attributes.status')
                              ->orWhereIn('product_attributes.status', ['active', 'Active', '1']);
                        })
                        ->whereRaw('CAST(product_attributes.price AS DECIMAL(12,2)) > 0')
                        ->orderBy('product_attributes.id', 'asc')
                        ->get();

                    foreach ($otherRows as $orow) {
                        $fndclr = ShadeCard::where("id", $orow->color)->first();
                        $otherAttrs[] = [
                            'id' => (int)$orow->id,
                            'product_id' => (int)$orow->product_id,
                            'pack_size' => (string)($orow->pack_size ?: '1 Unit'),
                            'price' => round((float)$orow->price, 2),
                            'color' => (string)($fndclr ? $fndclr->name : ($orow->color ?: '')),
                        ];
                    }
                    $catary["other_attributes"] = $otherAttrs;

                    array_push($proarry,$catary);
                }
                array_push($rt[$categoryname],$proarry);
                 
          /////////////admin coupon ka amount grant total me se deduct hoga
           $cartforcpnck = DB::table("cart")->where("customer_id",$userid)->first();
          if(!empty($cartforcpnck->couponbyadmin)){
               $admincoupon = json_decode($cartforcpnck->couponbyadmin,true);
                $granttotal = $admincoupon['finalamount'];
                $couponbyadmin =  $admincoupon['amount'];
          }else{
                $couponbyadmin =  0;
          }
          $combinecoupon = $cpnamt.'+'.$couponbyadmin;
                        ////////agr cart me addressid h to cgst sgst igst calculate honge ni to cgst r sgst jayenge
                           $cgst = $tax/2;
                            $sgst = $tax-$cgst;
                            $igst = 0;
                            $taxamount = ($granttotal*($cgst+$sgst))/100;
                        if($cartforcpnck->addressid != 0){
                             $addre = CustomerAddress::where("id",$cartforcpnck->addressid)->first();
                             if(!empty($addre)){
                             $customerpincode = $addre->pincode;
                             $cmpnypin = Company::where("id",$cartforcpnck->company_id)->first();
                             $cmppin = $cmpnypin->pincode;
                              /////////////tx calculation
                         if($cmppin==$customerpincode){
                                        $gsttype='csgst'; 
                                        $cgst = $tax/2; $sgst = $tax-$cgst;$igst = 0;
                                        $taxamount = ($granttotal*($cgst+$sgst))/100;
                         }else{
                                        $tax1 = 18; $taxamount = ($granttotal*$tax1)/100;
                                        $igst = $taxamount;
                                        $cgst =  $sgst = 0;
                        }
                        }
                        } 
             }
          }
        //   $tax = 5;
          if($granttotal==0.0){$tax=0.0;}
          $granttotal = $granttotal + $tax;   
        //  $queries = DB::getQueryLog(); dd($queries);
          
          $groupedCart = app(\App\Services\BuyerCartValidationService::class)->getGroupedCart($userid);
          $firstSellerGroup = !empty($groupedCart['seller_groups']) ? $groupedCart['seller_groups'][0] : null;
          $activeCompany = ($firstSellerGroup && !empty($firstSellerGroup['company_id']))
              ? Company::where('id', (int)$firstSellerGroup['company_id'])->first(['id', 'name', 'photo', 'city', 'state'])
              : null;

          return response()->json([
              "status"                   => true,
              "code"                     => 100,
              "msg"                      => "Successfully Show",
              "grandtotal"               => round(floatval($granttotal), 2),
              "netamount"                => round(floatval($netamount), 2),
              "counter"                  => $cnt,
              "cgst"                     => round(floatval($cgst), 2),
              "sgst"                     => round(floatval($sgst), 2),
              "igst"                     => round(floatval($igst), 2),
              "couponbyadmin"            => round(floatval($couponbyadmin), 2),
              "combinecoupon"            => $combinecoupon,
              "company_id"               => $activeCompany ? (int)$activeCompany->id : ($firstSellerGroup ? (int)($firstSellerGroup['company_id'] ?? 0) : 0),
              "company_name"             => $activeCompany ? (string)$activeCompany->name : ($firstSellerGroup ? (string)($firstSellerGroup['company_name'] ?? '') : ''),
              "company_photo"            => $activeCompany ? (string)($activeCompany->photo ?? '') : '',
              "company_city"             => $activeCompany ? (string)($activeCompany->city ?? '') : '',
              "seller_groups"            => $groupedCart['seller_groups'] ?? [],
              "all_sellers_can_checkout" => $groupedCart['all_sellers_can_checkout'] ?? true,
              "data"                     => $rt,
          ]);
     }
    public function deletecart(Request $request){ 
        $cartid = $request->get('cartid'); $granttotal=0;$cnt=0;
         DB::table("cart")->where("id",$cartid)->delete($cartid);
         DB::table("cartattribute")->where("cart_id",$cartid)->delete();
         return response()->json(["status"=>true,"code"=>100,"msg"=>"Deleted Successfully"]);
     }
    public function emptycart(Request $request){ 
        $cartid = $request->get('customer_id'); $granttotal=0;$cnt=0;
         DB::table("cart")->where("customer_id",$cartid)->delete();
         DB::table("cartattribute")->where("customer_id",$cartid)->delete();
         return response()->json(["status"=>true,"code"=>100,"msg"=>"Deleted Successfully"]);
     }
    public function deletecartattribute(Request $request){ 
        $cartid = $request->get('cartattributeid');
        $getcartid = DB::table("cartattribute")->where("id",$cartid)->first();
        $caid = $getcartid->cart_id;
        $countid = DB::table("cartattribute")->where("cart_id",$caid)->count();
        if($countid==1){
         DB::table("cartattribute")->where("id",$cartid)->delete();
         DB::table("cart")->where("id",$caid)->delete();
        }else{
         DB::table("cartattribute")->where("id",$cartid)->delete();
        }
         return response()->json(["status"=>true,"code"=>100,"msg"=>"Deleted Successfully"]);
     }
     
     
     //////////////////////////////wishlist/////////////////////
     
    public function addtowishlist(Request $request){ 
         $rt=array();$granttotal=0;$cnt=0;
         $productid = $request->get('productid');
         $userid = $request->get('userid');
         $check = DB::table("wishlist")->where("userid",$userid)->where("productid",$productid)->first();
         if(empty($check)){
             $prod = Product::where("id",$productid)->first();
        $save = DB::table("wishlist")->insert(
            array(
                    "productid"=>$productid,
                    "userid"=>$userid,
                    "productimage"=>$prod->image,
                    "productname"=>$prod->name
                )
            );
            $wishlistdetail = DB::table("wishlist")->where("userid",$userid)->get();
            $cnt = DB::table("wishlist")->where("userid",$userid)->count('id');
         return response()->json(["status"=>true,"code"=>100,"msg"=>"Added to wishlist","counter"=>$cnt,"data"=>$wishlistdetail]);
         }else{
         return response()->json(["status"=>true,"code"=>500,"msg"=>"Already In wishlist","grandtotal"=>0,"counter"=>0,"data"=>[]]);
         }
     }
    public function userwishlist(Request $request){
        $userid = $request->get('userid');
        $cnt = 0;
        $wishlist = [];
        $wishlistdetail = DB::table("wishlist")->where("userid", $userid)->get();
        $boxPackMap = BoxPacking::pluck('name', 'id')->toArray();
        $shadeMap = ShadeCard::pluck('name', 'id')->toArray();

        foreach ($wishlistdetail as $crtdt) {
            $prod = Product::where("id", $crtdt->productid)->first();
            if (!$prod) {
                continue;
            }
            $proarrti = ProductAttributes::where("product_id", $prod->id)->orderBy('id', 'asc')->get()->map(function ($attr) use ($boxPackMap, $shadeMap) {
                $arr = $attr->toArray();
                $qtyId = (string)($attr->quantity ?? '');
                $clrId = (string)($attr->color ?? '');
                $arr['pack_size'] = $boxPackMap[$qtyId] ?? ($qtyId !== '' && !is_numeric($qtyId) ? $qtyId : '');
                $arr['color_name'] = $shadeMap[$clrId] ?? ($clrId !== '' && !is_numeric($clrId) ? $clrId : '');
                return $arr;
            })->values();

            $dt = [
                "id"        => $crtdt->id,
                "name"      => $crtdt->productname ?: $prod->name,
                "image"     => $crtdt->productimage ?: $prod->image,
                "productid" => $prod->id,
                "brandid"   => $prod->brand_id,
                "category"  => Helper::getcatname($prod->category_id),
                "company"   => Helper::getcompanynamebybrandid($prod->brand_id),
                "brand"     => Helper::getbrandname($prod->brand_id),
                "attribute" => $proarrti,
            ];
            $wishlist[] = $dt;
            $cnt++;
        }

        return response()->json(["status" => true, "code" => 100, "msg" => "Successfully Show", "counter" => $cnt, "data" => $wishlist]);
    }
    public function deletewishlist(Request $request){ 
        $userid = $request->get('userid');
        $wishlistid = $request->get('wishlistid'); $granttotal=0;$cnt=0;
         DB::table("wishlist")->where("id",$wishlistid)->delete($wishlistid);
          $wishlistdetail = DB::table("wishlist")->where("userid",$userid)->get();
             foreach($wishlistdetail as $crtdt){
                 $cnt++;
             }
         return response()->json(["status"=>true,"code"=>100,"msg"=>"Wishlist Deleted Successfully","counter"=>$cnt,"data"=>$wishlistdetail]);
     }
}
