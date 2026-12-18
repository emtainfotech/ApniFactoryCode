<?php

namespace App\Helper;

use Illuminate\Support\Facades\DB;
use App\Models\Category;
use App\Models\MainCategory;
use App\Models\Brand;
use App\Models\BoxPacking;
use App\Models\ShadeCard;
use App\Models\Company;
use App\Models\Product;
use App\Models\Customer;
use Auth;
use Illuminate\Http\Request;

class Helper {
     private static $catCache = [];
     private static $mainCatCache = [];
     private static $shadeCardCache = [];
     private static $boxPackingCache = [];
     private static $brandCache = [];
     private static $companyCache = [];
     private static $productCache = [];
     private static $customerCache = [];
     private static $orderStatusCache = [];

     public static function getmidcidbybid(){
          $bid = $_REQUEST['bid'] ?? null;
          if (empty($bid)) return '';
          $list=Brand::where("id",$bid)->first();
          if(empty($list)){return '';}
          $data["mid"]=$list->mid;
          $data["cid"]=$list->category_id;
          $data["mid_name"] = Helper::getmaincatname($list->mid);
          $data["cid_name"] = Helper::getcatname($list->category_id);
          $data["listdata"] = Helper::getshadecardlistbycatforajax($list->category_id);
          $ids = [$list->mid, 0];
          $data["shades"] = ShadeCard::whereIn("status",["1", "Active", 1])->where("category_id",$list->category_id)->get(['id', 'name', 'hexcode']);
          $data["packings"] = BoxPacking::whereIn("status",["1", "Active", 1])
              ->whereIN("maincategory_id",$ids)
              ->orderby("maincategory_id", "desc")
              ->get(['id', 'name', 'pcs'])
              ->map(function ($p) {
                  return [
                      'id'    => $p->id,
                      'name'  => $p->name,
                      'pcs'   => (int) ($p->pcs ?? 0),
                      'label' => self::formatBoxPackingWithPcs($p->name, $p->pcs),
                  ];
              });
          return $data;
     }
 public static function getmaincat(){
     $list=MainCategory::whereIn("status",["1", "Active", 1])->get();
     return $list;
 }
 public static function getsubcatfordropdown(){
     $mid = $_POST['mid'];
     $list=Category::where("maincategory_id",$mid)->whereIn("status",["1", "Active", 1])->get();
     $listop = '<option value="">Select Category</option>';;
     foreach($list as $lt){ $listop .= '<option value="'.$lt->id.'">'.$lt->name.'</option>';}
     return json_encode($listop);
 }
 public static function getcatbymid($mid){
     if (empty($mid)) return [];
     return \App\Models\Category::where("maincategory_id", $mid)->whereIn("status", ["1", "Active", 1])->get();
 }
 public static function getmaincatname($mid){
     if(empty($mid)) return '';
     if (!array_key_exists($mid, self::$mainCatCache)) {
         $list = MainCategory::where("id", $mid)->first();
         self::$mainCatCache[$mid] = $list ? $list->name : '';
     }
     return self::$mainCatCache[$mid];
 }
 public static function getcatname($cid){
     if(empty($cid)) return '';
     if (!array_key_exists($cid, self::$catCache)) {
         $list = Category::where("id", $cid)->first();
         self::$catCache[$cid] = $list ? $list->name : '';
     }
     return self::$catCache[$cid];
 }
  public static function getbrand(){
     $list=Brand::where("user_id",Auth::user()->id)->whereIn("status",["1", "Active", 1])->get();
     return $list;
 } 
 public static function getshadecardlistbycatforajax($catid){ 
    // $catid = $_REQUEST['catid'];
     $midd = Category::select("maincategory_id")->where("id",$catid)->first();
     $mid = $midd ? $midd->maincategory_id : 0;
     $ids = [$mid, 0];
     $list=ShadeCard::whereIn("status",["1", "Active", 1])->where("category_id",$catid)->get();
      $listop = '';
       $listop .= '<table id="" class="table table-striped table-bordered" style="width:100%">
                                        <tbody>
                                        <tr  class="table-sticky">
                                            <th></th>';
                                            foreach(BoxPacking::whereIn("status",["1", "Active", 1])->whereIN("maincategory_id",$ids)->orderby("maincategory_id", "desc")->get() as $bxp){
                                            $listop .= '<th> <input class="form-check-input checkAll'.$bxp->id.'" onClick="checkallitsrow('.$bxp->id.')" type="checkbox" id="checkAll" name="attribu">  '.self::formatBoxPackingWithPcs($bxp->name, $bxp->pcs).' </th>';
                                            }
                                $listop .= '</tr>';
      foreach($list as $gcr){
                              $listop .= '<tr  class="table-col-sticky">
                                            <th><span class="dot" style="background-color:'.$gcr->hexcode.'"></span>'.$gcr->name.'</th>';
                                            foreach(BoxPacking::whereIn("status",["1", "Active", 1])->whereIN("maincategory_id",$ids)->orderby("maincategory_id", "desc")->get() as $bxpg)
                                            {
                             $listop .= '<td>
                                                <div class="form-check">
                                                    <input class="form-check-input checkofrow'.$bxpg->id.'" type="checkbox" value="'.$bxpg->id.'-&-'.$gcr->id.'" id="flexCheckDefault'.$bxpg->id.'" name="attributes[]">
                                                    <label class="form-check-label" for="flexCheckDefault"></label>
                                                </div>
                                            </td>';
                                             }
                            $listop .= '</tr>';
                            }
                            $listop .= '</tbody>
                                        </table>';
     return $listop;
 }
 public static function getcolors(){
     $list = ShadeCard::whereIn("status",["1", "Active", 1])->get();
     return $list;
 }
 public static function getboxpacking(){
     $list=BoxPacking::whereIn("status",["1", "Active", 1])->get();
     return $list;
 }
 public static function getcolorsnamebyid($id){
     if(empty($id)) return '';
     if (!array_key_exists($id, self::$shadeCardCache)) {
         self::$shadeCardCache[$id] = ShadeCard::where("id", $id)->first();
     }
     return self::$shadeCardCache[$id] ? self::$shadeCardCache[$id]->name : '';
 }
 public static function getcolorshexcodebyid($id){
     if(empty($id)) return '';
     if (!array_key_exists($id, self::$shadeCardCache)) {
         self::$shadeCardCache[$id] = ShadeCard::where("id", $id)->first();
     }
     return self::$shadeCardCache[$id] ? self::$shadeCardCache[$id]->hexcode : '';
 }
 public static function formatBoxPackingWithPcs(?string $name, $pcs = null): string
 {
     $cleanName = trim((string) $name);
     $pcsInt = is_numeric($pcs) ? (int) $pcs : 0;
     if ($cleanName === '') {
         return $pcsInt > 0 ? ($pcsInt . ' ' . ($pcsInt === 1 ? 'pc' : 'pcs') . '/ box') : '';
     }
     if ($pcsInt <= 0) {
         return $cleanName;
     }
     if (preg_match('/\b' . $pcsInt . '\s*(?:pc|pcs)\b/i', $cleanName)) {
         return $cleanName;
     }
     $unit = $pcsInt === 1 ? 'pc' : 'pcs';
     return "{$cleanName} ({$pcsInt} {$unit}/ box)";
 }
 public static function getboxpackingnamebyid($id){
     if(empty($id)) return '';
     if (!array_key_exists($id, self::$boxPackingCache)) {
         self::$boxPackingCache[$id] = BoxPacking::where("id", $id)->first();
     }
     return self::$boxPackingCache[$id] ? self::$boxPackingCache[$id]->name : '';
 }
 public static function getboxpackingpcsbyid($id): ?int
 {
     if (empty($id)) return null;
     if (!array_key_exists($id, self::$boxPackingCache)) {
         self::$boxPackingCache[$id] = BoxPacking::where("id", $id)->first();
     }
     $pcs = self::$boxPackingCache[$id] ? self::$boxPackingCache[$id]->pcs : null;
     return is_numeric($pcs) && (int) $pcs > 0 ? (int) $pcs : null;
 }
 public static function getboxpackinglabelbyid($id): string
 {
     if (empty($id)) return '';
     if (!array_key_exists($id, self::$boxPackingCache)) {
         self::$boxPackingCache[$id] = BoxPacking::where("id", $id)->first();
     }
     $bp = self::$boxPackingCache[$id];
     return $bp ? self::formatBoxPackingWithPcs($bp->name, $bp->pcs) : '';
 }
 public static function getbrandname($bid){
     if(empty($bid)) return '';
     if (!array_key_exists($bid, self::$brandCache)) {
         $list = Brand::where("id", $bid)->first();
         self::$brandCache[$bid] = $list ? $list->name : '';
     }
     return self::$brandCache[$bid];
 }
 public static function getbrandforajax(){
     $list=Brand::where("user_id",Auth::user()->id)->whereIn("status",["1", "Active", 1])->get();
     $listop = '';
     foreach($list as $lt){ 
         $catname = Helper::getcatname($lt->category_id);
         $listop .= '<option value="'.$lt->id.'">'.$lt->name.'('.$catname.')</option>';}
     return json_encode($listop);
 }
 public static function getcompanyname($bid){
     if(empty($bid)) return '';
     if (!array_key_exists($bid, self::$companyCache)) {
         $list = Company::where("id", $bid)->first();
         self::$companyCache[$bid] = $list ? $list->name : '';
     }
     return self::$companyCache[$bid];
 }
 public static function getproductlistforajax(){
     $list=Product::where("user_id",Auth::user()->id)->whereIn("status",["1", "Active", 1])->get();
     $listop = '';
     foreach($list as $lt){ 
         $catname = Helper::getcatname($lt->category_id);
         $listop .= '<option value="'.$lt->id.'">'.$lt->name.'('.$catname.')</option>';}
     return json_encode($listop);
 }
 public static function getproductname($pid){
     if(empty($pid)) return '';
     if (!array_key_exists($pid, self::$productCache)) {
         $list = Product::where("id", $pid)->first();
         self::$productCache[$pid] = $list ? $list->name : '';
     }
     return self::$productCache[$pid];
 }
 public static function getcompanynamebybrandid($bid){
     if(empty($bid)) return '';
     $b = Brand::where("id", $bid)->first();
     if(empty($b)) return '';
     return Helper::getcompanyname($b->company_id);
 }
 public static function getcustomerdetail($id){
     if(empty($id)) return null;
     if (!array_key_exists($id, self::$customerCache)) {
         self::$customerCache[$id] = Customer::where("id", $id)->first();
     }
     return self::$customerCache[$id];
 }
 
