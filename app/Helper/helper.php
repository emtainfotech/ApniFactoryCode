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
     private static $productAttrShadeCache = [];
     private static $shadeByNameCache = [];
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
          $templateConfig = \App\Services\CategoryTemplateService::resolveConfigForCategory(
              (int) $list->mid,
              (int) $list->category_id,
              (string) $data["mid_name"],
              (string) $data["cid_name"]
          );
          $data["catalogue_type"] = $templateConfig['catalogue_type'];
          $data["template_config"] = $templateConfig;
          $data["listdata"] = Helper::getshadecardlistbycatforajax($list->category_id);
          $ids = [$list->mid, 0];
          $data["shades"] = ShadeCard::whereIn("status",["1", "Active", 1])
              ->where("category_id",$list->category_id)
              ->orderBy("name", "asc")
              ->get(['id', 'name', 'hexcode']);
          $data["packings"] = self::sortBoxPackings(
              BoxPacking::whereIn("status",["1", "Active", 1])
                  ->whereIN("maincategory_id",$ids)
                  ->get(['id', 'name', 'pcs'])
          )->map(function ($p) {
                  return [
                      'id'    => $p->id,
                      'name'  => self::formatSizeInchMm($p->name),
                      'pcs'   => (int) ($p->pcs ?? 0),
                      'label' => self::formatBoxPackingWithPcs($p->name, $p->pcs),
                  ];
              })->values();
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
     $list=ShadeCard::whereIn("status",["1", "Active", 1])->where("category_id",$catid)->orderBy("name", "asc")->get();
     $sortedPackings = self::sortBoxPackings(
         BoxPacking::whereIn("status",["1", "Active", 1])->whereIN("maincategory_id",$ids)->get()
     );
      $listop = '';
       $listop .= '<table id="" class="table table-striped table-bordered" style="width:100%">
                                        <tbody>
                                        <tr  class="table-sticky">
                                            <th></th>';
                                            foreach($sortedPackings as $bxp){
                                            $listop .= '<th> <input class="form-check-input checkAll'.$bxp->id.'" onClick="checkallitsrow('.$bxp->id.')" type="checkbox" id="checkAll" name="attribu">  '.self::formatBoxPackingWithPcs($bxp->name, $bxp->pcs).' </th>';
                                            }
                                $listop .= '</tr>';
      foreach($list as $gcr){
                              $listop .= '<tr  class="table-col-sticky">
                                            <th><span class="dot" style="background-color:'.$gcr->hexcode.'"></span>'.$gcr->name.'</th>';
                                            foreach($sortedPackings as $bxpg)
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
     $list = ShadeCard::whereIn("status",["1", "Active", 1])->orderBy("name", "asc")->get();
     return $list;
 }
 public static function getboxpacking(){
     $list = BoxPacking::whereIn("status",["1", "Active", 1])->get();
     return self::sortBoxPackings($list);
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

 public static function normalizeHexColor(?string $raw): ?string
 {
     $val = trim((string) $raw);
     if ($val === '' || in_array(strtolower($val), ['null', 'na', 'n/a', 'none'], true)) {
         return null;
     }

     if (preg_match('/^#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $val, $matches)) {
         return '#' . strtoupper($matches[1]);
     }

     if (preg_match('/^(?:rgb|rgba|hsl|hsla)\([^)]+\)$/i', $val)) {
         return $val;
     }

     return null;
 }

 public static function resolveOrderShadeVisual($attrRow, ?int $productId = null): array
 {
     $a = is_array($attrRow) ? $attrRow : (is_object($attrRow) ? (array) $attrRow : []);

     $rawName = trim((string) ($a['color'] ?? ($a['shade_no'] ?? ($a['shade_name'] ?? ($a['finish'] ?? '')))));
     $colorName = ($rawName === '' || in_array(strtolower($rawName), ['null'], true)) ? 'N/A' : $rawName;

     $hex = self::normalizeHexColor($a['hexcode'] ?? ($a['hex'] ?? ($a['color_code'] ?? ($a['shade_hex'] ?? null))));
     $image = trim((string) ($a['shade_image'] ?? ($a['color_image'] ?? '')));

     if ($hex === null && $colorName !== 'N/A') {
         $hex = self::normalizeHexColor($colorName);
     }

     $shadeFromAttr = null;

     if ($hex === null && $image === '') {
         $attrId = isset($a['product_attributes_id']) && is_numeric($a['product_attributes_id'])
             ? (int) $a['product_attributes_id']
             : 0;

         if ($attrId > 0) {
             try {
                 if (!array_key_exists($attrId, self::$productAttrShadeCache)) {
                     self::$productAttrShadeCache[$attrId] = \App\Models\ProductAttributes::select('id', 'product_id', 'color', 'quantity')
                         ->where('id', $attrId)
                         ->first();
                 }
                 $pa = self::$productAttrShadeCache[$attrId];
                 if ($pa && !empty($pa->color)) {
                     if (is_numeric($pa->color)) {
                         $shadeId = (int) $pa->color;
                         if (!array_key_exists($shadeId, self::$shadeCardCache)) {
                             self::$shadeCardCache[$shadeId] = ShadeCard::where('id', $shadeId)->first();
                         }
                         $shadeFromAttr = self::$shadeCardCache[$shadeId];
                         if ($shadeFromAttr && ($colorName === 'N/A' || strcasecmp(trim((string) $shadeFromAttr->name), $colorName) === 0)) {
                             $hex = self::normalizeHexColor($shadeFromAttr->hexcode);
                             $image = trim((string) ($shadeFromAttr->image ?? ''));
                         }
                     } elseif ($colorName === 'N/A') {
                         $colorName = trim((string) $pa->color);
                     }
                 }
             } catch (\Throwable $e) {
                 // Keep fallback resolution resilient if DB lookup fails
             }
         }
     }

     if ($hex === null && $image === '' && $colorName !== 'N/A' && !in_array(strtolower($colorName), ['na', 'n/a', 'standard', 'none'], true)) {
         try {
             $productCatId = null;
             $productMainCatId = null;
             if ($productId !== null && $productId > 0) {
                 if (!array_key_exists($productId, self::$productCache)) {
                     self::$productCache[$productId] = Product::select('id', 'category_id', 'maincategory_id')
                         ->where('id', $productId)
                         ->first();
                 }
                 $prod = self::$productCache[$productId];
                 $productCatId = $prod ? (int) ($prod->category_id ?? 0) : null;
                 $productMainCatId = $prod ? (int) ($prod->maincategory_id ?? 0) : null;
             }

             $nameKey = strtolower($colorName);
             if (!array_key_exists($nameKey, self::$shadeByNameCache)) {
                 self::$shadeByNameCache[$nameKey] = ShadeCard::whereRaw('LOWER(TRIM(name)) = ?', [$nameKey])
                     ->get(['id', 'name', 'hexcode', 'image', 'category_id', 'maincategory_id', 'status']);
             }

             $candidates = self::$shadeByNameCache[$nameKey];
             if ($candidates && $candidates->isNotEmpty()) {
                 $best = $candidates->sortByDesc(function ($cand) use ($productCatId, $productMainCatId) {
                     $score = 0;
                     if ($productCatId && (int) ($cand->category_id ?? 0) === $productCatId) {
                         $score += 100;
                     }
                     if ($productMainCatId && (int) ($cand->maincategory_id ?? 0) === $productMainCatId) {
                         $score += 30;
                     }
                     if (self::normalizeHexColor($cand->hexcode) !== null) {
                         $score += 20;
                     }
                     if (!empty($cand->image)) {
                         $score += 10;
                     }
                     if (in_array((string) ($cand->status ?? ''), ['1', 'Active'], true)) {
                         $score += 5;
                     }
                     return $score;
                 })->first();

                 if ($best) {
                     $hex = self::normalizeHexColor($best->hexcode);
                     $image = trim((string) ($best->image ?? ''));
                 }
             }
         } catch (\Throwable $e) {
             // Keep rendering safe
         }
     }

     if ($hex === null && $image === '' && $shadeFromAttr) {
         $hex = self::normalizeHexColor($shadeFromAttr->hexcode);
         $image = trim((string) ($shadeFromAttr->image ?? ''));
     }

     if ($hex === null && $image === '' && $colorName !== 'N/A') {
         $namedCssColors = [
             'red', 'blue', 'green', 'yellow', 'white', 'black', 'orange', 'purple',
             'pink', 'brown', 'grey', 'gray', 'cyan', 'magenta', 'silver', 'gold',
             'navy', 'teal', 'maroon', 'olive', 'lime', 'aqua', 'indigo', 'violet',
         ];
         $lowerName = strtolower($colorName);
         if (in_array($lowerName, $namedCssColors, true)) {
             $hex = $lowerName;
         }
     }

     $imageUrl = $image !== '' ? self::imageUrl($image) : null;

     return [
         'name'      => $colorName,
         'hex'       => $hex,
         'image'     => $image !== '' ? $image : null,
         'image_url' => $imageUrl,
     ];
 }

 public static function formatIndianDateTime($value, string $format = 'd M Y, h:i A', string $fallback = '—', bool $withIstSuffix = true): string
 {
     if ($value === null || $value === '') {
         return $fallback;
     }

     try {
         if ($value instanceof \DateTimeInterface) {
             $dt = \Carbon\Carbon::instance($value)->copy();
         } else {
             $raw = trim((string) $value);
             if ($raw === '' || in_array(strtolower($raw), ['null', 'na', 'n/a', '0000-00-00', '0000-00-00 00:00:00'], true)) {
                 return $fallback;
             }
             if (preg_match('/^1970-01-01/', $raw)) {
                 return $fallback;
             }
             $sourceTz = config('app.timezone', 'UTC') ?: 'UTC';
             $dt = \Carbon\Carbon::parse($raw, $sourceTz);
         }

         if ($dt->year <= 1971) {
             return $fallback;
         }

         $ist = $dt->setTimezone('Asia/Kolkata');
         return $ist->format($format) . ($withIstSuffix ? ' IST' : '');
     } catch (\Throwable $e) {
         return $fallback;
     }
 }

 public static function resolveOrderLinePricing($attrRow, $fallbackQty = 1): array
 {
     $a = is_array($attrRow) ? $attrRow : (is_object($attrRow) ? (array) $attrRow : []);

     $qty = max(1, (int) ($a['qty'] ?? ($a['quantity'] ?? ($fallbackQty ?: 1))));
     $packLabel = trim((string) ($a['boxpacking'] ?? ($a['packing'] ?? ($a['unit'] ?? '1 Box'))));
     if ($packLabel === '') {
         $packLabel = '1 Box';
     }

     $rate = round((float) ($a['prprice'] ?? ($a['price'] ?? ($a['rate'] ?? 0))), 2);
     $discount = round((float) ($a['coupon'] ?? 0), 2);
     $boxPrice = round((float) ($a['unitprice'] ?? $rate), 2);
     $tax = round((float) ($a['tax'] ?? 0), 2);
     $subtotal = round((float) ($a['totalprice'] ?? ($boxPrice * $qty)), 2);

     if ($discount <= 0 && $rate > 0) {
         $afterDisc = $rate;
     } elseif (isset($a['amntaftrcoupn']) && is_numeric($a['amntaftrcoupn']) && (float) $a['amntaftrcoupn'] <= $rate + 0.001) {
         $afterDisc = round(max(0.0, (float) $a['amntaftrcoupn']), 2);
     } else {
         $afterDisc = round(max(0.0, $rate - $discount), 2);
     }

     $pcsRaw = $a['boxpcs'] ?? ($a['pcs'] ?? null);
     $boxPcs = (is_numeric($pcsRaw) && (int) $pcsRaw > 0) ? (int) $pcsRaw : 0;

     if ($boxPcs <= 0) {
         $attrId = isset($a['product_attributes_id']) && is_numeric($a['product_attributes_id'])
             ? (int) $a['product_attributes_id']
             : 0;
         if ($attrId > 0) {
             try {
                 if (!array_key_exists($attrId, self::$productAttrShadeCache)) {
                     self::$productAttrShadeCache[$attrId] = \App\Models\ProductAttributes::select('id', 'product_id', 'color', 'quantity')
                         ->where('id', $attrId)
                         ->first();
                 }
                 $pa = self::$productAttrShadeCache[$attrId];
                 if ($pa && is_numeric($pa->quantity)) {
                     $bpId = (int) $pa->quantity;
                     if (!array_key_exists($bpId, self::$boxPackingCache)) {
                         self::$boxPackingCache[$bpId] = BoxPacking::where('id', $bpId)->first();
                     }
                     $bp = self::$boxPackingCache[$bpId];
                     if ($bp && is_numeric($bp->pcs) && (int) $bp->pcs > 0) {
                         $boxPcs = (int) $bp->pcs;
                     }
                 }
             } catch (\Throwable $e) {
                 // Keep calculation resilient without failing on DB errors
             }
         }
     }

     if ($boxPcs <= 0 && $afterDisc > 0 && $boxPrice > $afterDisc) {
         $ratio = $boxPrice / $afterDisc;
         $rounded = (int) round($ratio);
         if ($rounded >= 1 && abs($ratio - $rounded) < 0.02) {
             $boxPcs = $rounded;
         }
     }

     $totalPcs = $boxPcs > 0 ? ($qty * $boxPcs) : 0;

     return [
         'qty'        => $qty,
         'pack_label' => $packLabel,
         'box_pcs'    => $boxPcs,
         'total_pcs'  => $totalPcs,
         'rate'       => $rate,
         'discount'   => $discount,
         'after_disc' => $afterDisc,
         'box_price'  => $boxPrice,
         'tax'        => $tax,
         'subtotal'   => $subtotal,
     ];
 }
 public static function formatSizeInchMm(?string $raw): string
 {
     $clean = trim((string) $raw);
     if ($clean === '') {
         return '';
     }

     // Already slash-separated inch / mm: normalize `"` -> `inch`
     if (preg_match('/^([0-9]+(?:\s+[0-9]+\/[0-9]+|\/[0-9]+|\.[0-9]+)?(?:\s*x\s*[0-9]+(?:\s+[0-9]+\/[0-9]+|\/[0-9]+|\.[0-9]+)?)?)\s*(?:"|inch(?:es)?|in)?\s*\/\s*([0-9]+(?:\.[0-9]+)?(?:\s*x\s*[0-9]+(?:\.[0-9]+)?)?)\s*mm\b(.*)$/i', $clean, $m)) {
         $inchPart = trim($m[1]);
         $mmPart = preg_replace('/\s*x\s*/i', 'x', trim($m[2]));
         $tail = trim($m[3] ?? '');
         $out = "{$inchPart} inch / {$mmPart} mm";
         return $tail !== '' ? "{$out} {$tail}" : $out;
     }

     // Explicit bracketed mm with unit: e.g. 1/2" (15 mm), 4" (SWR/Eco) (110 mm), 4 x 4" (110x110 mm)
     if (preg_match('/^([0-9]+(?:\s+[0-9]+\/[0-9]+|\/[0-9]+|\.[0-9]+)?(?:\s*x\s*[0-9]+(?:\s+[0-9]+\/[0-9]+|\/[0-9]+|\.[0-9]+)?)?)\s*(?:"|inch(?:es)?|in)?(?:\s*\(([^)]+)\))?\s*\(\s*([0-9]+(?:\.[0-9]+)?(?:\s*x\s*[0-9]+(?:\.[0-9]+)?)?)\s*mm\s*\)(.*)$/i', $clean, $m)) {
         $inchPart = trim($m[1]);
         $tag = trim($m[2] ?? '');
         $mmPart = preg_replace('/\s*x\s*/i', 'x', trim($m[3]));
         $tail = trim($m[4] ?? '');
         $out = "{$inchPart} inch / {$mmPart} mm";
         if ($tag !== '') {
             $out .= " ({$tag})";
         }
         return $tail !== '' ? "{$out} {$tail}" : $out;
     }

     // Bare numeric bracketed mm: e.g. 8 (200), 6 (160), 4 (110), 2 1/2 (75)
     if (preg_match('/^([0-9]+(?:\s+[0-9]+\/[0-9]+|\/[0-9]+|\.[0-9]+)?)\s*(?:"|inch(?:es)?|in)?\s*\(\s*([0-9]{2,3}(?:\.[0-9]+)?)\s*\)(.*)$/i', $clean, $m)) {
         $mmNum = (float) $m[2];
         if ($mmNum >= 10 && $mmNum <= 1000) {
             $inchPart = trim($m[1]);
             $tail = trim($m[3] ?? '');
             $out = "{$inchPart} inch / {$m[2]} mm";
             return $tail !== '' ? "{$out} {$tail}" : $out;
         }
     }

     return $clean;
 }

 public static function formatBoxPackingWithPcs(?string $name, $pcs = null): string
 {
     $cleanName = self::formatSizeInchMm($name);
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

 public static function buildPackSortKey(?string $name, $pcs = null): array
 {
     $cleanName = trim((string) $name);
     $pcsInt = is_numeric($pcs) && (int) $pcs > 0 ? (int) $pcs : 0;
     if ($pcsInt === 0 && preg_match('/(?:x|\()\s*(\d+)\s*(?:pc|pcs)\b/i', $cleanName, $pcsMatch)) {
         $pcsInt = (int) $pcsMatch[1];
     }

     $parseNumeric = static function (string $expr): float {
         $expr = trim($expr);
         if (preg_match('/^(\d+)\s+(\d+)\s*\/\s*(\d+)$/', $expr, $m) && (int) $m[3] > 0) {
             return (float) $m[1] + ((float) $m[2] / (float) $m[3]);
         }
         if (preg_match('/^(\d+)\s*\/\s*(\d+)$/', $expr, $m) && (int) $m[2] > 0) {
             return (float) $m[1] / (float) $m[2];
         }
         return (float) $expr;
     };

     $family = 5;
     $prefix = '';
     $magnitude = INF;

     $numExprPattern = '(?:\d+\s+\d+\s*\/\s*\d+|\d+\s*\/\s*\d+|\d+(?:\.\d+)?)';
     if (preg_match('/^([^\d\(]+?)\s*\(\s*(' . $numExprPattern . ')\s*(mm|cm|inch|inches|in|ft|ml|l|ltr|ltrs|litre|litres|liter|liters|gm|g|gram|grams|kg|kilo|kilogram)?/i', $cleanName, $m)) {
         $family = 4;
         $prefix = strtolower(trim(preg_replace('/\s+/', ' ', $m[1])));
         $magnitude = $parseNumeric($m[2]);
         $u = strtolower($m[3] ?? '');
         if ($u === 'l' || str_starts_with($u, 'lt') || str_starts_with($u, 'lit') || $u === 'kg' || str_starts_with($u, 'kilo')) {
             $magnitude *= 1000.0;
         } elseif ($u === 'inch' || $u === 'inches' || $u === 'in') {
             $magnitude *= 25.4;
         } elseif ($u === 'cm') {
             $magnitude *= 10.0;
         } elseif ($u === 'ft') {
             $magnitude *= 304.8;
         }
     } elseif (preg_match('/^(' . $numExprPattern . ')\s*(ml|millilitre|milliliter|l|ltr|ltrs|litre|litres|liter|liters)\b/i', $cleanName, $m)) {
         $family = 1;
         $val = $parseNumeric($m[1]);
         $u = strtolower($m[2]);
         $magnitude = ($u === 'ml' || str_starts_with($u, 'milli')) ? $val : ($val * 1000.0);
     } elseif (preg_match('/^(' . $numExprPattern . ')\s*(gm|g|gram|grams|kg|kilo|kilogram|kilograms)\b/i', $cleanName, $m)) {
         $family = 2;
         $val = $parseNumeric($m[1]);
         $u = strtolower($m[2]);
         $magnitude = ($u === 'kg' || str_starts_with($u, 'kilo')) ? ($val * 1000.0) : $val;
     } elseif (preg_match('/^(' . $numExprPattern . ')\s*(mm|cm|inch|inches|in|ft)\b/i', $cleanName, $m)) {
         $family = 3;
         $val = $parseNumeric($m[1]);
         $u = strtolower($m[2]);
         if ($u === 'inch' || $u === 'inches' || $u === 'in') {
             $magnitude = $val * 25.4;
         } elseif ($u === 'cm') {
             $magnitude = $val * 10.0;
         } elseif ($u === 'ft') {
             $magnitude = $val * 304.8;
         } else {
             $magnitude = $val;
         }
     } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*x\s*(\d+(?:\.\d+)?)/i', $cleanName, $m)) {
         $family = 4;
         $prefix = 'dim';
         $magnitude = ((float) $m[1]) * ((float) $m[2]);
     } elseif (preg_match('/(' . $numExprPattern . ')/', $cleanName, $m)) {
         $family = 5;
         $magnitude = $parseNumeric($m[1]);
     }

     return [
         $family,
         $prefix,
         $magnitude,
         $pcsInt > 0 ? $pcsInt : PHP_INT_MAX,
         strtolower($cleanName),
     ];
 }

 public static function comparePackSize($aName, $aPcs, $bName, $bPcs, bool $sizeDescending = true): int
 {
     $ka = self::buildPackSortKey($aName, $aPcs);
     $kb = self::buildPackSortKey($bName, $bPcs);

     for ($i = 0; $i < 2; $i++) {
         if ($ka[$i] !== $kb[$i]) {
             return $ka[$i] <=> $kb[$i];
         }
     }

     if ($ka[2] !== $kb[2]) {
         if (!is_finite($ka[2]) || !is_finite($kb[2])) {
             return is_finite($ka[2]) ? -1 : 1;
         }
         return $sizeDescending ? ($kb[2] <=> $ka[2]) : ($ka[2] <=> $kb[2]);
     }

     if ($ka[3] !== $kb[3]) {
         return $ka[3] <=> $kb[3];
     }

     return strnatcasecmp((string) $aName, (string) $bName);
 }

 public static function sortBoxPackings($packings, bool $sizeDescending = true)
 {
     $collection = $packings instanceof \Illuminate\Support\Collection
         ? $packings
         : collect($packings);

     return $collection->sort(function ($a, $b) use ($sizeDescending) {
         $aName = is_array($a) ? ($a['name'] ?? '') : ($a->name ?? '');
         $aPcs  = is_array($a) ? ($a['pcs'] ?? null) : ($a->pcs ?? null);
         $bName = is_array($b) ? ($b['name'] ?? '') : ($b->name ?? '');
         $bPcs  = is_array($b) ? ($b['pcs'] ?? null) : ($b->pcs ?? null);
         return self::comparePackSize($aName, $aPcs, $bName, $bPcs, $sizeDescending);
     })->values();
 }

 public static function sortPackArraySmallToHigh(array $packs, bool $sizeDescending = true): array
 {
     if (count($packs) <= 1) {
         return $packs;
     }

     $missingIds = [];
     foreach ($packs as $pid => $info) {
         $pName = is_array($info) ? ($info['pack_name'] ?? '') : '';
         if ($pName === '' || !isset($info['pack_pcs'])) {
             $missingIds[] = (int) $pid;
         }
     }
     $bpMap = !empty($missingIds)
         ? BoxPacking::whereIn('id', array_unique($missingIds))->get()->keyBy('id')
         : collect();

     uksort($packs, function ($idA, $idB) use ($packs, $bpMap, $sizeDescending) {
         $a = $packs[$idA] ?? [];
         $b = $packs[$idB] ?? [];
         $bpA = $bpMap->get((int) $idA);
         $bpB = $bpMap->get((int) $idB);

         $aName = (is_array($a) && !empty($a['pack_name'])) ? $a['pack_name'] : ($bpA?->name ?? (string) $idA);
         $aPcs  = (is_array($a) && isset($a['pack_pcs'])) ? $a['pack_pcs'] : ($bpA?->pcs ?? null);
         $bName = (is_array($b) && !empty($b['pack_name'])) ? $b['pack_name'] : ($bpB?->name ?? (string) $idB);
         $bPcs  = (is_array($b) && isset($b['pack_pcs'])) ? $b['pack_pcs'] : ($bpB?->pcs ?? null);

         return self::comparePackSize($aName, $aPcs, $bName, $bPcs, $sizeDescending);
     });

     return $packs;
 }
 public static function getboxpackingnamebyid($id){
     if(empty($id)) return '';
     if (!array_key_exists($id, self::$boxPackingCache)) {
         self::$boxPackingCache[$id] = BoxPacking::where("id", $id)->first();
     }
     return self::$boxPackingCache[$id] ? self::formatSizeInchMm(self::$boxPackingCache[$id]->name) : '';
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

 /**
  * Ensure order_tracks has the transname column and return existing column names.
  */
 public static function ensureOrderTracksColumns(): array
 {
     static $cachedColumns = null;
     if ($cachedColumns !== null) {
         return $cachedColumns;
     }

     try {
         if (!\Illuminate\Support\Facades\Schema::hasTable('order_tracks')) {
             return [];
         }

         if (!\Illuminate\Support\Facades\Schema::hasColumn('order_tracks', 'transname')) {
             \Illuminate\Support\Facades\Schema::table('order_tracks', function (\Illuminate\Database\Schema\Blueprint $table) {
                 $table->string('transname')->nullable()->after('orderno');
             });
         }
         if (!\Illuminate\Support\Facades\Schema::hasColumn('order_tracks', 'ewaybillno')) {
             \Illuminate\Support\Facades\Schema::table('order_tracks', function (\Illuminate\Database\Schema\Blueprint $table) {
                 $table->string('ewaybillno')->nullable()->after('invoiceno');
             });
         }
         if (!\Illuminate\Support\Facades\Schema::hasColumn('order_tracks', 'ewaybill_file')) {
             \Illuminate\Support\Facades\Schema::table('order_tracks', function (\Illuminate\Database\Schema\Blueprint $table) {
                 $table->string('ewaybill_file')->nullable()->after('invoice');
             });
         }

         $cachedColumns = \Illuminate\Support\Facades\Schema::getColumnListing('order_tracks');
         return $cachedColumns;
     } catch (\Throwable $e) {
         return [
             'id', 'order_id', 'orderno', 'text', 'transcontact', 'lrno',
             'invoiceno', 'status', 'creditamnt', 'billty', 'invoice',
             'created_at', 'updated_at',
         ];
     }
 }

 /**
  * Safely insert or update an order_tracks record filtered to existing columns.
  */
 public static function upsertOrderTrack(int $orderId, array $trackData, ?string $orderNo = null): void
 {
     $columns = self::ensureOrderTracksColumns();
     $data = $trackData;
     if (!isset($data['order_id']) && $orderId > 0) {
         $data['order_id'] = $orderId;
     }
     if ($orderNo !== null && $orderNo !== '' && !isset($data['orderno'])) {
         $data['orderno'] = $orderNo;
     }

     if (!empty($columns)) {
         $data = array_intersect_key($data, array_flip($columns));
     }

     $existing = DB::table('order_tracks')->where('order_id', $orderId)->first();
     if (!$existing && $orderNo) {
         $existing = DB::table('order_tracks')->where('orderno', $orderNo)->first();
     }

     $now = now();
     if (!$existing) {
         if (in_array('created_at', $columns, true) && !isset($data['created_at'])) {
             $data['created_at'] = $now;
         }
         if (in_array('updated_at', $columns, true) && !isset($data['updated_at'])) {
             $data['updated_at'] = $now;
         }
         DB::table('order_tracks')->insert($data);
     } else {
         if (in_array('updated_at', $columns, true) && !isset($data['updated_at'])) {
             $data['updated_at'] = $now;
         }
         DB::table('order_tracks')->where('id', $existing->id)->update($data);
     }
 }

 /**
  * Store an uploaded document while preserving image/PDF extensions instead of falling back to .bin.
  */
 public static function storeUploadedDocument(\Illuminate\Http\UploadedFile $file, string $dir = 'tracking'): string
 {
     $ext = strtolower((string) $file->guessExtension());
     if ($ext === '' || $ext === 'bin') {
         $clientExt = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string) $file->getClientOriginalExtension()));
         $ext = $clientExt !== '' ? $clientExt : 'pdf';
     }
     $filename = \Illuminate\Support\Str::random(40) . '.' . $ext;
     return $file->storeAs($dir, $filename, 'public');
 }
}
