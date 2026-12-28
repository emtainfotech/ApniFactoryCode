<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use App\Models\SubCatgory;
use App\Models\Category;
use App\Models\MainCategory;
use App\Models\Slider;
use App\Models\Product;
use App\Models\ShadeCard;
use App\Models\ProductAttributes;
use App\Models\BoxPacking;
use App\Models\Brand;
use App\Models\Company;
use DB;
use App\Models\Advertisement;
use App\Helper\Helper;
use App\Services\AppVersionService;
use DateTime;
class AppController extends Controller
{
    public function appVersionConfig()
    {
        return response()->json([
            "status" => true,
            "code" => 100,
            "msg" => "Success",
            "data" => AppVersionService::getConfig(),
        ]);
    }

      public function notificationreadbyuser(Request $request){
            $brrmn = DB::table("notifications")->where("id",$request->notificationid)->update(["msgread"=>1]);
            return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Updated"]);
    }
    public function notificationlist(Request $request){
            $brrmn = DB::table("notifications")->where("customer_id",$request->userid)->get();
            return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$brrmn]);
    }
    public function branddetail(Request $request){
            $brrmn = Brand::where("id", $request->brandid)->first();
            $cmp = $brrmn ? Company::active()->where("id", $brrmn->company_id)->first() : null;
            if (!$brrmn || !$cmp) {
                return json_encode(["status" => false, "code" => 404, "msg" => "Brand or company is currently unavailable", "data" => null]);
            }
            $brrmn["Company"] = $cmp;
            return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$brrmn]);
    }
     public function search(Request $request){ 
         $search = trim((string) ($request->get('word') ?: $request->get('search') ?: $request->get('query') ?: ''));
         if ($search === '') {
             return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>[]]);
         }

         $activeCompanyIds = Company::activeCompanyIds();
         $activeUserIds = Company::activeUserIds();

         $category = Category::select(['id', 'name', 'image', 'maincategory_id as relatedid'])
             ->whereIn("status", ["Active", "active", "1"])
             ->where(function ($q) use ($search) {
                 $q->where("name", "like", "%{$search}%")
                   ->orWhere("title", "like", "%{$search}%");
             })
             ->get()
             ->map(function ($cat) {
                 $cat->{'screen'} = 'category';
                 return $cat;
             });

         $companyCols = ['id', 'name', 'photo', 'user_id', 'city', 'state'];
         if (Schema::hasColumn('companies', 'logo')) {
             $companyCols[] = 'logo';
         }
         $matchingCompanies = Company::with('user:id,profilephoto')
             ->select($companyCols)
             ->active()
             ->where("name", "like", "%{$search}%")
             ->get();

         $company = $matchingCompanies->map(function ($compItem) {
             $compCopy = clone $compItem;
             $compCopy->{'image'} = $compItem->preferredLogoOrPhotoPath();
             $compCopy->{'screen'} = 'company';
             $categid = Product::select(['category_id as cat'])
                 ->whereIn("status", ["Active", "active", "1"])
                 ->where("user_id", $compCopy->user_id)
                 ->first();
             if (!empty($categid)) {
                 $compCopy->{'relatedid'} = (int) $categid->cat;
             } else {
                 $compCopy->{'relatedid'} = (int) (Brand::where("company_id", $compCopy->id)->value('category_id') ?: 0);
             }
             unset($compCopy->user_id, $compCopy->city, $compCopy->state, $compCopy->logo, $compCopy->photo);
             return $compCopy;
         });

         // Search registered/active brands ONLY belonging to active companies
         $matchingBrandsRaw = empty($activeCompanyIds)
             ? collect()
             : Brand::whereIn("status", ["Active", "active", "1"])
                 ->whereIn("company_id", $activeCompanyIds)
                 ->where("name", "like", "%{$search}%")
                 ->get();
         $matchingBrandIds = $matchingBrandsRaw->pluck('id')->unique()->values()->toArray();
         $brandCompanyIds = $matchingBrandsRaw->pluck('company_id')->filter()->unique()->values()->toArray();
         $brandCompCols = ['id', 'user_id', 'name', 'photo'];
         if (Schema::hasColumn('companies', 'logo')) {
             $brandCompCols[] = 'logo';
         }
         $brandCompaniesMap = empty($brandCompanyIds)
             ? collect()
             : Company::with('user:id,profilephoto')->active()->whereIn('id', $brandCompanyIds)->get($brandCompCols)->keyBy('id');

         $brandSearchResults = $matchingBrandsRaw
             ->filter(fn ($b) => $brandCompaniesMap->has($b->company_id))
             ->unique(fn ($b) => ((int) $b->company_id) . '|' . strtolower(trim((string) $b->name)))
             ->map(function ($b) use ($brandCompaniesMap) {
                 $comp = $brandCompaniesMap->get($b->company_id);
                 $compName = $comp ? trim((string) $comp->name) : '';
                 return (object) [
                     'id'           => (int) $b->company_id,
                     'name'         => $compName !== '' ? "{$b->name} ({$compName})" : (string) $b->name,
                     'image'        => ($b->image && $b->image !== 'brand/default.png') ? $b->image : ($comp ? $comp->preferredLogoOrPhotoPath() : ''),
                     'relatedid'    => (int) ($b->category_id ?: 0),
                     'screen'       => 'company',
                     'company_id'   => (int) $b->company_id,
                     'company_name' => $compName,
                     'brand_id'     => (int) $b->id,
                 ];
             })
             ->values();

         $matchingCompanyUserIds = $matchingCompanies->pluck('user_id')->filter()->unique()->values()->toArray();

         $product = empty($activeUserIds)
             ? collect()
             : Product::select(['id', 'name', 'image', 'user_id', 'brand_id', 'category_id'])
                 ->whereIn("status", ["Active", "active", "1"])
                 ->whereIn("user_id", $activeUserIds)
                 ->where(function ($q) use ($search, $matchingBrandIds, $matchingCompanyUserIds) {
                     $q->where("name", "like", "%{$search}%")
                       ->orWhere("description", "like", "%{$search}%");
                     if (!empty($matchingBrandIds)) {
                         $q->orWhereIn("brand_id", $matchingBrandIds);
                     }
                     if (!empty($matchingCompanyUserIds)) {
                         $q->orWhereIn("user_id", $matchingCompanyUserIds);
                     }
                 })
                 ->get();

         $shadecard = ShadeCard::where("name", "like", "%{$search}%")->pluck('id');
         $productattribute = $shadecard->isEmpty()
             ? collect()
             : ProductAttributes::select('product_id')->whereIn("color", $shadecard)->groupby('product_id')->pluck('product_id');
         $productbyshade = ($productattribute->isEmpty() || empty($activeUserIds))
             ? collect()
             : Product::select(['id', 'name', 'image', 'user_id', 'brand_id', 'category_id'])
                 ->whereIn("status", ["Active", "active", "1"])
                 ->whereIn("user_id", $activeUserIds)
                 ->whereIn("id", $productattribute)
                 ->get();

         $allMatchedProducts = $product->concat($productbyshade)->unique('id')->values();
         $allSearchProdIds = $allMatchedProducts->pluck('id')->values()->toArray();
         $firstAttrs = empty($allSearchProdIds)
             ? collect()
             : ProductAttributes::whereIn('product_id', $allSearchProdIds)->groupBy('product_id')->selectRaw('product_id, MIN(id) as attr_id')->pluck('attr_id', 'product_id');
         $allSearchUserIds = $allMatchedProducts->pluck('user_id')->filter()->unique()->values()->toArray();
         $searchCompaniesByUser = $this->resolveCompaniesByUserId($allSearchUserIds);

         $mappedProducts = $allMatchedProducts->map(function ($p) use ($firstAttrs, $searchCompaniesByUser) {
             $comp = isset($searchCompaniesByUser[(int)$p->user_id]) ? $searchCompaniesByUser[(int)$p->user_id] : null;
             $p->{'screen'} = 'product';
             $p->{'relatedid'} = $firstAttrs->get($p->id, 0);
             $p->{'company_id'} = $comp ? (int)$comp->id : 0;
             $p->{'company_name'} = $comp ? (string)$comp->name : '';
             $p->{'company_city'} = $comp ? ($this->cleanLocationValue($comp->city) ?: 'India') : 'India';
             $p->{'company_state'} = $comp ? $this->cleanLocationValue($comp->state) : '';
             unset($p->user_id, $p->brand_id, $p->category_id);
             return $p;
         });

         $mergedCollection = collect()
             ->merge($category)
             ->merge($company)
             ->merge($brandSearchResults)
             ->merge($mappedProducts);
         return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$mergedCollection->values()]);
     }
     public function homescreen(Request $request){ 
         $rmn['company'] = array();
         $activeCompanyIds = Company::activeCompanyIds();
         $activeUserIds = Company::activeUserIds();
         $activeCompanyLookup = array_flip($activeCompanyIds);
         $activeUserLookup = array_flip($activeUserIds);

         $maincategory = MainCategory::whereIn("status", ["Active", "active", "1"])->orderby("sequence","asc")->get();
         $bannerQuery = Slider::activeWithinTimeframe()
             ->where(function ($q) {
                 $q->whereNull('screen')
                   ->orWhere('screen', '')
                   ->orWhereIn('screen', ['HomeScreen', 'homescreen']);
             })
             ->orderByRaw('COALESCE(sequence, 999999) asc')
             ->orderBy('id', 'desc')
             ->get()
             ->filter(static function (Slider $b) use ($activeCompanyLookup) {
                 $targetType = $b->target_type ?: ($b->company_id ? 'company' : 'none');
                 $targetId = (int) ($b->target_id ?: ($b->company_id ?: 0));
                 if ($targetType === 'company' && $targetId > 0) {
                     return isset($activeCompanyLookup[$targetId]);
                 }
                 if (!empty($b->company_id) && (int) $b->company_id > 0 && !isset($activeCompanyLookup[(int) $b->company_id])) {
                     return false;
                 }
                 return true;
             })
             ->values();

         $formatBanner = static function (Slider $b): array {
             $placement = ($b->placement === Slider::PLACEMENT_BELOW_TOP_PRODUCTS)
                 ? Slider::PLACEMENT_BELOW_TOP_PRODUCTS
                 : Slider::PLACEMENT_TOP_HERO;
             $targetType = $b->target_type ?: ($b->company_id ? 'company' : 'none');
             $targetId = (int) ($b->target_id ?: ($b->company_id ?: 0));
             $ctaLink = trim((string) ($b->cta_link ?? ''));
             if ($ctaLink === '' && $targetType !== 'none' && $targetId > 0) {
                 $ctaLink = Slider::generateCtaLink($targetType, $targetId);
             }

             return [
                 'id' => (int) $b->id,
                 'title' => (string) ($b->title ?? ''),
                 'image' => Helper::imageUrl($b->image),
                 'placement' => $placement,
                 'recommended_size' => $b->recommended_size ?: Slider::recommendedSizeForPlacement($placement),
                 'target_type' => $targetType,
                 'target_id' => $targetId,
                 'target_label' => (string) ($b->target_label ?? ''),
                 'cta_link' => $ctaLink,
                 'cta_text' => (string) ($b->cta_text ?? ''),
                 'company_id' => (int) ($b->company_id ?? 0),
                 'sequence' => (int) ($b->sequence ?? 1),
                 'starts_at' => $b->starts_at ? $b->starts_at->toIso8601String() : $b->startdate,
                 'ends_at' => $b->ends_at ? $b->ends_at->toIso8601String() : $b->enddate,
             ];
         };

         $topBanners = $bannerQuery
             ->filter(static fn (Slider $b) => $b->placement !== Slider::PLACEMENT_BELOW_TOP_PRODUCTS)
             ->map($formatBanner)
             ->values()
             ->toArray();

         $midBanners = $bannerQuery
             ->filter(static fn (Slider $b) => $b->placement === Slider::PLACEMENT_BELOW_TOP_PRODUCTS)
             ->map($formatBanner)
             ->values()
             ->toArray();

         $slider = array_values(array_map(static fn (array $item) => $item['image'], $topBanners));
         $advertisement = array_values(array_map(static fn (array $item) => $item['image'], $midBanners));
         $cntnotification = DB::table("notifications")->where("customer_id",$request->userid)->count('id');

         $mainCatId = (int)$request->get('maincategory_id', 0);
         $catProductImgMap = $this->buildCategoryProductImageMap($activeUserIds);
         $purchaseMetrics = $this->buildPurchaseOrderScoreMap();

         $scoreCategoryRow = static function (array $item) use ($purchaseMetrics, $catProductImgMap): int {
             $scid = (int) ($item['scid'] ?? 0);
             $cid = (int) ($item['id'] ?? 0);
             if ($scid > 0) {
                 return (int) ($purchaseMetrics['subcat'][$scid] ?? 0);
             }
             return (int) ($purchaseMetrics['cat'][$cid] ?? 0);
         };

         $countCategoryImages = static function (array $item) use ($catProductImgMap): int {
             $scid = (int) ($item['scid'] ?? 0);
             $cid = (int) ($item['id'] ?? 0);
             if ($scid > 0) {
                 return count($catProductImgMap['by_subcat'][$scid] ?? []);
             }
             return count($catProductImgMap['by_cat'][$cid] ?? []);
         };

         $sortHomeSliderCategories = static function ($items) use ($scoreCategoryRow, $countCategoryImages) {
             return collect($items)->sort(function ($a, $b) use ($scoreCategoryRow, $countCategoryImages) {
                 $tierA = min(3, count($a['product_images'] ?? []));
                 $tierB = min(3, count($b['product_images'] ?? []));
                 if ($tierA !== $tierB) {
                     return $tierB <=> $tierA; // 3 items first, then 2, then 1, then 0 (admin default)
                 }
                 $scoreA = $scoreCategoryRow($a);
                 $scoreB = $scoreCategoryRow($b);
                 if ($scoreA !== $scoreB) {
                     return $scoreB <=> $scoreA; // Highest purchases/orders first
                 }
                 $prodCountA = $countCategoryImages($a);
                 $prodCountB = $countCategoryImages($b);
                 if ($prodCountA !== $prodCountB) {
                     return $prodCountB <=> $prodCountA;
                 }
                 return strcmp(strtolower((string) ($a['name'] ?? '')), strtolower((string) ($b['name'] ?? '')));
             })->values();
         };

         $sortBrandsByOrders = static function ($brandsCollection, int $companyUserId = 0) use ($purchaseMetrics) {
             $isValidBrandImg = static fn ($img): bool => !empty($img)
                 && !in_array(strtolower(trim((string) $img)), ['default.png', 'brand/default.png', 'default.jpg', 'brand/default.jpg', 'null'], true);

             return collect($brandsCollection)->sort(function ($a, $b) use ($purchaseMetrics, $companyUserId, $isValidBrandImg) {
                 $idA = (int) ($a->id ?? 0);
                 $idB = (int) ($b->id ?? 0);
                 $nameA = strtolower(trim((string) ($a->name ?? '')));
                 $nameB = strtolower(trim((string) ($b->name ?? '')));

                 $scoreA = $companyUserId > 0
                     ? (int) ($purchaseMetrics['company_brand_name'][$companyUserId . '|' . $nameA] ?? $purchaseMetrics['company_brand'][$companyUserId . ':' . $idA] ?? 0)
                     : (int) max($purchaseMetrics['brand_name'][$nameA] ?? 0, $purchaseMetrics['brand'][$idA] ?? 0);
                 $scoreB = $companyUserId > 0
                     ? (int) ($purchaseMetrics['company_brand_name'][$companyUserId . '|' . $nameB] ?? $purchaseMetrics['company_brand'][$companyUserId . ':' . $idB] ?? 0)
                     : (int) max($purchaseMetrics['brand_name'][$nameB] ?? 0, $purchaseMetrics['brand'][$idB] ?? 0);

                 if ($scoreA !== $scoreB) {
                     return $scoreB <=> $scoreA; // Highest purchases/orders first
                 }

                 if ($companyUserId === 0) {
                     $globalA = (int) max($purchaseMetrics['brand_name'][$nameA] ?? 0, $purchaseMetrics['brand'][$idA] ?? 0);
                     $globalB = (int) max($purchaseMetrics['brand_name'][$nameB] ?? 0, $purchaseMetrics['brand'][$idB] ?? 0);
                     if ($globalA !== $globalB) {
                         return $globalB <=> $globalA;
                     }
                 } else {
                     $globalA = (int) ($purchaseMetrics['brand_name'][$nameA] ?? 0);
                     $globalB = (int) ($purchaseMetrics['brand_name'][$nameB] ?? 0);
                     if ($globalA !== $globalB) {
                         return $globalB <=> $globalA;
                     }
                 }

                 $imgA = $isValidBrandImg($a->image ?? '') ? 1 : 0;
                 $imgB = $isValidBrandImg($b->image ?? '') ? 1 : 0;
                 if ($imgA !== $imgB) {
                     return $imgB <=> $imgA;
                 }

                 return strcmp($nameA, $nameB);
             })->values();
         };

         if ($mainCatId > 0) {
             // Scoped query for selected Main Category (e.g. Home Cleaning, Paint & Distemper)
             $allCategories = Category::whereIn("status", ["Active", "active", "1"])
                 ->where('maincategory_id', $mainCatId)
                 ->orderBy("name")
                 ->get(['id', 'name', 'image', 'maincategory_id'])
                 ->map(function ($cat) use ($catProductImgMap) {
                     return [
                         'id' => $cat->id,
                         'scid' => 0,
                         'name' => $cat->name,
                         'image' => $cat->image,
                         'maincategory_id' => $cat->maincategory_id,
                         'product_images' => $this->pickRandomCategoryProductImages($catProductImgMap, (int) $cat->id, 0, (int) $cat->maincategory_id),
                     ];
                 })
                 ->values();

             $catIds = $allCategories->pluck('id')->toArray();
             $activeSubCats = SubCatgory::where(function($q) {
                     $q->whereIn("status", ["Active", "active", "1"])
                       ->orWhereNull("status");
                 })
                 ->where(function($q) use ($catIds, $mainCatId) {
                     $q->whereIn('category_id', $catIds)
                       ->orWhereIn('cid', $catIds)
                       ->orWhere('maincategory_id', $mainCatId)
                       ->orWhere('mid', $mainCatId);
                 })
                 ->orderBy("name")
                 ->get()
                 ->map(function ($sc) use ($mainCatId, $catProductImgMap) {
                     $parentCid = (int)($sc->category_id ?: $sc->cid ?: 0);
                     return [
                         'id' => $parentCid,
                         'scid' => $sc->id,
                         'name' => $sc->name,
                         'image' => $sc->image ?: 'default.png',
                         'maincategory_id' => $mainCatId,
                         'product_images' => $this->pickRandomCategoryProductImages($catProductImgMap, $parentCid, (int) $sc->id, $mainCatId),
                     ];
                 });

             $mergedCategories = $sortHomeSliderCategories($allCategories->concat($activeSubCats));
             $allCategories = $sortHomeSliderCategories($allCategories);
             $subcatIds = $activeSubCats->pluck('scid')->toArray();

             $prodsQuery = empty($activeUserIds)
                 ? Product::whereRaw('1 = 0')
                 : Product::whereIn("status", ["Active", "active", "1"])
                     ->whereIn("user_id", $activeUserIds)
                     ->where(function($q) use ($catIds, $subcatIds) {
                         $q->whereIn('category_id', $catIds);
                         if (!empty($subcatIds)) {
                             $q->orWhereIn('subcategory_id', $subcatIds)
                               ->orWhereIn('sid', $subcatIds);
                         }
                     });

             $randomProductsRaw = (clone $prodsQuery)->inRandomOrder()->limit(15)->get();
             $randomProducts = $this->formatProductCollection($randomProductsRaw);

             $moreProductsRaw = (clone $prodsQuery)->inRandomOrder()->limit(15)->get();
             $moreProducts = $this->formatProductCollection($moreProductsRaw);

             $prodBrandIds = (clone $prodsQuery)->pluck('brand_id')->filter()->unique()->toArray();
             $brandsQuery = empty($activeCompanyIds)
                 ? collect()
                 : Brand::whereIn("status", ["Active", "active", "1"])
                     ->whereIn("company_id", $activeCompanyIds)
                     ->whereNotNull('name')
                     ->where('name', '!=', '')
                     ->where(function($q) use ($catIds, $prodBrandIds) {
                         $q->whereIn('category_id', $catIds);
                         if (!empty($prodBrandIds)) {
                             $q->orWhereIn('id', $prodBrandIds);
                         }
                     })
                     ->get(['id', 'name', 'image', 'company_id', 'category_id']);
             $brandsRaw = $sortBrandsByOrders($brandsQuery)
                 ->unique(fn ($b) => strtolower(trim((string) ($b->name ?? ''))))
                 ->values()
                 ->take(12);

             $brands = [];
             foreach ($brandsRaw as $b) {
                 $brands[] = [
                     'id' => $b->id,
                     'name' => $b->name,
                     'image' => Helper::imageUrl($b->image),
                     'company_id' => $b->company_id ?: 0,
                     'category_id' => $b->category_id ?: 0,
                 ];
             }

             $hasCompanyLogoCol = Schema::hasColumn('companies', 'logo');
             $userIds = (clone $prodsQuery)->pluck('user_id')->filter()->unique()->toArray();
             $compCols = ['id', 'user_id', 'name', 'photo', 'city', 'state', 'minordervalue'];
             if ($hasCompanyLogoCol) {
                 $compCols[] = 'logo';
             }
             if (Schema::hasColumn('companies', 'allow_purchase')) {
                 $compCols[] = 'allow_purchase';
             }
             $companiesRaw = Company::with('user:id,profilephoto')
                 ->whereIn("status", ["Active", "active", "1"])
                 ->whereNotNull('name')
                 ->where('name', '!=', '')
                 ->whereIn('user_id', $userIds)
                 ->orderByDesc('id')
                 ->get($compCols);

             $compLookup = $companiesRaw->keyBy('id');
             $companies = [];
             foreach ($companiesRaw as $comp) {
                 $bestPath = $comp->preferredLogoOrPhotoPath();
                 $companies[] = [
                     'id' => $comp->id,
                     'name' => $comp->name,
                     'photo' => Helper::imageUrl($bestPath),
                     'logo' => $bestPath !== '' ? Helper::imageUrl($bestPath) : '',
                     'city' => $this->cleanLocationValue($comp->city) ?: 'India',
                     'state' => $this->cleanLocationValue($comp->state),
                     'minordervalue' => $comp->minordervalue ? (float)$comp->minordervalue : 0.0,
                     'is_purchasable' => $comp->isPurchaseAllowed(),
                 ];
             }

             foreach ($brands as $bIdx => $bItem) {
                 $bImg = trim((string) ($bItem['image'] ?? ''));
                 if ($bImg === '' || str_ends_with(strtolower($bImg), '/apni-factory-3.png')) {
                     $parentComp = $compLookup->get((int) ($bItem['company_id'] ?? 0));
                     if ($parentComp && $parentComp->preferredLogoOrPhotoPath() !== '') {
                         $brands[$bIdx]['image'] = Helper::imageUrl($parentComp->preferredLogoOrPhotoPath());
                     }
                 }
             }

             $categoryCarousels = [];
             foreach ($allCategories->take(5) as $cRow) {
                 $cProds = empty($activeUserIds)
                     ? collect()
                     : Product::whereIn('status', ['Active', 'active', '1'])
                         ->whereIn('user_id', $activeUserIds)
                         ->where('category_id', $cRow['id'])
                         ->limit(8)
                         ->get();
                 if ($cProds->isNotEmpty()) {
                     $categoryCarousels[] = [
                         'title' => $cRow['name'],
                         'subtitle' => 'Factory Direct Selection',
                         'badge' => 'Verified Quality',
                         'products' => $this->formatProductCollection($cProds)
                     ];
                 }
             }
         } else {
             // 1. Fetch Random Products ONLY from active companies
             $randomProductsRaw = empty($activeUserIds)
                 ? collect()
                 : Product::whereIn("status", ["Active", "active", "1"])
                     ->whereIn("user_id", $activeUserIds)
                     ->inRandomOrder()
                     ->limit(10)
                     ->get();
             $prodIds = $randomProductsRaw->pluck('id')->toArray();
             $randomProducts = $this->formatProductCollection($randomProductsRaw);

             // 2. Fetch Popular Brands ONLY from active companies, sorted by purchases/orders DESC
             $brandsQuery = empty($activeCompanyIds)
                 ? collect()
                 : Brand::whereIn("status", ["Active", "active", "1"])
                     ->whereIn("company_id", $activeCompanyIds)
                     ->whereNotNull('name')
                     ->where('name', '!=', '')
                     ->get(['id', 'name', 'image', 'company_id', 'category_id']);
             $brandsRaw = $sortBrandsByOrders($brandsQuery)
                 ->unique(fn ($b) => strtolower(trim((string) ($b->name ?? ''))))
                 ->values()
                 ->take(12);

             $brands = [];
             foreach ($brandsRaw as $b) {
                 $brands[] = [
                     'id' => $b->id,
                     'name' => $b->name,
                     'image' => Helper::imageUrl($b->image),
                     'company_id' => $b->company_id ?: 0,
                     'category_id' => $b->category_id ?: 0,
                 ];
             }

             // 3. Blinkit-Style Category Carousels
             $carouselDefs = [
                 [
                     'title' => 'Wall Primers & Undercoats',
                     'subtitle' => 'Interior & Exterior Base Protection',
                     'badge' => 'Direct Factory',
                     'categories' => ['Interior Wall Primer', 'Exterior Wall Primer', 'Oil Based Primer']
                 ],
                 [
                     'title' => 'Industrial & PU Protective Finishes',
                     'subtitle' => 'Heavy-Duty 2K & 1K PU Protective Coatings',
                     'badge' => 'Industrial Grade',
                     'categories' => ['2K PU Metal Finish', '2K PU Wood Finish', 'Polyurethane Coating PU', 'Hammertone Finish']
                 ],
                 [
                     'title' => 'High Gloss & Silk Emulsions',
                     'subtitle' => 'Platinum Luxury Sheen & Metallic Emulsions',
                     'badge' => 'Top Rated',
                     'categories' => ['Metallic Paints', 'Shine Emulsion', 'Interior Emulsion Water Based', 'Exterior Emulsion Water Based']
                 ],
                 [
                     'title' => 'Enamel & Automotive Coatings',
                     'subtitle' => 'Quick Drying, Synthetic & NC Lacquers',
                     'badge' => 'High Durability',
                     'categories' => ['Enamel Paints', 'Synthetic Enamel Oil Paint', 'Fast Drying Enamel', 'NC Paints']
                 ],
                 [
                     'title' => 'Formulation Bases & Distemper',
                     'subtitle' => 'Wholesale Tinting Bases & Economy Packs',
                     'badge' => 'Best Value',
                     'categories' => ['Bases', 'Distemper', 'Distemper Bucket', 'Wood Finishes', 'Furniture Enamel']
                 ]
             ];

             $categoryCarousels = [];
             foreach ($carouselDefs as $cDef) {
                 $catIds = Category::whereIn('name', $cDef['categories'])->pluck('id')->toArray();
                 $cProds = (empty($catIds) || empty($activeUserIds))
                     ? collect()
                     : Product::whereIn('status', ['Active', 'active', '1'])
                         ->whereIn('user_id', $activeUserIds)
                         ->whereIn('category_id', $catIds)
                         ->get();
                 if ($cProds->isNotEmpty()) {
                     $categoryCarousels[] = [
                         'title' => $cDef['title'],
                         'subtitle' => $cDef['subtitle'],
                         'badge' => $cDef['badge'],
                         'products' => $this->formatProductCollection($cProds)
                     ];
                 }
             }

             // 4. Fetch More Products (Initial batch for Infinite Scroll Feed, active companies only)
             $moreProductsRaw = empty($activeUserIds)
                 ? collect()
                 : Product::whereIn("status", ["Active", "active", "1"])
                     ->whereIn("user_id", $activeUserIds)
                     ->inRandomOrder()
                     ->limit(10)
                     ->get();
             $moreProducts = $this->formatProductCollection($moreProductsRaw);

             // 5. Fetch ALL Verified Active Factory Companies (so below section can display companies not shown above)
             $hasCompanyLogoCol = Schema::hasColumn('companies', 'logo');
             $compCols = ['id', 'user_id', 'name', 'photo', 'city', 'state', 'minordervalue'];
             if ($hasCompanyLogoCol) {
                 $compCols[] = 'logo';
             }
             if (Schema::hasColumn('companies', 'allow_purchase')) {
                 $compCols[] = 'allow_purchase';
             }
             $companiesRaw = Company::with('user:id,profilephoto')
                 ->whereIn("status", ["Active", "active", "1"])
                 ->whereNotNull('name')
                 ->where('name', '!=', '')
                 ->orderByDesc('id')
                 ->get($compCols);
             $compLookup = $companiesRaw->keyBy('id');
             $companies = [];
             foreach ($companiesRaw as $comp) {
                 $bestPath = $comp->preferredLogoOrPhotoPath();
                 $companies[] = [
                     'id' => $comp->id,
                     'name' => $comp->name,
                     'photo' => Helper::imageUrl($bestPath),
                     'logo' => $bestPath !== '' ? Helper::imageUrl($bestPath) : '',
                     'city' => $this->cleanLocationValue($comp->city) ?: 'India',
                     'state' => $this->cleanLocationValue($comp->state),
                     'minordervalue' => $comp->minordervalue ? (float)$comp->minordervalue : 0.0,
                     'is_purchasable' => $comp->isPurchaseAllowed(),
                 ];
             }

             foreach ($brands as $bIdx => $bItem) {
                 $bImg = trim((string) ($bItem['image'] ?? ''));
                 if ($bImg === '' || str_ends_with(strtolower($bImg), '/apni-factory-3.png')) {
                     $parentComp = $compLookup->get((int) ($bItem['company_id'] ?? 0));
                     if ($parentComp && $parentComp->preferredLogoOrPhotoPath() !== '') {
                         $brands[$bIdx]['image'] = Helper::imageUrl($parentComp->preferredLogoOrPhotoPath());
                     }
                 }
             }

             // 6. Fetch Categories and active 4th-tier Subcategories for sliders
             $allCategories = Category::whereIn("status", ["Active", "active", "1"])
                 ->orderBy("name")
                 ->get(['id', 'name', 'image', 'maincategory_id'])
                 ->map(function ($cat) use ($catProductImgMap) {
                     return [
                         'id' => $cat->id,
                         'scid' => 0,
                         'name' => $cat->name,
                         'image' => $cat->image,
                         'maincategory_id' => $cat->maincategory_id,
                         'product_images' => $this->pickRandomCategoryProductImages($catProductImgMap, (int) $cat->id, 0, (int) $cat->maincategory_id),
                     ];
                 })
                 ->values();

             $catMainMap = $allCategories->pluck('maincategory_id', 'id');
             $activeSubCats = SubCatgory::where(function($q) {
                     $q->whereIn("status", ["Active", "active", "1"])
                       ->orWhereNull("status");
                 })
                 ->orderBy("name")
                 ->get()
                 ->map(function ($sc) use ($catMainMap, $catProductImgMap) {
                     $parentCatId = (int)($sc->category_id ?: $sc->cid ?: 0);
                     $mainId = (int)($sc->maincategory_id ?: $sc->mid ?: ($catMainMap->get($parentCatId) ?? 0));
                     return [
                         'id' => $parentCatId,
                         'scid' => $sc->id,
                         'name' => $sc->name,
                         'image' => $sc->image ?: 'default.png',
                         'maincategory_id' => $mainId,
                         'product_images' => $this->pickRandomCategoryProductImages($catProductImgMap, $parentCatId, (int) $sc->id, $mainId),
                     ];
                 });

             $mergedCategories = $sortHomeSliderCategories($allCategories->concat($activeSubCats));
         }

        $rmn = [
            "slider" => $slider,
            "top_banners" => $topBanners,
            "mid_banners" => $midBanners,
            "maincategory" => $maincategory,
            "subcategories" => $mergedCategories,
            "advertisement" => $advertisement,
            "notification" => $cntnotification,
            "random_products" => $randomProducts,
            "brands" => $brands,
            "companies" => $companies,
            "category_carousels" => $categoryCarousels,
            "more_products" => $moreProducts,
            "app_update" => AppVersionService::getConfig(),
        ];
        return response()->json(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$rmn]);
     }

     private function buildCategoryProductImageMap(array $activeUserIds): array {
        if (empty($activeUserIds)) {
            return ['by_cat' => [], 'by_subcat' => [], 'by_maincat' => []];
        }

        $isValidImg = static fn ($val): bool => !empty($val)
            && !in_array(strtolower(trim((string) $val)), ['default.png', 'product/default.png', 'default.jpg', 'product/default.jpg', 'null'], true);

        $catToMainMap = Category::pluck('maincategory_id', 'id')->toArray();

        $rows = Product::whereIn("status", ["Active", "active", "1"])
            ->whereIn("user_id", $activeUserIds)
            ->orderByDesc('id')
            ->get(['id', 'category_id', 'subcategory_id', 'sid', 'maincategory_id', 'home_image', 'image']);

        $byCat = [];
        $bySubcat = [];
        $byMaincat = [];

        foreach ($rows as $row) {
            $rawImg = $isValidImg($row->home_image) ? $row->home_image : ($isValidImg($row->image) ? $row->image : null);
            if (!$rawImg) {
                continue;
            }
            $imgUrl = Helper::imageUrl($rawImg);
            $cid = (int) ($row->category_id ?? 0);
            $scid = (int) ($row->subcategory_id ?: $row->sid ?: 0);
            $mid = (int) (($cid > 0 && !empty($catToMainMap[$cid])) ? $catToMainMap[$cid] : ($row->maincategory_id ?? 0));

            if ($cid > 0) {
                $byCat[$cid][] = $imgUrl;
            }
            if ($scid > 0) {
                $bySubcat[$scid][] = $imgUrl;
            }
            if ($mid > 0) {
                $byMaincat[$mid][] = $imgUrl;
            }
        }

        foreach ($byCat as $k => $list) {
            $byCat[$k] = array_values(array_unique($list));
        }
        foreach ($bySubcat as $k => $list) {
            $bySubcat[$k] = array_values(array_unique($list));
        }
        foreach ($byMaincat as $k => $list) {
            $byMaincat[$k] = array_values(array_unique($list));
        }

        return [
            'by_cat'     => $byCat,
            'by_subcat'  => $bySubcat,
            'by_maincat' => $byMaincat,
        ];
     }

     private function pickRandomCategoryProductImages(array $map, int $cid, int $scid = 0, int $mid = 0, int $limit = 3): array {
        // Strict category-specific & subcategory-specific selection (never mix products across categories):
        // 0 products -> [] (frontend shows admin-uploaded default category image)
        // 1 product  -> 1 image
        // 2 products -> 2 images
        // 3+ products -> up to $limit (3) images
        if ($scid > 0) {
            $pool = $map['by_subcat'][$scid] ?? [];
        } elseif ($cid > 0) {
            $pool = $map['by_cat'][$cid] ?? [];
        } elseif ($mid > 0) {
            $pool = $map['by_maincat'][$mid] ?? [];
        } else {
            $pool = [];
        }

        if (empty($pool)) {
            return [];
        }

        $pool = array_values(array_unique($pool));
        if (count($pool) > $limit) {
            shuffle($pool);
            return array_slice($pool, 0, $limit);
        }

        return $pool;
     }

     private function buildPurchaseOrderScoreMap(): array {
        $empty = [
            'product'            => [],
            'cat'                => [],
            'subcat'             => [],
            'brand'              => [],
            'brand_name'         => [],
            'company_cat'        => [],
            'company_brand'      => [],
            'company_brand_name' => [],
        ];

        if (!Schema::hasTable('orderdetail') || !Schema::hasTable('products')) {
            return $empty;
        }

        try {
            $brandNameMap = Schema::hasTable('brands')
                ? Brand::pluck('name', 'id')->map(static fn ($n) => strtolower(trim((string) $n)))->toArray()
                : [];

            $query = DB::table('orderdetail')
                ->join('products', 'products.id', '=', 'orderdetail.product_id')
                ->select(
                    'orderdetail.order_id',
                    'orderdetail.orderno',
                    'orderdetail.product_id',
                    'orderdetail.attribute',
                    'products.category_id',
                    'products.subcategory_id',
                    'products.sid',
                    'products.brand_id',
                    'products.user_id'
                );

            if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'payment_status')) {
                $query->leftJoin('orders', 'orders.orderno', '=', 'orderdetail.orderno')
                    ->where(function ($q) {
                        $q->whereNull('orders.payment_status')
                          ->orWhereRaw("LOWER(orders.payment_status) NOT IN ('failed', 'cancelled', 'cancel', 'refunded')");
                    });
            }

            $rows = $query->get();

            $buckets = [
                'product'            => [],
                'cat'                => [],
                'subcat'             => [],
                'brand'              => [],
                'brand_name'         => [],
                'company_cat'        => [],
                'company_brand'      => [],
                'company_brand_name' => [],
            ];

            $addMetric = static function (string $group, $key, string $orderKey, int $qty) use (&$buckets): void {
                if ($key === '' || $key === 0 || $key === '0') {
                    return;
                }
                if (!isset($buckets[$group][$key])) {
                    $buckets[$group][$key] = ['orders' => [], 'qty' => 0];
                }
                $buckets[$group][$key]['orders'][$orderKey] = true;
                $buckets[$group][$key]['qty'] += $qty;
            };

            foreach ($rows as $row) {
                $qtySum = 0;
                if (!empty($row->attribute)) {
                    $decoded = is_string($row->attribute) ? json_decode($row->attribute, true) : $row->attribute;
                    if (is_array($decoded)) {
                        if (isset($decoded['qty']) || isset($decoded['quantity'])) {
                            $qtySum += max(1, (int) ($decoded['qty'] ?? $decoded['quantity'] ?? 1));
                        } else {
                            foreach ($decoded as $attrItem) {
                                if (is_array($attrItem)) {
                                    $qtySum += max(1, (int) ($attrItem['qty'] ?? $attrItem['quantity'] ?? 1));
                                }
                            }
                        }
                    }
                }
                $qty = max(1, $qtySum);

                $orderKey = !empty($row->orderno)
                    ? ('no:' . (string) $row->orderno)
                    : ('id:' . (int) ($row->order_id ?? 0));

                $pid = (int) ($row->product_id ?? 0);
                $cid = (int) ($row->category_id ?? 0);
                $scid = (int) ($row->subcategory_id ?: $row->sid ?: 0);
                $bid = (int) ($row->brand_id ?? 0);
                $uid = (int) ($row->user_id ?? 0);
                $bName = $bid > 0 ? ($brandNameMap[$bid] ?? '') : '';

                $addMetric('product', $pid, $orderKey, $qty);
                $addMetric('cat', $cid, $orderKey, $qty);
                if ($scid > 0) {
                    $addMetric('subcat', $scid, $orderKey, $qty);
                }
                $addMetric('brand', $bid, $orderKey, $qty);
                if ($bName !== '') {
                    $addMetric('brand_name', $bName, $orderKey, $qty);
                }
                if ($uid > 0 && $cid > 0) {
                    $addMetric('company_cat', $uid . ':' . $cid, $orderKey, $qty);
                }
                if ($uid > 0 && $bid > 0) {
                    $addMetric('company_brand', $uid . ':' . $bid, $orderKey, $qty);
                }
                if ($uid > 0 && $bName !== '') {
                    $addMetric('company_brand_name', $uid . '|' . $bName, $orderKey, $qty);
                }
            }

            $out = $empty;
            foreach ($buckets as $group => $entries) {
                foreach ($entries as $key => $stat) {
                    // Prioritize maximum unique orders first, tie-break by total purchased quantity
                    $out[$group][$key] = (count($stat['orders']) * 1000000) + (int) $stat['qty'];
                }
            }
            return $out;
        } catch (\Throwable $e) {
            return $empty;
        }
     }

     private function cleanLocationValue($value): string {
        $trimmed = trim((string)($value ?? ''));
        if ($trimmed === '' || in_array(strtoupper($trimmed), ['NA', 'N/A', 'NULL', 'NONE', '-'], true)) {
            return '';
        }
        return $trimmed;
     }

     private function resolveCompaniesByUserId(array $userIds): array {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($cleanIds)) {
            return [];
        }
        $cols = ['id', 'user_id', 'name', 'photo', 'city', 'state', 'minordervalue'];
        if (Schema::hasColumn('companies', 'logo')) {
            $cols[] = 'logo';
        }
        if (Schema::hasColumn('companies', 'allow_purchase')) {
            $cols[] = 'allow_purchase';
        }
        $companies = Company::with('user:id,profilephoto')->active()->whereIn('user_id', $cleanIds)
            ->orderByDesc('id')
            ->get($cols);
        $map = [];
        foreach ($companies as $comp) {
            $uid = (int)$comp->user_id;
            if (!isset($map[$uid])) {
                $map[$uid] = $comp;
            }
        }
        return $map;
     }

     private function formatProductCollection($collection) {
        if ($collection->isEmpty()) return [];
        $prodIds = $collection->pluck('id')->toArray();
        $userIds = $collection->pluck('user_id')->filter()->unique()->toArray();
        $companiesByUserId = $this->resolveCompaniesByUserId($userIds);

        $hasVariantCols = Schema::hasColumn('product_attributes', 'variant_label');
        $attrSelect = [
            'product_attributes.id as attribute_id',
            'product_attributes.product_id',
            'product_attributes.color',
            'product_attributes.pack_litres',
            'product_attributes.quantity as raw_quantity',
            'box_packings.name as pack_size',
            'box_packings.pcs as pack_pcs',
            'shade_cards.name as shade_name',
            'shade_cards.hexcode as hexcode',
            'shade_cards.image as hexcode_image',
            DB::raw('CAST(product_attributes.price AS DECIMAL(12,2)) as numeric_price'),
            DB::raw('CAST(product_attributes.oldprice AS DECIMAL(12,2)) as numeric_oldprice'),
        ];
        if ($hasVariantCols) {
            $attrSelect[] = 'product_attributes.variant_label';
            $attrSelect[] = 'product_attributes.size_inch';
            $attrSelect[] = 'product_attributes.size_mm';
            $attrSelect[] = 'product_attributes.pcs_per_box';
            $attrSelect[] = 'product_attributes.variant_spec';
            $attrSelect[] = 'product_attributes.item_code';
        }

        $rawAttrs = DB::table('product_attributes')
            ->leftJoin('box_packings', function($join) {
                $join->on('box_packings.id', '=', DB::raw('CAST(product_attributes.quantity AS UNSIGNED)'));
            })
            ->leftJoin('shade_cards', function($join) {
                $join->on('shade_cards.id', '=', DB::raw('CAST(product_attributes.color AS UNSIGNED)'));
            })
            ->select($attrSelect)
            ->whereIn('product_attributes.product_id', $prodIds)
            ->where(function($q) {
                $q->whereNull('product_attributes.status')
                  ->orWhereIn('product_attributes.status', ['active', 'Active', '1']);
            })
            ->whereRaw('CAST(product_attributes.price AS DECIMAL(12,2)) > 0')
            ->orderBy('numeric_price', 'asc')
            ->get();

        $lowestAttrsByProduct = [];
        $attrsGroupedByProduct = [];
        foreach ($rawAttrs as $attrRow) {
            $pid = (int)$attrRow->product_id;
            if (!isset($lowestAttrsByProduct[$pid])) {
                $lowestAttrsByProduct[$pid] = $attrRow;
            }
            $attrsGroupedByProduct[$pid][] = $attrRow;
        }

        $out = [];
        foreach ($collection as $p) {
            $catTypeCache = [];
            $catalogueType = null;
            $typeCacheKey = (int)($p->maincategory_id ?? 0) . ':' . (int)($p->category_id ?? 0) . ':' . (string)($p->catalogue_type ?? '');
            $catalogueType = $catTypeCache[$typeCacheKey] ?? \App\Services\CategoryTemplateService::resolveCatalogueType(
                (int)($p->maincategory_id ?? 0),
                (int)($p->category_id ?? 0),
                null,
                null,
                $p->catalogue_type ?? null
            );
            $templateCfg = \App\Services\CategoryTemplateService::getTemplateConfig($catalogueType);

            $attr = isset($lowestAttrsByProduct[$p->id]) ? $lowestAttrsByProduct[$p->id] : null;
            $price = $attr ? (float)$attr->numeric_price : 0.0;
            if ($price <= 0 && $p->price) {
                $price = (float)$p->price;
            }
            $oldPrice = ($attr && $attr->numeric_oldprice > 0) ? (float)$attr->numeric_oldprice : ($price > 0 ? round($price * 1.25, 2) : 0.0);
            $colorId = $attr && $attr->color ? (string)$attr->color : '0';
            $packSize = $attr && !empty($attr->variant_label)
                ? Helper::formatSizeInchMm((string)$attr->variant_label)
                : ($attr && $attr->pack_size ? Helper::formatSizeInchMm((string)$attr->pack_size) : '');
            if ($packSize === '' && $attr && !empty($attr->pack_litres)) {
                $packSize = rtrim(rtrim((string)$attr->pack_litres, '0'), '.') . ' Ltr';
            }
            $packPcs = ($attr && !empty($attr->pcs_per_box) && (int)$attr->pcs_per_box > 0)
                ? (int)$attr->pcs_per_box
                : (($attr && isset($attr->pack_pcs) && (int)$attr->pack_pcs > 0) ? (int)$attr->pack_pcs : 0);

            $variants = [];
            $seenSizes = [];
            foreach (($attrsGroupedByProduct[$p->id] ?? []) as $row) {
                $rowColor = $row->color ? (string)$row->color : '0';
                if ($colorId !== '0' && $rowColor !== $colorId) {
                    continue;
                }
                $label = Helper::formatSizeInchMm(trim((string)($row->variant_label ?? $row->pack_size ?? '')));
                if ($label === '' && !empty($row->pack_litres)) {
                    $label = rtrim(rtrim((string)$row->pack_litres, '0'), '.') . ' Ltr';
                }
                if ($label === '') {
                    $label = 'Standard Pack';
                }
                $rowPcs = (!empty($row->pcs_per_box) && (int)$row->pcs_per_box > 0)
                    ? (int)$row->pcs_per_box
                    : ((isset($row->pack_pcs) && (int)$row->pack_pcs > 0) ? (int)$row->pack_pcs : 0);
                $sizeKey = $label . '|' . $rowPcs;
                if (isset($seenSizes[$sizeKey])) {
                    continue;
                }
                $seenSizes[$sizeKey] = true;
                $variants[] = [
                    'attribute_id' => (int)$row->attribute_id,
                    'pack_size' => $label,
                    'pack_pcs' => $rowPcs,
                    'size_inch' => $row->size_inch ?? null,
                    'size_mm' => $row->size_mm ?? null,
                    'variant_spec' => $row->variant_spec ?? null,
                    'item_code' => $row->item_code ?? null,
                    'price' => (float)$row->numeric_price,
                    'oldprice' => (float)($row->numeric_oldprice > 0 ? $row->numeric_oldprice : round((float)$row->numeric_price * 1.25, 2)),
                ];
            }
            usort($variants, static function (array $a, array $b): int {
                return Helper::comparePackSize($a['pack_size'] ?? '', $a['pack_pcs'] ?? 0, $b['pack_size'] ?? '', $b['pack_pcs'] ?? 0, false);
            });

            $comp = isset($companiesByUserId[(int)$p->user_id]) ? $companiesByUserId[(int)$p->user_id] : null;

            $isValidImg = static fn ($val): bool => !empty($val) && !in_array(strtolower(trim((string)$val)), ['default.png', 'product/default.png', 'default.jpg', 'product/default.jpg', 'null'], true);
            $displayImg = $isValidImg($p->home_image) ? $p->home_image : ($isValidImg($p->image) ? $p->image : null);
            if (!$displayImg && !empty($p->multipleimages)) {
                $decodedImgs = is_string($p->multipleimages) ? json_decode($p->multipleimages, true) : $p->multipleimages;
                if (is_array($decodedImgs)) {
                    foreach ($decodedImgs as $gi) {
                        if ($isValidImg($gi)) {
                            $displayImg = $gi;
                            break;
                        }
                    }
                }
            }
            $displayImg = $displayImg ?: $p->image;

            $out[] = [
                'id' => $p->id,
                'name' => $p->name,
                'image' => Helper::imageUrl($displayImg),
                'home_image' => Helper::imageUrl($displayImg),
                'category_id' => $p->category_id ?: 0,
                'category_name' => Helper::getcatname($p->category_id),
                'brand_id' => $p->brand_id ?: 0,
                'brand_name' => Helper::getbrandname($p->brand_id),
                'company_id' => $comp ? (int)$comp->id : 0,
                'company_name' => $comp ? (string)$comp->name : '',
                'company_city' => $comp ? ($this->cleanLocationValue($comp->city) ?: 'India') : 'India',
                'company_state' => $comp ? $this->cleanLocationValue($comp->state) : '',
                'company_photo' => ($comp && $comp->preferredLogoOrPhotoPath() !== '') ? Helper::imageUrl($comp->preferredLogoOrPhotoPath()) : asset('img/Apni-Factory-3.png'),
                'is_purchasable' => $comp ? $comp->isPurchaseAllowed() : true,
                'price' => $price,
                'oldprice' => $oldPrice,
                'color_id' => $colorId,
                'color' => $attr && $attr->shade_name ? (string)$attr->shade_name : '',
                'hexcode' => $attr && $attr->hexcode ? (string)$attr->hexcode : '',
                'hexcode_image' => ($attr && empty($attr->hexcode) && !empty($attr->hexcode_image)) ? Helper::imageUrl($attr->hexcode_image) : '',
                'pack_size' => $packSize,
                'pack_pcs' => $packPcs,
                'catalogue_type' => $catalogueType,
                'supports_shades' => (bool)($templateCfg['supports_shades'] ?? true),
                'spec_items' => \App\Services\CategoryTemplateService::formatSpecItemsForDisplay($catalogueType, $p->category_specifications ?? null),
                'attribute_id' => $attr ? (int)$attr->attribute_id : 0,
                'attributes' => $variants,
            ];
        }
        return $out;
     }

     public function randomproducts(Request $request){
        $limit = (int)($request->get('limit') ?: 10);
        $page = (int)($request->get('page') ?: 1);
        $exclude = $request->get('exclude');
        $excludeIds = is_array($exclude) ? $exclude : (is_string($exclude) && strlen($exclude) > 0 ? explode(',', $exclude) : []);
        $activeUserIds = Company::activeUserIds();

        $query = empty($activeUserIds)
            ? Product::whereRaw('1 = 0')
            : Product::whereIn("status", ["Active", "active", "1"])
                ->whereIn("user_id", $activeUserIds)
                ->where(function($q) {
                    $q->whereNull('show_on_home')->orWhere('show_on_home', 1);
                });
        if (!empty($excludeIds)) {
            $query->whereNotIn('id', $excludeIds);
        }

        $productsRaw = $query->paginate($limit, ['*'], 'page', $page);
        $products = $this->formatProductCollection(collect($productsRaw->items()));

        return response()->json([
            "status" => true,
            "code" => 100,
            "msg" => "Successfully Show",
            "has_more" => $productsRaw->hasMorePages(),
            "total" => $productsRaw->total(),
            "current_page" => $productsRaw->currentPage(),
            "data" => $products
        ]);
     }
     public function secondscreen_category_company(Request $request){
         $rmn['category']=$rmn['company']=$rmn['advertisement']=array();
         $activeUserIds = Company::activeUserIds();
         $catProductImgMap = $this->buildCategoryProductImageMap($activeUserIds);
         $purchaseMetrics = $this->buildPurchaseOrderScoreMap();
         $category  = Category::whereIn("status", ["Active", "active", "1"])->where("maincategory_id",$request->get('mid'))->orderby("sequence","asc")->get();
          foreach($category as $cat){
              $ct['name']=$cat->name;
              $ct['image']=$cat->image;
              $ct['cid']=$cat->id;
              $ct['sequence']=(int)($cat->sequence ?? 999999);
              $ct['product_images'] = $this->pickRandomCategoryProductImages($catProductImgMap, (int) $cat->id, 0, (int) $request->get('mid'));
              array_push($rmn['category'],$ct);
          }
          usort($rmn['category'], static function (array $a, array $b) use ($purchaseMetrics): int {
              $scoreA = (int) ($purchaseMetrics['cat'][(int) ($a['cid'] ?? 0)] ?? 0);
              $scoreB = (int) ($purchaseMetrics['cat'][(int) ($b['cid'] ?? 0)] ?? 0);
              if ($scoreA !== $scoreB) {
                  return $scoreB <=> $scoreA;
              }
              $tierA = min(3, count($a['product_images'] ?? []));
              $tierB = min(3, count($b['product_images'] ?? []));
              if ($tierA !== $tierB) {
                  return $tierB <=> $tierA;
              }
              $seqA = (int) ($a['sequence'] ?? 999999);
              $seqB = (int) ($b['sequence'] ?? 999999);
              if ($seqA !== $seqB) {
                  return $seqA <=> $seqB;
              }
              return strcmp(strtolower((string) ($a['name'] ?? '')), strtolower((string) ($b['name'] ?? '')));
          });
          $catIds = $category->pluck('id')->toArray();
          $subcategories = SubCatgory::whereIn("status", ["Active", "active", "1"])
              ->where(function($q) use ($catIds, $request) {
                  $q->whereIn("cid", $catIds)
                    ->orWhereIn("category_id", $catIds)
                    ->orWhere("mid", $request->get('mid'))
                    ->orWhere("maincategory_id", $request->get('mid'));
              })
              ->orderBy("name")
              ->get();
          $rmn['subcategory'] = [];
          foreach ($subcategories as $sc) {
              $parentCid = (int)($sc->cid ?: $sc->category_id ?: 0);
              $mainId = (int)($sc->mid ?: $sc->maincategory_id ?: 0);
              $rmn['subcategory'][] = [
                  'name' => $sc->name,
                  'image' => $sc->image ?: 'default.png',
                  'cid' => $parentCid,
                  'scid' => (int)$sc->id,
                  'mid' => $mainId,
                  'product_images' => $this->pickRandomCategoryProductImages($catProductImgMap, $parentCid, (int) $sc->id, $mainId),
              ];
          }
          usort($rmn['subcategory'], static function (array $a, array $b) use ($purchaseMetrics): int {
              $scoreA = (int) ($purchaseMetrics['subcat'][(int) ($a['scid'] ?? 0)] ?? 0);
              $scoreB = (int) ($purchaseMetrics['subcat'][(int) ($b['scid'] ?? 0)] ?? 0);
              if ($scoreA !== $scoreB) {
                  return $scoreB <=> $scoreA;
              }
              $tierA = min(3, count($a['product_images'] ?? []));
              $tierB = min(3, count($b['product_images'] ?? []));
              if ($tierA !== $tierB) {
                  return $tierB <=> $tierA;
              }
              return strcmp(strtolower((string) ($a['name'] ?? '')), strtolower((string) ($b['name'] ?? '')));
          });
          $company = Company::with('user:id,profilephoto')->whereIn("status", ["Active", "active", "1"])->where("maincategory_id",$request->get('mid'))->orderby("id","desc")->get();
          foreach($company as $cmp){
              $cm['name']=$cmp->name;
              $cm['image']=$cmp->preferredLogoOrPhotoPath();
              $cm['cmpid']=$cmp->id;  
              $userid = Company::where("id",$cmp->id)->first();
              $count = $userid ? Product::where('user_id', $userid->user_id)->distinct()->count('category_id') : 0;
              $cm['count']=$count;
              $cm['city']=$cmp->city;
              array_push($rmn['company'],$cm);
          }
           $sliderPluck = Advertisement::whereIn("status", ["Active", "active", "1"])->where("screen","CategoryScreen")->where(function($q){$q->whereNull("enddate")->orWhere("enddate",">=",date("Y-m-d"));})->orderby("sequence","asc")->pluck('file');
           $rmn['slider'] = array_values($sliderPluck->toArray());
           $adPluck = Slider::whereIn("status", ["Active", "active", "1"])->where(function($q){$q->whereNull("enddate")->orWhere("enddate",">=",date("Y-m-d"));})->where("screen","CategoryScreen")->orderby("id","desc")->pluck('image');
           $rmn['advertisement'] = array_values($adPluck->toArray());
           return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$rmn]);
     }
     private function resolveScopedUserId(int $cmpid, int $bid): int
     {
          if ($cmpid > 0) {
              return (int) (Company::active()->where("id", $cmpid)->value('user_id') ?: 0);
          }
          if ($bid > 0) {
              $brand = Brand::find($bid);
              if (!$brand) {
                  return 0;
              }
              if (!empty($brand->company_id)) {
                  return (int) (Company::active()->where("id", $brand->company_id)->value('user_id') ?: 0);
              }
              if (!empty($brand->user_id)) {
                  return (int) (Company::active()->where("user_id", $brand->user_id)->value('user_id') ?: 0);
              }
          }
          return 0;
     }
     public function brandlist_bycompanyid(Request $request){
        $cmpid = (int)$request->get('cmpid', 0);
        $cid = (int)$request->get('cid', 0);
        $comp = Company::with('user:id,profilephoto')->active()->where("id", $cmpid)->first();
        if (!$comp) {
            return json_encode([
                "status" => true,
                "code"   => 100,
                "msg"    => "Company is currently inactive or unavailable",
                "data"   => [
                    "Brand"       => [],
                    "all_brands"  => [],
                    "categories"  => [],
                    "products"    => [],
                    "bannerimage" => "",
                    "companyname" => "",
                    "cmpid"       => $cmpid,
                    "company"     => null,
                ],
            ]);
        }
        $companyUserId = (int) $comp->user_id;

        $baseQuery = Brand::whereIn("status", ["Active", "active", "1"])->where("company_id", $cmpid);
        $allBrandsRaw = (clone $baseQuery)->get();

        if ($cid > 0) {
            $rmnBrand = (clone $baseQuery)->where("category_id", $cid)->get();
            if ($rmnBrand->isEmpty() && $companyUserId > 0) {
                $brandIdsInCat = Product::whereIn("status", ["Active", "active", "1"])
                    ->where("user_id", $companyUserId)
                    ->where("category_id", $cid)
                    ->distinct()
                    ->pluck('brand_id');
                if ($brandIdsInCat->isNotEmpty()) {
                    $rmnBrand = (clone $baseQuery)->whereIn("id", $brandIdsInCat)->get();
                }
            }
            if ($rmnBrand->isEmpty()) {
                $rmnBrand = $allBrandsRaw;
            }
        } else {
            $rmnBrand = $allBrandsRaw;
        }

        // Hydrate full single-company storefront: all company brands, categories, and products
        $companyProductsRaw = $companyUserId > 0
            ? Product::whereIn("status", ["Active", "active", "1"])
                ->where("user_id", $companyUserId)
                ->orderByDesc('id')
                ->get()
            : collect();
        $companyProducts = $this->formatProductCollection($companyProductsRaw);

        $companyCatIds = $companyProductsRaw->pluck('category_id')
            ->merge($allBrandsRaw->pluck('category_id'))
            ->filter()
            ->unique()
            ->values()
            ->toArray();
        $purchaseMetrics = $this->buildPurchaseOrderScoreMap();
        $companyCatImgMap = $companyUserId > 0
            ? $this->buildCategoryProductImageMap([$companyUserId])
            : ['by_cat' => [], 'by_subcat' => [], 'by_maincat' => []];
        $companyCategories = empty($companyCatIds)
            ? []
            : Category::whereIn('id', $companyCatIds)
                ->whereIn("status", ["Active", "active", "1"])
                ->orderBy('name')
                ->get(['id', 'name', 'image', 'maincategory_id'])
                ->map(function ($cat) use ($companyCatImgMap) {
                    // Strict company + category isolation: only products belonging to this company AND this category
                    $imgs = $this->pickRandomCategoryProductImages($companyCatImgMap, (int) $cat->id, 0, 0);
                    return [
                        'id'              => $cat->id,
                        'name'            => $cat->name,
                        'image'           => $cat->image,
                        'maincategory_id' => $cat->maincategory_id,
                        'product_images'  => $imgs,
                    ];
                })
                ->sort(static function (array $a, array $b) use ($purchaseMetrics, $companyUserId): int {
                    $cidA = (int) ($a['id'] ?? 0);
                    $cidB = (int) ($b['id'] ?? 0);
                    $compScoreA = $companyUserId > 0 ? (int) ($purchaseMetrics['company_cat'][$companyUserId . ':' . $cidA] ?? 0) : 0;
                    $compScoreB = $companyUserId > 0 ? (int) ($purchaseMetrics['company_cat'][$companyUserId . ':' . $cidB] ?? 0) : 0;
                    if ($compScoreA !== $compScoreB) {
                        return $compScoreB <=> $compScoreA;
                    }
                    $catScoreA = (int) ($purchaseMetrics['cat'][$cidA] ?? 0);
                    $catScoreB = (int) ($purchaseMetrics['cat'][$cidB] ?? 0);
                    if ($catScoreA !== $catScoreB) {
                        return $catScoreB <=> $catScoreA;
                    }
                    $tierA = min(3, count($a['product_images'] ?? []));
                    $tierB = min(3, count($b['product_images'] ?? []));
                    if ($tierA !== $tierB) {
                        return $tierB <=> $tierA;
                    }
                    return strcmp(strtolower((string) ($a['name'] ?? '')), strtolower((string) ($b['name'] ?? '')));
                })
                ->values()
                ->toArray();

        $attachCategoryIds = static function ($brandsCollection) use ($allBrandsRaw, $purchaseMetrics, $companyUserId) {
            $catsByName = [];
            foreach ($allBrandsRaw as $rb) {
                $key = strtolower(trim((string) ($rb->name ?? '')));
                if ($key === '') {
                    continue;
                }
                if (!isset($catsByName[$key])) {
                    $catsByName[$key] = [];
                }
                if (!empty($rb->category_id)) {
                    $catsByName[$key][] = (int) $rb->category_id;
                }
            }
            return collect($brandsCollection)
                ->unique(fn ($b) => strtolower(trim((string) ($b->name ?? ''))))
                ->sort(static function ($a, $b) use ($purchaseMetrics, $companyUserId): int {
                    $keyA = strtolower(trim((string) ($a->name ?? '')));
                    $keyB = strtolower(trim((string) ($b->name ?? '')));
                    $compScoreA = $companyUserId > 0 ? (int) ($purchaseMetrics['company_brand_name'][$companyUserId . '|' . $keyA] ?? 0) : 0;
                    $compScoreB = $companyUserId > 0 ? (int) ($purchaseMetrics['company_brand_name'][$companyUserId . '|' . $keyB] ?? 0) : 0;
                    if ($compScoreA !== $compScoreB) {
                        return $compScoreB <=> $compScoreA;
                    }
                    $globalA = (int) ($purchaseMetrics['brand_name'][$keyA] ?? 0);
                    $globalB = (int) ($purchaseMetrics['brand_name'][$keyB] ?? 0);
                    if ($globalA !== $globalB) {
                        return $globalB <=> $globalA;
                    }
                    return strcmp($keyA, $keyB);
                })
                ->values()
                ->map(function ($b) use ($catsByName) {
                    $arr = is_array($b) ? $b : $b->toArray();
                    $key = strtolower(trim((string) ($arr['name'] ?? '')));
                    $arr['category_ids'] = array_values(array_unique($catsByName[$key] ?? (!empty($arr['category_id']) ? [(int) $arr['category_id']] : [])));
                    return $arr;
                })
                ->toArray();
        };

        $rmn['Brand'] = $attachCategoryIds($rmnBrand);
        $rmn['all_brands'] = $attachCategoryIds($allBrandsRaw);
        $rmn['categories'] = $companyCategories;
        $rmn['products'] = $companyProducts;
        $rmn['bannerimage'] = empty($comp) ? '' : ($comp->photo ?: $comp->preferredLogoOrPhotoPath());
        $rmn['companyname'] = Helper::getcompanyname($cmpid);
        $rmn['cmpid'] = $cmpid;
        $rmn['is_purchasable'] = empty($comp) ? true : $comp->isPurchaseAllowed();
        $rmn['company'] = empty($comp) ? null : [
            'id' => (int)$comp->id,
            'name' => (string)$comp->name,
            'photo' => $comp->preferredLogoOrPhotoPath(),
            'logo' => $comp->preferredLogoOrPhotoPath(),
            'city' => (string)($comp->city ?: 'India'),
            'state' => (string)($comp->state ?: ''),
            'minordervalue' => $comp->minordervalue ? (float)$comp->minordervalue : 0.0,
            'is_purchasable' => $comp->isPurchaseAllowed(),
        ];
        return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$rmn]);
     }
     public function companylist_bycategoryid(Request $request){
         $cid = (int)$request->get('cid', 0);
         $scid = (int)$request->get('scid', 0);
         $activeUserIds = Company::activeUserIds();
         $prodQuery = empty($activeUserIds)
             ? Product::whereRaw('1 = 0')
             : Product::select('user_id')->whereIn("status", ["Active", "active", "1"])->whereIn("user_id", $activeUserIds);
         if ($scid > 0) {
             $hasSubcatProds = (clone $prodQuery)->where(function ($q) use ($scid) {
                 $q->where("subcategory_id", $scid)->orWhere("sid", $scid);
             })->exists();
             if ($hasSubcatProds) {
                 $prodQuery->where(function ($q) use ($scid) {
                     $q->where("subcategory_id", $scid)->orWhere("sid", $scid);
                 });
             } elseif ($cid > 0) {
                 $prodQuery->where("category_id", $cid);
             }
         } elseif ($cid > 0) {
             $prodQuery->where("category_id", $cid);
         }
         $sellerid = $prodQuery->groupby('user_id')->get('user_id');
         $prid = [];
         foreach ($sellerid as $seller) {
             $prid[] = $seller->user_id;
         }
         $rmn['company'] = empty($prid)
             ? []
             : Company::with('user:id,profilephoto')->whereIn("status", ["Active", "active", "1"])->whereIn("user_id", $prid)->orderby("id","desc")->get()->map(static function (Company $cmp) {
                 $bestPath = $cmp->preferredLogoOrPhotoPath();
                 if ($bestPath !== '') {
                     $cmp->setAttribute('photo', $bestPath);
                     $cmp->setAttribute('logo', $bestPath);
                 }
                 return $cmp;
             })->values();
         $sliderPluck = Advertisement::whereIn("status", ["Active", "active", "1"])->where("screen","CompanyScreen")->where(function($q){$q->whereNull("enddate")->orWhere("enddate",">=",date("Y-m-d"));})->orderby("sequence","asc")->pluck('file');
         $rmn['slider'] = array_values($sliderPluck->toArray());
         $adPluck = Slider::whereIn("status", ["Active", "active", "1"])->where(function($q){$q->whereNull("enddate")->orWhere("enddate",">=",date("Y-m-d"));})->where("screen","CompanyScreen")->orderby("id","desc")->pluck('image');
         $rmn['advertisement'] = array_values($adPluck->toArray());
         $rmn['categoryname'] = $scid > 0
             ? (SubCatgory::where('id', $scid)->value('name') ?: Helper::getcatname($cid))
             : Helper::getcatname($cid);
         return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$rmn]);
     }
     private function hydrateCategoryProducts($productlist, string $catName = ''): array
     {
          if ($productlist->isEmpty()) {
              return [];
          }
          $pids = $productlist->pluck('id')->toArray();
          $prodUserIds = $productlist->pluck('user_id')->filter()->unique()->toArray();
          $companiesByUserId = $this->resolveCompaniesByUserId($prodUserIds);
          $prodBrandIds = $productlist->pluck('brand_id')->filter()->unique()->values()->toArray();
          $brandsById = empty($prodBrandIds)
              ? collect()
              : Brand::whereIn('id', $prodBrandIds)->get(['id', 'name', 'image'])->keyBy('id');
          $hasVarCols = Schema::hasColumn('product_attributes', 'variant_label');
          $hydrateCols = ['id', 'product_id', 'color', 'quantity', 'pack_litres', 'price', 'oldprice'];
          if ($hasVarCols) {
              $hydrateCols = array_merge($hydrateCols, ['variant_label', 'size_inch', 'size_mm', 'pcs_per_box', 'variant_spec', 'item_code']);
          }
          $rawAttrs = DB::table('product_attributes')
              ->select($hydrateCols)
              ->whereIn('product_id', $pids)
              ->where(function($q) {
                  $q->whereNull('status')->orWhereIn('status', ['active', 'Active', '1']);
              })
              ->whereRaw('CAST(price AS DECIMAL(12,2)) > 0')
              ->orderByRaw('CAST(price AS DECIMAL(12,2)) ASC')
              ->get();

          $colorIds = $rawAttrs->pluck('color')->unique()->filter()->values()->toArray();
          $shadeCards = ShadeCard::whereIn('id', $colorIds)->get()->keyBy('id');
          $boxPackRows = BoxPacking::get(['id', 'name', 'pcs'])->keyBy(static fn ($bp) => (string)$bp->id);
          $attrsByProduct = $rawAttrs->groupBy('product_id');

          $resolveSizeLabel = static function ($pat) use ($boxPackRows): string {
              if (!empty($pat->variant_label)) {
                  return Helper::formatSizeInchMm(trim((string)$pat->variant_label));
              }
              $qtyVal = trim((string)($pat->quantity ?? ''));
              if ($qtyVal !== '' && $boxPackRows->has($qtyVal)) {
                  return Helper::formatSizeInchMm(trim((string)$boxPackRows->get($qtyVal)->name));
              }
              if (!empty($pat->pack_litres)) {
                  $litres = trim((string)$pat->pack_litres);
                  return is_numeric($litres) ? (rtrim(rtrim($litres, '0'), '.') . ' Ltr') : $litres;
              }
              return Helper::formatSizeInchMm($qtyVal);
          };

          $resolveSizePcs = static function ($pat) use ($boxPackRows): int {
              if (!empty($pat->pcs_per_box) && (int)$pat->pcs_per_box > 0) {
                  return (int)$pat->pcs_per_box;
              }
              $qtyVal = trim((string)($pat->quantity ?? ''));
              if ($qtyVal !== '' && $boxPackRows->has($qtyVal)) {
                  return max(0, (int)($boxPackRows->get($qtyVal)->pcs ?? 0));
              }
              return 0;
          };

          $items = [];
          foreach ($productlist as $prod) {
              $prodAttrs = $attrsByProduct->get($prod->id, collect());
              $resolvedCatName = $catName ?: Helper::getcatname($prod->category_id);
              $prodCatType = \App\Services\CategoryTemplateService::resolveCatalogueType(
                  (int)($prod->maincategory_id ?? 0),
                  (int)($prod->category_id ?? 0),
                  null,
                  $resolvedCatName,
                  $prod->catalogue_type ?? null
              );
              $prodTemplateCfg = \App\Services\CategoryTemplateService::getTemplateConfig($prodCatType);
              $prodComp = $companiesByUserId[(int)($prod->user_id ?? 0)] ?? null;
              $isProdPurchasable = $prodComp ? $prodComp->isPurchaseAllowed() : true;
              $prodBrand = !empty($prod->brand_id) ? $brandsById->get((int)$prod->brand_id) : null;
              $prodBrandName = $prodBrand ? trim((string)($prodBrand->name ?? '')) : '';
              $rawBrandImg = $prodBrand ? trim((string)($prodBrand->image ?? '')) : '';
              $resolvedBrandImg = ($rawBrandImg !== '' && !in_array(strtolower(basename($rawBrandImg)), ['default.png', 'default.jpg'], true))
                  ? Helper::imageUrl($rawBrandImg)
                  : (($prodComp && $prodComp->preferredLogoOrPhotoPath() !== '') ? Helper::imageUrl($prodComp->preferredLogoOrPhotoPath()) : '');
              if ($prodAttrs->isEmpty()) {
                  $items[] = [
                      'name' => $prod->name,
                      'image' => $prod->image,
                      'price' => (float)($prod->price ?: 0),
                      'cid' => $prod->category_id,
                      'categoryname' => $resolvedCatName,
                      'catalogue_type' => $prodCatType,
                      'supports_shades' => (bool)($prodTemplateCfg['supports_shades'] ?? true),
                      'spec_items' => \App\Services\CategoryTemplateService::formatSpecItemsForDisplay($prodCatType, $prod->category_specifications ?? null),
                      'pid' => $prod->id,
                      'brand_id' => (int)($prod->brand_id ?? 0),
                      'brand_name' => $prodBrandName,
                      'brand_image' => $resolvedBrandImg,
                      'color' => '',
                      'hexcode' => '',
                      'hexcode_image' => '',
                      'colorid' => '0',
                      'attribute_id' => 0,
                      'pack_size' => '',
                      'pack_pcs' => 0,
                      'is_purchasable' => $isProdPurchasable,
                      'attributes' => [],
                  ];
              } else {
                  $byColor = $prodAttrs->groupBy(static fn ($a) => (string)($a->color ?: '0'));
                  foreach ($byColor as $colorKey => $colorGroup) {
                      $primaryAttr = $colorGroup->first();
                      $sc = $shadeCards->get($primaryAttr->color);
                      $colorName = $sc ? $sc->name : '';
                      $hexcode = $sc ? $sc->hexcode : '';
                      $sizes = [];
                      foreach ($colorGroup as $pat) {
                          $sizes[] = [
                              'attribute_id' => (int)$pat->id,
                              'pack_size' => $resolveSizeLabel($pat),
                              'pack_pcs' => $resolveSizePcs($pat),
                              'size_inch' => $pat->size_inch ?? null,
                              'size_mm' => $pat->size_mm ?? null,
                              'variant_spec' => $pat->variant_spec ?? null,
                              'item_code' => $pat->item_code ?? null,
                              'price' => (float)$pat->price,
                              'oldprice' => (float)($pat->oldprice ?? 0),
                          ];
                      }
                      usort($sizes, static function (array $a, array $b): int {
                          return Helper::comparePackSize($a['pack_size'] ?? '', $a['pack_pcs'] ?? 0, $b['pack_size'] ?? '', $b['pack_pcs'] ?? 0, false);
                      });
                      $items[] = [
                          'name' => $prod->name,
                          'image' => $prod->image,
                          'price' => (float)$primaryAttr->price,
                          'cid' => $prod->category_id,
                          'categoryname' => $resolvedCatName,
                          'catalogue_type' => $prodCatType,
                          'supports_shades' => (bool)($prodTemplateCfg['supports_shades'] ?? true),
                          'spec_items' => \App\Services\CategoryTemplateService::formatSpecItemsForDisplay($prodCatType, $prod->category_specifications ?? null),
                          'pid' => $prod->id,
                          'brand_id' => (int)($prod->brand_id ?? 0),
                          'brand_name' => $prodBrandName,
                          'brand_image' => $resolvedBrandImg,
                          'color' => $colorName,
                          'hexcode' => $hexcode,
                          'hexcode_image' => ($hexcode == '' && $sc) ? ($sc->image ?? '') : '',
                          'colorid' => $primaryAttr->color ?: '0',
                          'attribute_id' => (int)$primaryAttr->id,
                          'pack_size' => $sizes[0]['pack_size'] ?? '',
                          'pack_pcs' => $sizes[0]['pack_pcs'] ?? 0,
                          'is_purchasable' => $isProdPurchasable,
                          'attributes' => $sizes,
                      ];
                  }
              }
          }
          return $items;
     }

     private function buildCategorySidebar(int $cid, int $bid, $userid, int $scid = 0, int $cmpid = 0): array
     {
          $sbct = [];
          $scopedUid = (int)$userid;
          if ($scopedUid <= 0 && ($cmpid > 0 || $bid > 0)) {
              $scopedUid = $this->resolveScopedUserId($cmpid, $bid);
          }
          $resolvedCmpId = $cmpid > 0
              ? $cmpid
              : ($scopedUid > 0 ? (int)(Company::where('user_id', $scopedUid)->value('id') ?: 0) : 0);

          // 1. Include active 4th-tier sub_categories belonging to $cid (scoped to this company if inside a store)
          if ($cid > 0) {
              $parentCat = Category::find($cid);
              $subCatQuery = SubCatgory::where(function ($q) use ($cid) {
                      $q->where('category_id', $cid)->orWhere('cid', $cid);
                  })
                  ->where(function($q) {
                      $q->whereIn('status', ['Active', 'active', '1'])->orWhereNull('status');
                  })
                  ->orderBy('name');

              if ($scopedUid > 0) {
                  $usedScids = Product::whereIn('status', ['Active', 'active', '1'])
                      ->where('user_id', $scopedUid)
                      ->where('category_id', $cid)
                      ->when($bid > 0, fn ($q) => $q->where('brand_id', $bid))
                      ->get(['subcategory_id', 'sid'])
                      ->flatMap(fn ($p) => [(int)$p->subcategory_id, (int)$p->sid])
                      ->filter(fn ($id) => $id > 0)
                      ->unique()
                      ->values()
                      ->toArray();
                  $childSubCats = empty($usedScids)
                      ? $subCatQuery->get()
                      : $subCatQuery->whereIn('id', $usedScids)->get();
              } else {
                  $childSubCats = $subCatQuery->get();
              }

              if ($childSubCats->isNotEmpty()) {
                  if ($parentCat) {
                      $sbct[] = [
                          'highlight' => ($scid === 0),
                          'name' => 'All ' . $parentCat->name,
                          'image' => $parentCat->image,
                          'cid' => $parentCat->id,
                          'scid' => 0,
                          'bid' => $bid ?: 0,
                          'cmpid' => $resolvedCmpId,
                      ];
                  }
                  foreach ($childSubCats as $sc) {
                      $sbct[] = [
                          'highlight' => ($scid === (int)$sc->id),
                          'name' => $sc->name,
                          'image' => $sc->image ?: 'default.png',
                          'cid' => $cid,
                          'scid' => (int)$sc->id,
                          'bid' => $bid ?: 0,
                          'cmpid' => $resolvedCmpId,
                      ];
                  }
              }
          }

          // 2. When inside a Company storefront (Swiggy store mode), list ONLY that company's active product categories AND registered brand categories
          if ($scopedUid > 0) {
              $companyProdQuery = Product::whereIn("status", ["Active", "active", "1"])
                  ->where("user_id", $scopedUid);
              $prodCatIds = (clone $companyProdQuery)->distinct()->pluck('category_id')->toArray();

              $brandCatIdsFromBrands = $resolvedCmpId > 0
                  ? Brand::whereIn("status", ["Active", "active", "1"])
                      ->where("company_id", $resolvedCmpId)
                      ->distinct()
                      ->pluck('category_id')
                      ->toArray()
                  : [];

              $catIds = collect($prodCatIds)
                  ->merge($brandCatIdsFromBrands)
                  ->filter()
                  ->unique()
                  ->values()
                  ->toArray();

              // Matching sibling brand IDs for current $bid (same company + brand name across categories)
              $selectedBrandObj = $bid > 0 ? Brand::find($bid) : null;
              $matchingBrandIds = ($selectedBrandObj && !empty($selectedBrandObj->company_id) && trim((string) $selectedBrandObj->name) !== '')
                  ? Brand::where('company_id', $selectedBrandObj->company_id)
                      ->where('name', $selectedBrandObj->name)
                      ->pluck('id')
                      ->toArray()
                  : ($bid > 0 ? [$bid] : []);

              // Categories where current $bid specifically has active products OR registered brand entries
              $brandCatIds = collect();
              if ($bid > 0) {
                  $fromProds = (clone $companyProdQuery)->whereIn("brand_id", $matchingBrandIds)->distinct()->pluck('category_id');
                  $fromBrands = Brand::whereIn("status", ["Active", "active", "1"])
                      ->whereIn("id", $matchingBrandIds)
                      ->distinct()
                      ->pluck('category_id');
                  $brandCatIds = $fromProds->merge($fromBrands)->filter()->unique()->flip();
              }

              $categories = empty($catIds)
                  ? collect()
                  : Category::whereIn("status", ["Active", "active", "1"])
                      ->whereIn("id", $catIds)
                      ->orderBy('sequence', 'asc')
                      ->get();

              $existingKeys = collect($sbct)->map(fn ($item) => $item['cid'] . ':' . $item['scid'])->flip();
              foreach ($categories as $category) {
                  $key = $category->id . ':0';
                  if ($existingKeys->has($key)) {
                      continue;
                  }
                  $sbct[] = [
                      'highlight' => ($scid === 0 && (int)$category->id === $cid),
                      'name' => $category->name,
                      'image' => $category->image,
                      'cid' => (int)$category->id,
                      'scid' => 0,
                      'bid' => ($bid > 0 && $brandCatIds->has($category->id)) ? $bid : 0,
                      'cmpid' => $resolvedCmpId,
                  ];
              }
              return $this->attachSidebarProductImages($sbct, $scopedUid);
          }

          // 3. Global fallback (only when NO company/brand scope is active)
          if ($cid > 0) {
              $alreadyHasCats = collect($sbct)->contains(fn ($item) => (int)$item['scid'] === 0 && (int)$item['cid'] !== $cid);
              if (!$alreadyHasCats) {
                  $currentCat = Category::find($cid);
                  if ($currentCat) {
                      $relatedCats = Category::where('maincategory_id', $currentCat->maincategory_id)
                          ->whereIn('status', ['Active', 'active', '1'])
                          ->orderBy('sequence', 'asc')
                          ->get();
                      $existingKeys = collect($sbct)->map(fn ($item) => $item['cid'] . ':' . $item['scid'])->flip();
                      foreach ($relatedCats as $rc) {
                          $key = $rc->id . ':0';
                          if (!$existingKeys->has($key)) {
                              $sbct[] = [
                                  'highlight' => ($scid === 0 && (int)$rc->id === $cid),
                                  'name' => $rc->name,
                                  'image' => $rc->image,
                                  'cid' => (int)$rc->id,
                                  'scid' => 0,
                                  'bid' => 0,
                                  'cmpid' => 0,
                              ];
                          }
                      }
                  }
              }
          }

          return $this->attachSidebarProductImages($sbct, $scopedUid);
     }

     private function attachSidebarProductImages(array $sbct, int $scopedUid): array
     {
          if (empty($sbct)) {
              return $sbct;
          }
          $targetMap = $scopedUid > 0
              ? $this->buildCategoryProductImageMap([$scopedUid])
              : $this->buildCategoryProductImageMap(Company::activeUserIds());

          return array_map(function ($row) use ($targetMap) {
              $cid = (int) ($row['cid'] ?? 0);
              $scid = (int) ($row['scid'] ?? 0);
              $row['product_images'] = $this->pickRandomCategoryProductImages($targetMap, $cid, $scid, 0);
              return $row;
          }, $sbct);
     }

     private function buildProductListResponse(int $bid, int $cid, int $scid, int $cmpid, string $defaultBanner = '')
     {
          $scopedUserId = $this->resolveScopedUserId($cmpid, $bid);
          $resolvedCmpId = $cmpid > 0
              ? ($scopedUserId > 0 ? $cmpid : 0)
              : ($scopedUserId > 0 ? (int)(Company::active()->where('user_id', $scopedUserId)->value('id') ?: 0) : 0);

          $activeUserIds = Company::activeUserIds();
          $query = Product::whereIn("status", ["Active", "active", "1"]);

          // Enforce strict single-company isolation whenever a company/brand scope is requested,
          // and always exclude products whose parent seller Company is deactivated.
          if (empty($activeUserIds)) {
              $query->whereRaw('1 = 0');
          } elseif ($scopedUserId > 0) {
              $query->where("user_id", $scopedUserId);
          } elseif ($cmpid > 0 || $bid > 0) {
              $query->whereRaw('1 = 0');
          } else {
              $query->whereIn("user_id", $activeUserIds);
          }

          // Enforce strict brand filtering across all category sibling rows sharing the same brand name & company
          if ($bid > 0) {
              $selectedBrand = Brand::find($bid);
              $matchingBrandIds = ($selectedBrand && !empty($selectedBrand->company_id) && trim((string) $selectedBrand->name) !== '')
                  ? Brand::where('company_id', $selectedBrand->company_id)
                      ->where('name', $selectedBrand->name)
                      ->pluck('id')
                      ->toArray()
                  : [$bid];
              $query->whereIn("brand_id", !empty($matchingBrandIds) ? $matchingBrandIds : [$bid]);
          }

          if ($scid > 0) {
              $query->where(function ($q) use ($scid) {
                  $q->where("subcategory_id", $scid)->orWhere("sid", $scid);
              });
          } elseif ($cid > 0) {
              $query->where("category_id", $cid);
          }
          $productlist = $query->get();

          $catName = $scid > 0
              ? (SubCatgory::where('id', $scid)->value('name') ?: Helper::getcatname($cid))
              : Helper::getcatname($cid);

          $rmn['product'] = $this->hydrateCategoryProducts($productlist, $catName);

          // Aggregate distinct brands inside this category's product list so UI can show Brand cards first when >= 2 brands exist
          $matrixBrandsMap = [];
          foreach ($rmn['product'] as $pItem) {
              $bId = (int) ($pItem['brand_id'] ?? 0);
              $bName = trim((string) ($pItem['brand_name'] ?? ''));
              if ($bId <= 0 && $bName === '') {
                  continue;
              }
              $bKey = $bName !== '' ? strtolower($bName) : ('id:' . $bId);
              if (!isset($matrixBrandsMap[$bKey])) {
                  $matrixBrandsMap[$bKey] = [
                      'id'            => $bId,
                      'name'          => $bName !== '' ? $bName : ('Brand #' . $bId),
                      'image'         => (string) ($pItem['brand_image'] ?? ''),
                      'product_ids'   => [],
                  ];
              }
              $matrixBrandsMap[$bKey]['product_ids'][(int) ($pItem['pid'] ?? 0)] = true;
              if ($matrixBrandsMap[$bKey]['image'] === '' && !empty($pItem['brand_image'])) {
                  $matrixBrandsMap[$bKey]['image'] = (string) $pItem['brand_image'];
              }
          }
          $rmn['brands'] = array_values(array_map(static function (array $bRow): array {
              return [
                  'id'            => $bRow['id'],
                  'name'          => $bRow['name'],
                  'image'         => $bRow['image'],
                  'product_count' => count($bRow['product_ids']),
              ];
          }, $matrixBrandsMap));

          $userid = $scopedUserId > 0
              ? $scopedUserId
              : ($productlist->isNotEmpty() ? $productlist->first()->user_id : '');

          $rmn['subcategory'] = $this->buildCategorySidebar($cid, $bid, $userid, $scid, $resolvedCmpId);
          $slider = Slider::where("screen","CategoryScreen")->orderby("id","desc")->first();
          $rmn['bannerimage'] = $slider ? $slider->image : $defaultBanner;
          $rmn['brandname'] = Helper::getbrandname($bid);
          $rmn['company_id'] = $resolvedCmpId;
          $rmn['company_name'] = $resolvedCmpId > 0 ? Helper::getcompanyname($resolvedCmpId) : '';
          $scopedCompany = $resolvedCmpId > 0 ? Company::find($resolvedCmpId) : null;
          $rmn['is_purchasable'] = $scopedCompany ? $scopedCompany->isPurchaseAllowed() : true;
          return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$rmn]);
     }

     public function productcategorylist_bybrandid(Request $request){
          $bid = (int)$request->get('bid', 0);
          $cid = (int)($request->get('cid') ?: $request->get('subcatid') ?: 0);
          $scid = (int)$request->get('scid', 0);
          $cmpid = (int)$request->get('cmpid', 0);
          return $this->buildProductListResponse($bid, $cid, $scid, $cmpid, '');
     }
     
     public function productlistby_bybrandidandsid(Request $request){
          $bid = (int)$request->get('bid', 0);
          $sid = (int)($request->get('sid') ?: $request->get('categoryid') ?: 0);
          $scid = (int)$request->get('scid', 0);
          $cmpid = (int)$request->get('cmpid', 0);
          return $this->buildProductListResponse($bid, $sid, $scid, $cmpid, 'storage/app/public/slider/banner.jpg');
     }

     public function statecitypincode(Request $request){ 
          $get = $request->get("listof");
          $id = $request->get("name");
          $cacheKey = "pincode_{$get}_" . md5($id ?? 'all');
          $list = \Illuminate\Support\Facades\Cache::remember($cacheKey, 86400, function() use ($get, $id) {
              if($get=='state'){
                  return DB::table("india_pincode")->groupBy("state")->pluck('state');
              }
              if($get=='city'){
                  return DB::table("india_pincode")->where("state",$id)->groupBy("city")->pluck('city');
              }
              if($get=='pincode'){
                  return DB::table("india_pincode")->where("city",$id)->groupBy("pincode")->pluck('pincode');
              }
              return [];
          });
          return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$list]);
     }
     ////////////////////////////////////////////////////////old functions
     public function category(Request $request){ 
         $activeStatuses = [1, "1", "Active", "active"];
         $rmn = MainCategory::whereIn("status", $activeStatuses)->get();
         if(!empty($request->get('mid'))){
             $rmn = Category::whereIn("status", $activeStatuses)
                 ->where(function ($q) use ($request) {
                     $q->where("maincategory_id", $request->get('mid'))->orWhere("mid", $request->get('mid'));
                 })
                 ->get();
         }
         if(!empty($request->get('cid'))){
             $rmn = SubCatgory::whereIn("status", $activeStatuses)
                 ->where(function ($q) use ($request) {
                     $q->where("category_id", $request->get('cid'))->orWhere("cid", $request->get('cid'));
                 })
                 ->get();
         }
         if(!empty($request->get('sid'))){
             $rmn = Product::whereIn("status", $activeStatuses)->where("sid",$request->get('sid'))->get();
         }
         return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$rmn]);
     }
     public function colourdata(Request $request){ 
         $rt=array();
             $rmn = Product::where("status","active")->where("mid",$request->get('id'))->get();
             foreach($rmn as $row){
                 if($row->colorcode==null){
                     $dt["mid"] = $row->mid;
                     $dt["cid"] = $row->cid;
                     $dt["sid"] = $row->sid;
                     $dt["color"] = $row->colorimage;
                     $dt["type"] = "colorimage";
                 }else{
                     $dt["mid"] = $row->mid;
                     $dt["cid"] = $row->cid;
                     $dt["sid"] = $row->sid;
                     $dt["color"] = $row->colorcode;
                     $dt["type"] = "colorcode";
                 }
                 array_push($rt,$dt);
             }
         return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$rt]);
     }
       public function shardecard(Request $request){ 
         $rmn = ShadeCard::where("status","active");
         if(!empty($request->get('cid'))){
             $rmn = $rmn->where("subcategoryid",$request->get('cid'));
         }
             $rmn = $rmn->orderby('id','desc')->get();
        
         return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$rmn]);
     }
        public function brandaccordingsharcardid(Request $request){ 
         $attrib = ProductAttributes::select('product_id')->where("color",$request->get('shadecardid'))->get('product_id');
         $prid=array();foreach($attrib as $att){array_push($prid,$att->product_id);}
         $rmn = Product::select('brand')->whereIN("product_id",$prid)->groupby('brand')->get();
          $brid=array();foreach($rmn as $rmnb){
              $brrmn = Product::where("brand",$rmnb->brand)->first();
              $bridw['shadeid']=$brrmn->id;
              $bridw['image']=config('app.url').'/'.$brrmn->image;
              $Brand = Brand::where("id",$rmnb->brand)->first();
              $bridw['name']=$Brand->name;
              $bridw['brandid']=$rmnb->brand;
              array_push($brid,$bridw);
          }
         return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$brid]);
     } 
     public function productlistaccordingbrandandshade(Request $request){ 
            $brrmn = Product::where("brand",$request->brandid)->get();
              $brid=array();foreach($brrmn as $rmnb){
              $brrmn1 = ProductAttributes::where("color",$request->shadeid)->where("product_id",$rmnb->product_id)->first();
              if(!empty($brrmn1)){
                   array_push($brid,$brrmn);
              }else{}
               return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$brid]);
              }
              
         return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$rmn]);
     }
}