 public static function getmaincatandcatbybrand(Request $request){ 
     $cid=$request->get('cid');$mid=$request->get('mid');
    //  $list=Brand::where("id",$bid)->first();
     //$mid = $list->mid;
     //$cid = $list->category_id;
     $mname = Helper::getmaincatname($mid);
     $cname = Helper::getcatname($cid);
     $md = '<option value="'.$mid.'">'.$mname.'</option>';
     $cd = '<option value="'.$cid.'">'.$cname.'</option>';
      $list=ShadeCard::where("status","1")->where("category_id",$cid)->get();
      $listop = '';
       $listop .= '<table id="" class="table table-striped table-bordered" style="width:100%">
                                        <tbody>
                                        <tr>
                                            <th></th>';
                                            foreach(BoxPacking::where("status","1")->whereIN("maincategory_id","($mid,0)")->orderby("maincategory_id")->get() as $bxp){
                                            $listop .= '<th> <input class="form-check-input checkAll'.$bxp->id.'" onClick="checkallitsrow('.$bxp->id.')" type="checkbox" id="checkAll" name="attribu">  '.$bxp->name.' </th>';
                                            }
                                $listop .= '</tr>';
      foreach($list as $gcr){
                              $listop .= '<tr>
                                            <th><span class="dot" style="background-color:'.$gcr->hexcode.'"></span>'.$gcr->name.'</th>';
                                            foreach(BoxPacking::where("status","1")->get() as $bxpg)
                                            {
                             $listop .= '<td>
                                                <div class="form-check">
                                                    <input class="form-check-input checkofrow'.$bxpg->id.'" type="checkbox" value="'.$bxpg->id.'-&-'.$gcr->id.'" id="flexCheckDefault'.$bxpg->id.'" name="attributes[]">
                                                    <label class="form-check-label" for="flexCheckDefault"></label>
                                                </div>
                                            </td>';
                                             }
                            $listop .= '</tr>';
                            }
                            $listop .= '</tbody>
                                        </table>';
     $listopp = json_encode($listop);
     $listoper = array("mid"=>$md,"cid"=>$cd,"shadecard"=>$listop);
     return json_encode($listoper);
 }
   public static function getstatusoforder($id){
     if(empty($id)) return false;
     if (!array_key_exists($id, self::$orderStatusCache)) {
         $list = DB::table("order_status")->where("order_no", $id)->orderby("id", "desc")->first('status');
         self::$orderStatusCache[$id] = $list ? $list->status : false;
     }
     return self::$orderStatusCache[$id];
 }
 
 public static function addnotificationindb($userid,$usertype,$title,$msg, array $extraData = []){
     try {
         $arymsg = array(
             "customer_id" => ($usertype === 'customer' ? $userid : null),
             "user_id"     => ($usertype !== 'customer' ? $userid : null),
             "title"       => $title,
             "msg"         => $msg,
             "type"        => $usertype,
             "image"       => $extraData['image'] ?? null,
             "deep_link"   => $extraData['deep_link'] ?? ($extraData['target_url'] ?? null),
             "screen"      => $extraData['screen'] ?? null,
             "screenid"    => isset($extraData['screenid']) ? (string)$extraData['screenid'] : null,
             "msgread"     => 0,
             "created_at"  => now(),
             "updated_at"  => now()
         );
         if (\Illuminate\Support\Facades\Schema::hasColumn('notifications', 'body')) {
             $arymsg['body'] = $msg;
         }
         $inserted = DB::table("notifications")->insert($arymsg);

         if ($usertype === 'customer' && (int)$userid > 0) {
             try {
                 $customer = \App\Models\Customer::find((int)$userid);
                 $notifService = app(\App\Services\NotificationService::class);
                 $fcmToken = $notifService->resolveCustomerToken($customer);
                 if ($fcmToken !== null) {
                     $pushData = array_merge([
                         'screen' => (str_contains(strtolower($title), 'return') || str_contains(strtolower($title), 'order'))
                             ? 'orders'
                             : 'none',
                     ], $extraData);
                     $notifService->sendFcmPush($fcmToken, (string)$title, (string)$msg, $pushData);
                 }
             } catch (\Throwable $pushEx) {
                 // Non-blocking push dispatch
             }
         }

         return $inserted;
     } catch (\Throwable $e) {
         return false;
     }
 }

 /**
  * Resolves any image path or filename to a clean, universally accessible web URL.
  * Strips duplicate storage/app/public prefixes, properly encodes spaces, and handles fallback gracefully.
  */
 public static function imageUrl($path = null) {
     if (empty($path)) {
         return asset('img/Apni-Factory-3.png');
     }

     $trimmed = trim((string)$path);
     if (empty($trimmed) || $trimmed === 'default.png' || $trimmed === 'null') {
         return asset('img/Apni-Factory-3.png');
     }

     if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
         return str_replace(' ', '%20', $trimmed);
     }

     $clean = ltrim($trimmed, '/');
     $clean = preg_replace('#^(storage/|app/public/)+#', '', $clean);

     if (file_exists(public_path('upload/' . $clean))) {
         return str_replace(' ', '%20', asset('upload/' . $clean));
     }

     $parts = explode('/', $clean);
     $encodedParts = array_map('rawurlencode', $parts);
     $encodedClean = implode('/', $encodedParts);

     return url('/storage/' . $encodedClean);
 }

 /**
  * Returns a clean array of image filenames for a given product model.
  */
 public static function productGallery($product) {
     $gallery = [];
     if (!empty($product->multipleimages)) {
         $decoded = is_string($product->multipleimages) ? json_decode($product->multipleimages, true) : $product->multipleimages;
         if (is_array($decoded)) {
             foreach ($decoded as $item) {
                 if (!empty($item)) {
                     $gallery[] = (string)$item;
                 }
             }
         }
     }

     if (empty($gallery) && !empty($product->image)) {
         $gallery[] = (string)$product->image;
     }

     return $gallery;
 }

 /**
  * Returns a clean array of absolute, ready-to-render image URLs for a given product model.
  */
 public static function productGalleryUrls($product) {
     $items = self::productGallery($product);
     $urls = [];
     foreach ($items as $item) {
         if (!empty($item)) {
             $urls[] = self::imageUrl($item);
         }
     }
     if (empty($urls)) {
         $urls[] = asset('img/Apni-Factory-3.png');
     }
     return $urls;
 }

 /**
  * Convert an unexpected exception into a user-safe message without leaking SQL or internal stack traces.
  */
 public static function friendlyError(\Throwable $e, string $fallback = 'Something went wrong. Please try again.'): string
 {
     if ($e instanceof \Illuminate\Validation\ValidationException) {
         $first = collect($e->errors())->flatten()->first();
         return $first ?: $fallback;
     }

     $raw = trim((string)$e->getMessage());
     \Illuminate\Support\Facades\Log::error($fallback . ' — ' . $raw, ['exception' => get_class($e)]);

     if ($raw === '' || strlen($raw) > 180) {
         return $fallback;
     }

     if (preg_match('/SQLSTATE|QueryException|PDOException|Unknown column|Call to |Undefined |Syntax error|Stack trace|\.php|vendor\\\\/i', $raw)) {
         return $fallback;
     }

     return $raw;
 }
}
