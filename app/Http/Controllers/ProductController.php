<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\ProductAttributes;
use App\Models\ProductReviews;
use App\Models\Customer;
use App\Models\Company;
use App\Models\Brand;
use App\Models\Category;
use Auth;
use DB;
use App\Models\BoxPacking;
use App\Models\ShadeCard;
use App\Helper\helper;
use App\Services\BulkProductSpreadsheetService;
use App\Services\ProductImageService;
class ProductController extends Controller
{
 //  list / store destroy
  private function createProductFromStep2Request(Request $request): array
  {
      @set_time_limit(180);
      $previousdata = json_decode((string) $request->input('previousdata', '{}'));
      if (!is_object($previousdata)) {
          $previousdata = (object) [];
      }
      $name = $previousdata->name ?? 'Untitled Product';
      $mid = $previousdata->maincategory ?? 0;
      $cid = $previousdata->category ?? 0;
      $description = $previousdata->details ?? '';
      $Brand = $previousdata->brand ?? 0;
      $tax = $previousdata->tax ?? 0;
      $hsncode = $previousdata->hsncode ?? '';
      $baseSlug = \Illuminate\Support\Str::slug((string) $name);
      if ($baseSlug === '') {
          $baseSlug = 'product';
      }
      $slug = $baseSlug . '-' . rand(1000, 999999);
      $images = [];
      $img = 'product/default.jpg';
      if ($files = $request->file('images')) {
        foreach ($files as $key => $file) {
            $savedPath = ProductImageService::saveUploadedProductImage($file);
            if ($savedPath) {
                $images[] = $savedPath;
                if ($key == 0) {
                    $img = $savedPath;
                }
            }
        }
      }
      $proid = Product::orderBy('id','desc')->first();
      $prid = empty($proid) ? 1 : $proid->id + 1;

      $shadeGroupsInput = $request->input('shade_groups_data');
      $parsedGroups = null;
      if (!empty($shadeGroupsInput)) {
          $parsedGroups = is_string($shadeGroupsInput) ? json_decode($shadeGroupsInput, true) : (is_array($shadeGroupsInput) ? $shadeGroupsInput : null);
      }

      $hasGstIncluded = false;
      if (!empty($parsedGroups) && is_array($parsedGroups)) {
          foreach ($parsedGroups as $grp) {
              if (!empty($grp['is_gst_included']) && ((int)$grp['is_gst_included'] === 1 || $grp['is_gst_included'] === '1' || $grp['is_gst_included'] === true)) {
                  $hasGstIncluded = true;
                  break;
              }
          }
      }
      if (!$hasGstIncluded && $request->has('is_gst_included')) {
          foreach ((array)$request->is_gst_included as $gstVal) {
              if ((int)$gstVal === 1 || $gstVal === '1' || $gstVal === true) {
                  $hasGstIncluded = true;
                  break;
              }
          }
      }

      if (!\Illuminate\Support\Facades\Schema::hasColumn('products', 'home_image') ||
          !\Illuminate\Support\Facades\Schema::hasColumn('products', 'show_on_home') ||
          !\Illuminate\Support\Facades\Schema::hasColumn('products', 'has_gst_included') ||
          !\Illuminate\Support\Facades\Schema::hasColumn('products', 'shade_groups')) {
          try {
              \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
          } catch (\Throwable $e) {
          }
      }

      $approvalStatus = $hasGstIncluded ? 'pending_review' : 'approved';
      $productStatus = $hasGstIncluded ? 'Deactive' : 'Active';

      $homeImage = null;
      if ($request->hasFile('home_image')) {
          $homeImage = ProductImageService::saveUploadedProductImage($request->file('home_image'), 'home_');
      } elseif ($request->filled('home_image')) {
          $homeImage = $request->input('home_image');
      }

      $pary = array(
          "maincategory_id" => $mid,
          "category_id"     => $cid,
          "subcategory_id"  => 0,
          "name"            => $name,
          "slug"            => $slug,
          "title"           => $slug,
          "description"     => $description,
          "status"          => $productStatus,
          "approval_status" => $approvalStatus,
          "brand_id"        => $Brand,
          "product_id"      => $prid,
          "user_id"         => Auth::user()->resolveSellerUserId(),
          "multipleimages"  => json_encode($images),
          "image"           => $img,
          "hsncode"         => $hsncode,
          "tax"             => $tax,
          "created_at"      => now(),
          "updated_at"      => now(),
      );

      if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'home_image')) {
          $pary['home_image'] = $homeImage ?: $img;
      }
      if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'show_on_home')) {
          $pary['show_on_home'] = $request->has('show_on_home') ? ($request->show_on_home ? 1 : 0) : 1;
      }
      if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'has_gst_included')) {
          $pary['has_gst_included'] = $hasGstIncluded ? 1 : 0;
      }
      if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'submitted_at')) {
          $pary['submitted_at'] = $hasGstIncluded ? now() : null;
      }
      if (!empty($parsedGroups) && \Illuminate\Support\Facades\Schema::hasColumn('products', 'shade_groups')) {
          $pary['shade_groups'] = json_encode($parsedGroups);
      }

      $resolvedCatType = \App\Services\CategoryTemplateService::resolveCatalogueType(
          (int) $mid,
          (int) $cid,
          null,
          null,
          $request->input('catalogue_type') ?: ($previousdata->catalogue_type ?? null)
      );
      if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'catalogue_type')) {
          $pary['catalogue_type'] = $resolvedCatType;
      }
      $catSpecsRaw = $request->input('category_specifications');
      if ($catSpecsRaw === null && isset($previousdata->category_specifications_json)) {
          $catSpecsRaw = $previousdata->category_specifications_json;
      }
      if (!empty($catSpecsRaw) && \Illuminate\Support\Facades\Schema::hasColumn('products', 'category_specifications')) {
          $specsArr = is_string($catSpecsRaw) ? (json_decode($catSpecsRaw, true) ?: []) : (array) $catSpecsRaw;
          $pary['category_specifications'] = json_encode($specsArr);
      }

      try {
          $pid = Product::insertGetId($pary);
      } catch (\Illuminate\Database\QueryException $e) {
          if ($e->getCode() == '42S22' || str_contains($e->getMessage(), 'Unknown column')) {
              foreach (['home_image', 'show_on_home', 'has_gst_included', 'submitted_at', 'shade_groups', 'catalogue_type', 'category_specifications'] as $col) {
                  if (str_contains($e->getMessage(), $col)) {
                      unset($pary[$col]);
                  }
              }
              $pid = Product::insertGetId($pary);
          } else {
              throw $e;
          }
      }

      $pricingService = app(\App\Services\PaintPricingService::class);
      $sellerOwnerId = Auth::user()->resolveSellerUserId();
      $commissionRate = $pricingService->getEffectiveCommissionRate($sellerOwnerId, null, $cid, null, $mid);

      return [
          'pid'              => (int) $pid,
          'tax'              => (float) ($tax ?: 18.00),
          'has_gst_included' => $hasGstIncluded,
          'parsed_groups'    => $parsedGroups,
          'commission_rate'  => (float) $commissionRate,
      ];
  }

  private function insertAttributeBatch(
      int $productId,
      array $skuItems,
      float $commissionRate,
      float $defaultTax,
      \App\Services\PaintPricingService $pricingService
  ): int {
      if (empty($skuItems)) {
          return 0;
      }

      $hasIsGstColumn = \Illuminate\Support\Facades\Schema::hasColumn('product_attributes', 'is_gst_included');
      $hasGstRateColumn = \Illuminate\Support\Facades\Schema::hasColumn('product_attributes', 'gst_rate');
      $hasGroupNameColumn = \Illuminate\Support\Facades\Schema::hasColumn('product_attributes', 'group_name');
      $hasMrpColumn = \Illuminate\Support\Facades\Schema::hasColumn('product_attributes', 'mrp');
      $hasVariantLabelColumn = \Illuminate\Support\Facades\Schema::hasColumn('product_attributes', 'variant_label');
      $hasSizeInchColumn = \Illuminate\Support\Facades\Schema::hasColumn('product_attributes', 'size_inch');
      $hasSizeMmColumn = \Illuminate\Support\Facades\Schema::hasColumn('product_attributes', 'size_mm');
      $hasPcsPerBoxColumn = \Illuminate\Support\Facades\Schema::hasColumn('product_attributes', 'pcs_per_box');
      $hasVariantSpecColumn = \Illuminate\Support\Facades\Schema::hasColumn('product_attributes', 'variant_spec');
      $hasItemCodeColumn = \Illuminate\Support\Facades\Schema::hasColumn('product_attributes', 'item_code');

      $productObj = Product::find($productId);
      $packLitresCache = [];
      $rowsToInsert = [];

      foreach ($skuItems as $item) {
          $packId = $item['pack_id'] ?? $item['quantity'] ?? 0;
          $shadeId = $item['color_id'] ?? $item['color'] ?? null;
          $sizeInch = trim((string) ($item['size_inch'] ?? ''));
          $sizeMm = trim((string) ($item['size_mm'] ?? ''));
          $variantSpec = trim((string) ($item['variant_spec'] ?? ''));
          $itemCode = trim((string) ($item['item_code'] ?? ''));
          $pcsPerBox = isset($item['pcs_per_box']) && is_numeric($item['pcs_per_box']) ? max(1, (int) $item['pcs_per_box']) : 0;

          if (!$packId && ($sizeInch !== '' || $sizeMm !== '' || !empty($item['variant_label']))) {
              $boxName = trim((string) ($item['variant_label'] ?? \App\Services\CategoryTemplateService::buildVariantLabel($sizeInch, $sizeMm, null)));
              $boxRow = \App\Services\CategoryTemplateService::resolveOrCreateBoxPacking(
                  $boxName,
                  $pcsPerBox > 0 ? $pcsPerBox : 1,
                  $productObj?->maincategory_id
              );
              $packId = $boxRow?->id ?? 0;
          }
          if (!$packId) {
              continue;
          }

          $packKey = (string) $packId;
          if (!array_key_exists($packKey, $packLitresCache)) {
              $packLitresCache[$packKey] = $pricingService->parsePackLitres($packId);
          }

          $sellerPrice = (float) ($item['seller_price'] ?? 0);
          $isGst = !empty($item['is_gst_included']) && ((int) $item['is_gst_included'] === 1 || $item['is_gst_included'] === '1' || $item['is_gst_included'] === true);
          $gstRate = !empty($item['gst_rate']) ? (float) $item['gst_rate'] : $defaultTax;
          $groupName = trim((string) ($item['group_name'] ?? 'Group 1'));

          $customerPrice = $pricingService->calculateCustomerDisplayPrice(
              $sellerPrice,
              $commissionRate,
              $isGst,
              $gstRate
          );
          $mrp = isset($item['mrp']) && is_numeric($item['mrp']) ? round((float) $item['mrp'], 2) : null;

          $patbu = [
              'product_id'      => $productId,
              'color'           => $shadeId !== null && $shadeId !== '' ? $shadeId : 0,
              'quantity'        => $packId,
              'oldprice'        => $mrp ?: $customerPrice,
              'seller_price'    => $sellerPrice,
              'commission_rate' => $commissionRate,
              'pack_litres'     => $packLitresCache[$packKey],
              'price'           => $customerPrice,
              'status'          => '1',
              'created_at'      => now(),
              'updated_at'      => now(),
          ];

          if ($hasGroupNameColumn) {
              $patbu['group_name'] = $groupName;
          }
          if ($hasIsGstColumn) {
              $patbu['is_gst_included'] = $isGst ? 1 : 0;
          }
          if ($hasGstRateColumn) {
              $patbu['gst_rate'] = $gstRate;
          }
          if ($hasMrpColumn) {
              $patbu['mrp'] = $mrp;
          }
          if ($hasVariantLabelColumn) {
              $patbu['variant_label'] = trim((string) ($item['variant_label'] ?? \App\Services\CategoryTemplateService::buildVariantLabel($sizeInch, $sizeMm, $variantSpec))) ?: null;
          }
          if ($hasSizeInchColumn) {
              $patbu['size_inch'] = $sizeInch !== '' ? $sizeInch : null;
          }
          if ($hasSizeMmColumn) {
              $patbu['size_mm'] = $sizeMm !== '' ? $sizeMm : null;
          }
          if ($hasPcsPerBoxColumn) {
              $patbu['pcs_per_box'] = $pcsPerBox > 0 ? $pcsPerBox : null;
          }
          if ($hasVariantSpecColumn) {
              $patbu['variant_spec'] = $variantSpec !== '' ? $variantSpec : null;
          }
          if ($hasItemCodeColumn) {
              $patbu['item_code'] = $itemCode !== '' ? $itemCode : null;
          }

          $rowsToInsert[] = $patbu;
      }

      foreach (array_chunk($rowsToInsert, 250) as $chunk) {
          ProductAttributes::insert($chunk);
      }

      return count($rowsToInsert);
  }

  public function ajaxStoreInit(Request $request)
  {
      try {
          $created = $this->createProductFromStep2Request($request);
          return response()->json([
              'status'           => true,
              'product_id'       => $created['pid'],
              'commission_rate'  => $created['commission_rate'],
              'has_gst_included' => $created['has_gst_included'],
          ]);
      } catch (\Throwable $e) {
          return response()->json([
              'status'  => false,
              'message' => 'Failed to initialize product upload: ' . $e->getMessage(),
          ], 500);
      }
  }

  public function ajaxUploadImage(Request $request, $id)
  {
      @set_time_limit(120);
      try {
          $product = Product::findOrFail($id);
          if ((int) $product->user_id !== Auth::user()->resolveSellerUserId() && !Auth::user()->isAdmin()) {
              return response()->json(['status' => false, 'message' => 'Unauthorized.'], 403);
          }

          $file = $request->file('image');
          if (!$file || !$file->isValid()) {
              return response()->json(['status' => false, 'message' => 'Invalid or missing image file.'], 422);
          }

          $kind = $request->input('kind', 'gallery') === 'home' ? 'home' : 'gallery';
          $prefix = $kind === 'home' ? 'home_' : '';
          $savedPath = ProductImageService::saveUploadedProductImage($file, $prefix);

          if (!$savedPath) {
              return response()->json(['status' => false, 'message' => 'Failed to save product image.'], 422);
          }

          $hasHomeCol = \Illuminate\Support\Facades\Schema::hasColumn('products', 'home_image');

          if ($kind === 'home') {
              if ($hasHomeCol) {
                  $product->home_image = $savedPath;
              }
          } else {
              $gallery = $product->multipleimages;
              if (!is_array($gallery)) {
                  $gallery = [];
              }
              $gallery[] = $savedPath;
              $product->multipleimages = array_values(array_unique(array_filter($gallery)));

              $isPrimary = $request->boolean('is_primary') || empty($product->image) || $product->image === 'product/default.jpg';
              if ($isPrimary) {
                  $product->image = $savedPath;
                  if ($hasHomeCol && (empty($product->home_image) || $product->home_image === 'product/default.jpg')) {
                      $product->home_image = $savedPath;
                  }
              }
          }

          $product->saveQuietly();

          return response()->json([
              'status' => true,
              'path'   => $savedPath,
              'kind'   => $kind,
          ]);
      } catch (\Throwable $e) {
          return response()->json([
              'status'  => false,
              'message' => 'Failed to upload product image: ' . $e->getMessage(),
          ], 500);
      }
  }

  public function ajaxStoreSkus(Request $request, $id)
  {
      @set_time_limit(120);
      $product = Product::findOrFail($id);
      if ((int) $product->user_id !== Auth::user()->resolveSellerUserId() && !Auth::user()->isAdmin()) {
          return response()->json(['status' => false, 'message' => 'Unauthorized.'], 403);
      }

      $skus = $request->input('skus');
      if (is_string($skus)) {
          $skus = json_decode($skus, true);
      }
      if (!is_array($skus) || empty($skus)) {
          return response()->json(['status' => true, 'inserted' => 0]);
      }

      $pricingService = app(\App\Services\PaintPricingService::class);
      $commissionRate = $pricingService->getEffectiveCommissionRate(
          $product->user_id,
          null,
          $product->category_id,
          null,
          $product->maincategory_id
      );

      $inserted = $this->insertAttributeBatch(
          (int) $product->id,
          $skus,
          (float) $commissionRate,
          (float) ($product->tax ?: 18.00),
          $pricingService
      );

      return response()->json([
          'status'   => true,
          'inserted' => $inserted,
      ]);
  }

  public function ajaxStoreFinalize(Request $request, $id)
  {
      $product = Product::findOrFail($id);
      if ((int) $product->user_id !== Auth::user()->resolveSellerUserId() && !Auth::user()->isAdmin()) {
          return response()->json(['status' => false, 'message' => 'Unauthorized.'], 403);
      }

      \Illuminate\Support\Facades\Cache::forget('admin_active_products_badge');

      $hasGstIncluded = !empty($product->has_gst_included) && (int) $product->has_gst_included === 1;
      if ($hasGstIncluded) {
          $pricingService = app(\App\Services\PaintPricingService::class);
          $commissionRate = $pricingService->getEffectiveCommissionRate(
              $product->user_id,
              null,
              $product->category_id,
              null,
              $product->maincategory_id
          );
          $sellerOwnerId = Auth::user()->resolveSellerUserId();
          $company = Auth::user()->resolveSellerCompany() ?: Company::where('user_id', $sellerOwnerId)->first();
          \App\Models\ProductReviewHistory::create([
              'product_id'      => $product->id,
              'company_id'      => $company?->id,
              'seller_user_id'  => $sellerOwnerId,
              'reviewer_id'     => null,
              'action'          => 'submitted_for_gst_review',
              'previous_status' => 'draft',
              'new_status'      => 'pending_review',
              'notes'           => 'Product submitted with GST-inclusive pricing. Routed to Admin Review Bucket for Display Price approval.',
              'metadata'        => [
                  'commission_rate' => $commissionRate,
                  'shade_groups'    => $product->shade_groups,
              ],
          ]);
          $msg = 'Product submitted successfully! Because GST is included, this product has been sent to the Admin Review Bucket for Display Price review and approval before publishing.';
          try {
              app(\App\Services\NotificationService::class)->notifyAdmins(
                  "New GST Product Pending Review: {$product->name}",
                  "Seller (" . ($company?->name ?? 'Seller') . ") added '{$product->name}' with GST-inclusive pricing for Admin Review Bucket.",
                  [
                      'image'     => $product->image,
                      'deep_link' => url('/admin/display-price-g-s-t-review-bucket'),
                      'screen'    => 'admin_gst_review',
                      'screenid'  => (string) $product->id,
                  ]
              );
          } catch (\Throwable $e) {}
      } else {
          $msg = 'Product successfully created and published.';
      }

      session()->flash('success', $msg);

      return response()->json([
          'status'       => true,
          'message'      => $msg,
          'redirect_url' => url('/seller/product'),
      ]);
  }

  public function store(Request $request){ 
        $created = $this->createProductFromStep2Request($request);
        $pid = $created['pid'];
        $tax = $created['tax'];
        $hasGstIncluded = $created['has_gst_included'];
        $parsedGroups = $created['parsed_groups'];
        $commissionRate = $created['commission_rate'];

        $pricingService = app(\App\Services\PaintPricingService::class);
        $skuItems = [];

        if (!empty($parsedGroups) && is_array($parsedGroups)) {
            foreach ($parsedGroups as $gIndex => $grp) {
                $groupName = trim($grp['name'] ?? ('Group ' . ($gIndex + 1)));
                $isGroupGst = !empty($grp['is_gst_included']) && ((int)$grp['is_gst_included'] === 1 || $grp['is_gst_included'] === '1' || $grp['is_gst_included'] === true);
                $groupGstRate = !empty($grp['gst_rate']) ? (float)$grp['gst_rate'] : (float)($tax ?: 18.00);
                $shades = (array)($grp['shades'] ?? []);
                $packs = (array)($grp['packs'] ?? []);

                foreach ($shades as $shadeId) {
                    foreach ($packs as $packId => $packData) {
                        $skuItems[] = [
                            'color_id'        => $shadeId,
                            'pack_id'         => $packId,
                            'seller_price'    => $packData['seller_price'] ?? 0,
                            'mrp'             => $packData['mrp'] ?? null,
                            'is_gst_included' => $isGroupGst ? 1 : 0,
                            'gst_rate'        => $groupGstRate,
                            'group_name'      => $groupName,
                        ];
                    }
                }
            }
        } elseif ($request->has('boxpacking')) {
            foreach ($request->boxpacking as $key => $bxpackg) {
                $skuItems[] = [
                    'color_id'        => $request->color[$key] ?? null,
                    'pack_id'         => $bxpackg,
                    'seller_price'    => $request->seller_price[$key] ?? ($request->price[$key] ?? 0),
                    'mrp'             => $request->mrp[$key] ?? null,
                    'is_gst_included' => !empty($request->is_gst_included[$key]) ? 1 : 0,
                    'gst_rate'        => !empty($request->gst_rate[$key]) ? (float)$request->gst_rate[$key] : (float)($tax ?: 18.00),
                    'group_name'      => $request->group_name[$key] ?? 'Group 1',
                ];
            }
        }

        $this->insertAttributeBatch($pid, $skuItems, $commissionRate, $tax, $pricingService);
        \Illuminate\Support\Facades\Cache::forget('admin_active_products_badge');

        if ($hasGstIncluded) {
            $sellerOwnerId = Auth::user()->resolveSellerUserId();
            $company = Auth::user()->resolveSellerCompany() ?: Company::where('user_id', $sellerOwnerId)->first();
            \App\Models\ProductReviewHistory::create([
                'product_id'      => $pid,
                'company_id'      => $company?->id,
                'seller_user_id'  => $sellerOwnerId,
                'reviewer_id'     => null,
                'action'          => 'submitted_for_gst_review',
                'previous_status' => 'draft',
                'new_status'      => 'pending_review',
                'notes'           => 'Product submitted with GST-inclusive pricing. Routed to Admin Review Bucket for Display Price approval.',
                'metadata'        => [
                    'commission_rate' => $commissionRate,
                    'shade_groups'    => $parsedGroups,
                ],
            ]);

            return redirect('/seller/product')->with('success', 'Product submitted successfully! Because GST is included, this product has been sent to the Admin Review Bucket for Display Price review and approval before publishing.');
        }

        return redirect('/seller/product')->with('success', 'Product successfully created and published.');
  }
  public function list(Request $request){
        $sellerUserId = Auth::user()->resolveSellerUserId();
        $data['title'] = 'Product';
        $data['categorylist'] = Category::where(function($q){ $q->where('status', 'Active')->orWhere('status', '1')->orWhere('status', 1); })->orderby('name','asc')->get();
        $data['Brandlist'] = Brand::where('user_id', $sellerUserId)->where(function($q){ $q->where('status', 'Active')->orWhere('status', '1')->orWhere('status', 1); })->orderby('name','asc')->get();
        $query = Product::where('user_id', $sellerUserId);
        if ($request->filled('Brand')) {    $query = $query->where("brand_id", $request->input('Brand'));           }
        if ($request->filled('srchcategory')) {    $query = $query->where("category_id", $request->input('srchcategory'));  }
        if ($request->filled('product')) {    $query = $query->where("name", 'like', '%' . $request->input('product') . '%');           }
        $data['list'] = $query->orderby("id","desc")->paginate(20)->withQueryString();
             
        return view('product.list',$data);  
  }

  public function bulkUploadView()
  {
      $sellerUserId = Auth::user()->resolveSellerUserId();
      $company = Auth::user()->resolveSellerCompany() ?: Company::where("user_id", $sellerUserId)->first();
      if (empty($company)) {
          return redirect('/seller/product')->withErrors(["Please complete your factory company profile and get Admin approval before uploading products."]);
      }
      $data['title'] = 'Bulk Upload Products';
      $data['company'] = $company;
      $data['categorylist'] = Category::where(function($q){ $q->where('status', 'Active')->orWhere('status', '1')->orWhere('status', 1); })->orderby('name','asc')->get();
      $data['Brandlist'] = Brand::where('user_id', $sellerUserId)->where(function($q){ $q->where('status', 'Active')->orWhere('status', '1')->orWhere('status', 1); })->orderby('name','asc')->get();
      if ($data['Brandlist']->isEmpty()) {
          $data['Brandlist'] = Brand::where(function($q){ $q->where('status', 'Active')->orWhere('status', '1')->orWhere('status', 1); })->take(15)->get();
      }
      $data['shadeCards'] = ShadeCard::whereIn('status', ['Active', '1', 1])->orderBy('name', 'asc')->get();
      $data['boxPackings'] = BoxPacking::whereIn('status', ['Active', '1', 1])->orderBy('id', 'asc')->get();
      return view('product.bulk-upload', $data);
  }

  public function downloadBulkSampleExcel(BulkProductSpreadsheetService $service)
  {
      $tempPath = $service->generateSampleExcel(Auth::user()->resolveSellerUserId());
      return response()->download($tempPath, 'apnifactory_products_bulk_template.xlsx')->deleteFileAfterSend(true);
  }

  public function downloadBulkSampleCsv(BulkProductSpreadsheetService $service)
  {
      $tempPath = $service->generateSampleCsv();
      return response()->download($tempPath, 'apnifactory_products_bulk_sample.csv', [
          'Content-Type' => 'text/csv; charset=UTF-8'
      ])->deleteFileAfterSend(true);
  }

  public function processBulkUpload(Request $request, BulkProductSpreadsheetService $service)
  {
      $request->validate([
          'spreadsheet_file' => 'nullable|file|max:20480',
          'csv_file'         => 'nullable|file|max:20480',
          'image_files.*'    => 'nullable|image|max:10240',
          'images_zip'       => 'nullable|file|mimes:zip|max:51200',
      ]);

      $sellerUserId = Auth::user()->resolveSellerUserId();
      $company = Auth::user()->resolveSellerCompany() ?: Company::where("user_id", $sellerUserId)->first();
      if (empty($company)) {
          return redirect()->back()->withErrors(["Please complete your factory company profile and get Admin approval before uploading products."]);
      }

      $file = $request->file('spreadsheet_file') ?: $request->file('csv_file');
      if (!$file) {
          return redirect()->back()->withErrors(["Please select an Excel (.xlsx) or CSV (.csv) spreadsheet file to upload."]);
      }

      try {
          $imageFiles = $request->file('image_files') ?: [];
          $zipFile = $request->file('images_zip');

          $result = $service->importSpreadsheet($file, $imageFiles, $zipFile, $sellerUserId);

          $msg = "Bulk Upload Successful! {$result['products_count']} products processed, {$result['variants_count']} size/shade variants saved, and {$result['images_count']} product images linked.";
          if (!empty($result['skipped_rows'])) {
              $msg .= " (" . count($result['skipped_rows']) . " rows skipped).";
          }

          return redirect('/seller/product')->with('success', $msg);

      } catch (\Exception $e) {
          return redirect()->back()->withErrors([Helper::friendlyError($e, 'Bulk product import could not be completed. Please review your spreadsheet format and try again.')]);
      }
  }
  public function destroy(Product $product)
    {
        $product->delete();
        return redirect()->back()->with('success', 'Product deleted successfully.');
    }
  public function addform(){
       $sellerUserId = Auth::user()->resolveSellerUserId();
       $company = Auth::user()->resolveSellerCompany() ?: Company::where("user_id", $sellerUserId)->first();
       if(empty($company)){return redirect()->back()->withErrors(["Please complete your factory company profile and get Admin approval before adding products."]);}
       $Brand = Brand::where("user_id", $sellerUserId)->first();
       if(empty($Brand)){return redirect()->back()->withErrors(["Please add at least one brand before creating products."]);}
        $data['title'] = 'Add Product';
        $data['step1Data'] =session()->get('product_step1', []);
        return view('product.add',$data);
  }
    public function editview($id,Request $request){
        $data['title'] = 'Edit Product';
        $pro = Product::where('id',$id)->firstOrFail();
        $data['detail'] = $pro;
        $data['shadecard'] = ShadeCard::where('category_id',$pro->category_id)->orderBy('name', 'asc')->get();

        // Get distinct pack IDs across ALL product attributes (independent of pagination)
        $allAttributes = ProductAttributes::where("product_id", $id)->get();
        $data['distinctPackIds'] = $allAttributes->pluck('quantity')->unique()->filter()->values()->all();

        // Paginator for variant list
        $query = ProductAttributes::where("product_id", $id)->orderBy('id', 'asc');
        if ($request->filled('srchshade')) { 
            $query = $query->where("color", $request->input('srchshade'));  
        }
        if ($request->filled('srchpack')) { 
            $query = $query->where("quantity", $request->input('srchpack'));  
        }
        $perPage = (int)$request->input('per_page', 25);
        if ($perPage < 5 || $perPage > 200) {
            $perPage = 25;
        }
        $data['attributelist'] = $query->paginate($perPage)->withQueryString();
        $data['perPage'] = $perPage;

        $pricingService = app(\App\Services\PaintPricingService::class);
        $commissionRate = $pricingService->getEffectiveCommissionRate(
            $pro->user_id,
            null,
            $pro->category_id,
            null,
            $pro->maincategory_id
        );
        $data['commissionRate'] = $commissionRate;
        $data['companydetail'] = Company::where('user_id', $pro->user_id)->first();

        // Pass structured shade groups & category-driven template metadata
        $data['shadeGroups'] = $pricingService->formatShadeGroupsForProduct($pro);
        $resolvedCatalogueType = \App\Services\CategoryTemplateService::resolveCatalogueType(
            (int) ($pro->maincategory_id ?? 0),
            (int) ($pro->category_id ?? 0),
            null,
            null,
            $pro->catalogue_type ?? null
        );
        $data['catalogueType'] = $resolvedCatalogueType;
        $data['templateConfig'] = \App\Services\CategoryTemplateService::getTemplateConfig($resolvedCatalogueType);
        $rawSpecs = $pro->category_specifications ?? [];
        $data['categorySpecifications'] = is_string($rawSpecs) ? (json_decode($rawSpecs, true) ?: []) : (array) $rawSpecs;
        $data['allProductAttributes'] = $allAttributes;

        // Pass product review & revision audit histories for both panels
        $data['reviewHistories'] = \App\Models\ProductReviewHistory::where('product_id', $id)
            ->with(['reviewer', 'seller'])
            ->orderBy('id', 'desc')
            ->get();

        // Pass all active box packings sorted small-to-high (plus any pack IDs already used on this product)
        $usedPackIds = $allAttributes->pluck('quantity')->unique()->filter()->values()->all();
        $rawBoxPackings = BoxPacking::where(function ($q) use ($usedPackIds) {
            $q->whereIn('status', ['1', 'Active', 1]);
            if (!empty($usedPackIds)) {
                $q->orWhereIn('id', $usedPackIds);
            }
        })->get();
        $data['boxPackings'] = Helper::sortBoxPackings($rawBoxPackings);

        if (!empty($data['distinctPackIds'])) {
            $bpKeyed = $data['boxPackings']->pluck('id')->flip();
            $data['distinctPackIds'] = collect($data['distinctPackIds'])
                ->sortBy(fn ($pid) => $bpKeyed->get((int) $pid, PHP_INT_MAX))
                ->values()
                ->all();
        }

        return view('product.edit',$data);
  }

    /**
     * Seller Action: Update entire Shade Group pricing (Factory Price, Display Price, GST, MRP)
     */
    public function updateGroupPricing(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        if ($product->user_id != Auth::user()->resolveSellerUserId() && !Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized.');
        }

        $groupName = trim($request->input('group_name'));
        $groupId = $request->input('group_id');
        $isGstIncluded = $request->boolean('is_gst_included') || $request->input('is_gst_included') == '1' || $request->input('is_gst_included') === 1 ? 1 : 0;
        $gstRate = (float)$request->input('gst_rate', $product->tax ?: 18.00);
        $packsData = $request->input('packs', []);

        $pricingService = app(\App\Services\PaintPricingService::class);
        $commissionRate = $pricingService->getEffectiveCommissionRate($product->user_id, null, $product->category_id, null, $product->maincategory_id);

        $groups = $pricingService->formatShadeGroupsForProduct($product);
        $targetGroup = null;
        $targetIndex = null;
        foreach ($groups as $idx => $g) {
            if (($groupId && ($g['group_id'] ?? '') === $groupId) || strcasecmp($g['name'], $groupName) === 0) {
                $targetGroup = $g;
                $targetIndex = $idx;
                break;
            }
        }

        if (!$targetGroup) {
            return back()->with('error', "Group '{$groupName}' not found on this product.");
        }

        $shadeIds = (array)($targetGroup['shades'] ?? []);
        $updatedSkus = 0;

        foreach ($packsData as $packId => $pData) {
            $factoryPrice = (float)($pData['seller_price'] ?? 0);
            $displayPrice = $pricingService->calculateCustomerDisplayPrice(
                $factoryPrice,
                (float)$commissionRate,
                (bool)$isGstIncluded,
                (float)$gstRate
            );
            $packsData[$packId]['price'] = $displayPrice;
            $mrp = !empty($pData['mrp']) && is_numeric($pData['mrp']) ? round((float)$pData['mrp'], 2) : null;

            foreach ($shadeIds as $shadeId) {
                $attr = ProductAttributes::where('product_id', $product->id)
                    ->where('color', $shadeId)
                    ->where('quantity', $packId)
                    ->first();

                $attrData = [
                    'group_name'      => $groupName,
                    'seller_price'    => $factoryPrice,
                    'price'           => $displayPrice,
                    'oldprice'        => $displayPrice,
                    'commission_rate' => $commissionRate,
                    'is_gst_included' => $isGstIncluded,
                    'gst_rate'        => $gstRate,
                    'mrp'             => $mrp,
                ];

                if ($attr) {
                    $attr->update($attrData);
                } else {
                    $attrData['product_id'] = $product->id;
                    $attrData['color'] = $shadeId;
                    $attrData['quantity'] = $packId;
                    $attrData['pack_litres'] = $pricingService->parsePackLitres($packId);
                    $attrData['status'] = '1';
                    ProductAttributes::create($attrData);
                }
                $updatedSkus++;
            }
        }

        // Update groups JSON on product (moving recently updated group to the end)
        $groups[$targetIndex]['name'] = $groupName;
        $groups[$targetIndex]['is_gst_included'] = $isGstIncluded;
        $groups[$targetIndex]['gst_rate'] = $gstRate;
        $groups[$targetIndex]['packs'] = Helper::sortPackArraySmallToHigh($packsData);
        $updatedStoredGroups = $this->serializeGroupsWithRecency($groups, $targetIndex);

        $pUpdate = [];
        if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'shade_groups')) {
            $pUpdate['shade_groups'] = $updatedStoredGroups;
        }
        if ($isGstIncluded) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'has_gst_included')) {
                $pUpdate['has_gst_included'] = 1;
            }
            $pUpdate['approval_status'] = 'pending_review';
            $pUpdate['status'] = 'Deactive';
            if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'submitted_at')) {
                $pUpdate['submitted_at'] = now();
            }
        }
        if (!empty($pUpdate)) {
            $product->update($pUpdate);
        }

        // Audit Log
        \App\Models\ProductReviewHistory::create([
            'product_id'      => $product->id,
            'company_id'      => $product->user?->company?->id ?? 0,
            'seller_user_id'  => Auth::id(),
            'reviewer_id'     => Auth::user()->isAdmin() ? Auth::id() : null,
            'action'          => 'seller_updated_group_pricing',
            'previous_status' => $product->approval_status,
            'new_status'      => $product->approval_status,
            'notes'           => "Updated pricing for Shade Group '{$groupName}' ({$updatedSkus} SKUs affected). GST Included: " . ($isGstIncluded ? "Yes ({$gstRate}%)" : 'No'),
            'metadata'        => [
                'group_name' => $groupName,
                'packs'      => $packsData,
                'gst_rate'   => $gstRate,
            ],
        ]);

        return back()->with('success', "Shade group '{$groupName}' pricing updated successfully! ({$updatedSkus} SKUs updated)");
    }

    /**
     * Seller Action: Add a shade into an existing group (preventing duplicate shades across groups)
     */
    public function addShadeToGroup(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        if ($product->user_id != Auth::user()->resolveSellerUserId() && !Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized.');
        }

        $colorId = (int)$request->input('color_id');
        $groupName = trim($request->input('group_name'));

        if (!$colorId) {
            return back()->with('error', 'Please select a valid shade to add.');
        }

        // Check non-repetition: Shade cannot belong to another group for this product!
        $existingOtherGroup = ProductAttributes::where('product_id', $product->id)
            ->where('color', $colorId)
            ->where('group_name', '!=', $groupName)
            ->whereNotNull('group_name')
            ->first();

        if ($existingOtherGroup) {
            return back()->with('error', "This shade already belongs to group '{$existingOtherGroup->group_name}'. Shades cannot be repeated across multiple groups.");
        }

        $pricingService = app(\App\Services\PaintPricingService::class);
        $groups = $pricingService->formatShadeGroupsForProduct($product);

        $targetGroup = null;
        $targetIndex = null;
        foreach ($groups as $idx => $g) {
            if (strcasecmp($g['name'], $groupName) === 0) {
                $targetGroup = $g;
                $targetIndex = $idx;
                break;
            }
        }

        if (!$targetGroup) {
            return back()->with('error', "Group '{$groupName}' not found.");
        }

        // Inherit group pricing and pack sizes for this shade
        $packs = $targetGroup['packs'] ?? [];
        $commissionRate = $pricingService->getEffectiveCommissionRate($product->user_id, null, $product->category_id, null, $product->maincategory_id);
        $isGst = !empty($targetGroup['is_gst_included']) ? 1 : 0;
        $gstRate = !empty($targetGroup['gst_rate']) ? (float)$targetGroup['gst_rate'] : ($product->tax ?: 18.00);

        foreach ($packs as $packId => $pData) {
            $sellerPrice = (float)($pData['seller_price'] ?? 0);
            $displayPrice = $pricingService->calculateCustomerDisplayPrice(
                $sellerPrice,
                (float)$commissionRate,
                (bool)$isGst,
                (float)$gstRate
            );
            $mrp = !empty($pData['mrp']) ? (float)$pData['mrp'] : null;

            ProductAttributes::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'color'      => $colorId,
                    'quantity'   => $packId,
                ],
                [
                    'group_name'      => $groupName,
                    'seller_price'    => $sellerPrice,
                    'price'           => $displayPrice,
                    'oldprice'        => $displayPrice,
                    'commission_rate' => $commissionRate,
                    'pack_litres'     => $pricingService->parsePackLitres($packId),
                    'is_gst_included' => $isGst,
                    'gst_rate'        => $gstRate,
                    'mrp'             => $mrp,
                    'status'          => '1',
                ]
            );
        }

        // Update JSON (moving recently updated group to the end)
        if (!in_array($colorId, $groups[$targetIndex]['shades'])) {
            $groups[$targetIndex]['shades'][] = $colorId;
        }

        $product->update([
            'shade_groups' => $this->serializeGroupsWithRecency($groups, $targetIndex),
        ]);

        $shadeName = Helper::getcolorsnamebyid($colorId);

        \App\Models\ProductReviewHistory::create([
            'product_id'      => $product->id,
            'company_id'      => $product->user?->company?->id ?? 0,
            'seller_user_id'  => Auth::id(),
            'reviewer_id'     => null,
            'action'          => 'seller_added_shade_to_group',
            'previous_status' => $product->approval_status,
            'new_status'      => $product->approval_status,
            'notes'           => "Added shade '{$shadeName}' to group '{$groupName}'.",
            'metadata'        => ['color_id' => $colorId, 'group_name' => $groupName],
        ]);

        return back()->with('success', "Shade '{$shadeName}' added to group '{$groupName}' successfully!");
    }

    /**
     * Seller Action: Remove a shade from a group
     */
    public function removeShadeFromGroup(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        if ($product->user_id != Auth::user()->resolveSellerUserId() && !Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized.');
        }

        $colorId = (int)$request->input('color_id');
        $groupName = trim($request->input('group_name'));

        // Delete attributes for this shade under this group
        ProductAttributes::where('product_id', $product->id)
            ->where('color', $colorId)
            ->where('group_name', $groupName)
            ->delete();

        $pricingService = app(\App\Services\PaintPricingService::class);
        $groups = $pricingService->formatShadeGroupsForProduct($product);

        $rmTargetIndex = null;
        foreach ($groups as $rIdx => &$g) {
            if (strcasecmp($g['name'], $groupName) === 0) {
                $g['shades'] = array_values(array_filter($g['shades'], fn($sid) => (int)$sid !== $colorId));
                $rmTargetIndex = $rIdx;
            }
        }
        unset($g);

        $product->update([
            'shade_groups' => $this->serializeGroupsWithRecency($groups, $rmTargetIndex),
        ]);

        $shadeName = Helper::getcolorsnamebyid($colorId);

        \App\Models\ProductReviewHistory::create([
            'product_id'      => $product->id,
            'company_id'      => $product->user?->company?->id ?? 0,
            'seller_user_id'  => Auth::id(),
            'reviewer_id'     => null,
            'action'          => 'seller_removed_shade_from_group',
            'previous_status' => $product->approval_status,
            'new_status'      => $product->approval_status,
            'notes'           => "Removed shade '{$shadeName}' from group '{$groupName}'.",
            'metadata'        => ['color_id' => $colorId, 'group_name' => $groupName],
        ]);

        return back()->with('success', "Shade '{$shadeName}' removed from group '{$groupName}'.");
    }

    /**
     * Seller Action: Create a new Shade Group on an existing product
     */
    public function createShadeGroup(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        if ($product->user_id != Auth::user()->resolveSellerUserId() && !Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized.');
        }

        $groupName = trim($request->input('group_name'));
        if (empty($groupName)) {
            $groupName = 'Group ' . (ProductAttributes::where('product_id', $product->id)->distinct('group_name')->count('group_name') + 1);
        }

        $shadeIds = array_values(array_filter(array_map('intval', (array)$request->input('shades', []))));
        if (empty($shadeIds)) {
            return back()->with('error', 'Please select at least one shade for the new shade group.');
        }
        $packsData = (array)$request->input('packs', []);
        $isGst = $request->boolean('is_gst_included') || $request->input('is_gst_included') == '1' ? 1 : 0;
        $gstRate = (float)$request->input('gst_rate', $product->tax ?: 18.00);

        // Check non-repetition
        $alreadyAssigned = ProductAttributes::where('product_id', $product->id)
            ->whereIn('color', $shadeIds)
            ->whereNotNull('group_name')
            ->pluck('color')
            ->unique()
            ->all();

        if (!empty($alreadyAssigned)) {
            $names = ShadeCard::whereIn('id', $alreadyAssigned)->pluck('name')->implode(', ');
            return back()->with('error', "The following shades are already assigned to another group: {$names}. A shade cannot belong to multiple groups.");
        }

        $pricingService = app(\App\Services\PaintPricingService::class);
        $commissionRate = $pricingService->getEffectiveCommissionRate($product->user_id, null, $product->category_id, null, $product->maincategory_id);

        $packLitresCache = [];
        $rowsToInsert = [];
        foreach ($shadeIds as $colorId) {
            foreach ($packsData as $packId => $pData) {
                $sellerPrice = (float)($pData['seller_price'] ?? 0);
                if ($sellerPrice <= 0) {
                    continue;
                }
                $packKey = (string)$packId;
                if (!array_key_exists($packKey, $packLitresCache)) {
                    $packLitresCache[$packKey] = $pricingService->parsePackLitres($packId);
                }
                $displayPrice = $pricingService->calculateCustomerDisplayPrice(
                    $sellerPrice,
                    (float)$commissionRate,
                    (bool)$isGst,
                    (float)$gstRate
                );
                $mrp = !empty($pData['mrp']) && is_numeric($pData['mrp']) ? (float)$pData['mrp'] : null;

                $rowsToInsert[] = [
                    'product_id'      => $product->id,
                    'color'           => $colorId,
                    'quantity'        => $packId,
                    'group_name'      => $groupName,
                    'seller_price'    => $sellerPrice,
                    'price'           => $displayPrice,
                    'oldprice'        => $displayPrice,
                    'commission_rate' => $commissionRate,
                    'pack_litres'     => $packLitresCache[$packKey],
                    'is_gst_included' => $isGst,
                    'gst_rate'        => $gstRate,
                    'mrp'             => $mrp,
                    'status'          => '1',
                ];
            }
        }
        if (empty($rowsToInsert)) {
            return back()->with('error', 'Please enter a valid Factory Price (> 0) for at least one pack size to create the shade group.');
        }
        foreach (array_chunk($rowsToInsert, 250) as $chunk) {
            ProductAttributes::insert($chunk);
        }

        $product->unsetRelation('product_attributes');
        $newGroups = $pricingService->formatShadeGroupsForProduct($product);
        $createdIdx = null;
        foreach ($newGroups as $nIdx => $ng) {
            if (strcasecmp($ng['name'], $groupName) === 0) {
                $createdIdx = $nIdx;
            }
        }
        $product->update([
            'shade_groups' => $this->serializeGroupsWithRecency($newGroups, $createdIdx),
        ]);

        if ($isGst) {
            $gstUpdate = [
                'approval_status'  => 'pending_review',
                'status'           => 'Deactive',
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'has_gst_included')) {
                $gstUpdate['has_gst_included'] = 1;
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'submitted_at')) {
                $gstUpdate['submitted_at'] = now();
            }
            $product->update($gstUpdate);
        }

        \App\Models\ProductReviewHistory::create([
            'product_id'      => $product->id,
            'company_id'      => $product->user?->company?->id ?? 0,
            'seller_user_id'  => Auth::id(),
            'reviewer_id'     => null,
            'action'          => 'seller_created_shade_group',
            'previous_status' => $product->approval_status,
            'new_status'      => $product->approval_status,
            'notes'           => "Created new shade group '{$groupName}' with " . count($shadeIds) . " shade(s).",
            'metadata'        => [
                'group_name' => $groupName,
                'shades'     => $shadeIds,
                'gst_rate'   => $gstRate,
            ],
        ]);

        return back()->with('success', "New shade group '{$groupName}' created successfully!");
    }

    /**
     * Seller Action: Add, Edit/Swap, or Remove a Pack Size column on an existing Shade Group.
     */
    public function manageGroupSize(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        if ($product->user_id != Auth::user()->resolveSellerUserId() && !Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized.');
        }

        $action = $request->input('action');
        $groupName = trim((string) $request->input('group_name'));
        $groupId = $request->input('group_id');

        $pricingService = app(\App\Services\PaintPricingService::class);
        $groups = $pricingService->formatShadeGroupsForProduct($product);

        $targetGroup = null;
        $targetIndex = null;
        foreach ($groups as $idx => $g) {
            if (($groupId && ($g['group_id'] ?? '') === $groupId) || strcasecmp($g['name'], $groupName) === 0) {
                $targetGroup = $g;
                $targetIndex = $idx;
                break;
            }
        }

        if (!$targetGroup) {
            return back()->with('error', "Shade group '{$groupName}' not found.");
        }

        $shadeIds = (array) ($targetGroup['shades'] ?? []);
        if (empty($shadeIds)) {
            return back()->with('error', "Please assign at least one shade to '{$groupName}' first.");
        }

        $commissionRate = $pricingService->getEffectiveCommissionRate(
            $product->user_id,
            null,
            $product->category_id,
            null,
            $product->maincategory_id
        );
        $isGst = !empty($targetGroup['is_gst_included']) ? 1 : 0;
        $gstRate = !empty($targetGroup['gst_rate']) ? (float) $targetGroup['gst_rate'] : (float) ($product->tax ?: 18.00);

        if ($action === 'add_size') {
            $newPackId = (int) $request->input('new_pack_id');
            if ($newPackId <= 0 || !BoxPacking::find($newPackId)) {
                return back()->with('error', 'Please select a valid pack size.');
            }
            if (isset($targetGroup['packs'][$newPackId])) {
                return back()->with('error', 'This size already exists in the selected shade group.');
            }

            $sellerPrice = max(0, (float) $request->input('seller_price', 0));
            $mrp = $request->filled('mrp') && is_numeric($request->input('mrp'))
                ? round((float) $request->input('mrp'), 2)
                : null;
            $displayPrice = $pricingService->calculateCustomerDisplayPrice($sellerPrice, (float) $commissionRate, (bool) $isGst, $gstRate);
            $packLitres = $pricingService->parsePackLitres($newPackId);

            foreach ($shadeIds as $shadeId) {
                ProductAttributes::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'color'      => $shadeId,
                        'quantity'   => $newPackId,
                    ],
                    [
                        'group_name'      => $targetGroup['name'],
                        'seller_price'    => $sellerPrice,
                        'price'           => $displayPrice,
                        'oldprice'        => $mrp ?: $displayPrice,
                        'commission_rate' => $commissionRate,
                        'pack_litres'     => $packLitres,
                        'is_gst_included' => $isGst,
                        'gst_rate'        => $gstRate,
                        'mrp'             => $mrp,
                        'status'          => '1',
                    ]
                );
            }

            $packName = Helper::getboxpackingnamebyid($newPackId);
            $groups[$targetIndex]['packs'][$newPackId] = [
                'pack_id'      => $newPackId,
                'pack_name'    => $packName,
                'seller_price' => $sellerPrice,
                'price'        => $displayPrice,
                'mrp'          => $mrp,
            ];
            $msg = "Added size '{$packName}' to '{$targetGroup['name']}'.";
        } elseif ($action === 'edit_size') {
            $oldPackId = (int) $request->input('old_pack_id');
            $newPackId = (int) $request->input('new_pack_id');
            if ($oldPackId <= 0 || $newPackId <= 0 || !BoxPacking::find($newPackId)) {
                return back()->with('error', 'Please select a valid replacement pack size.');
            }
            if ($oldPackId === $newPackId) {
                return back()->with('warning', 'The selected size is already assigned.');
            }
            if (isset($targetGroup['packs'][$newPackId])) {
                return back()->with('error', 'Target size already exists in this shade group. Remove or update it directly instead.');
            }

            $newPackLitres = $pricingService->parsePackLitres($newPackId);
            ProductAttributes::where('product_id', $product->id)
                ->whereIn('color', $shadeIds)
                ->where('quantity', $oldPackId)
                ->update([
                    'quantity'    => $newPackId,
                    'pack_litres' => $newPackLitres,
                ]);

            $oldPackData = $groups[$targetIndex]['packs'][$oldPackId] ?? ['seller_price' => 0, 'price' => 0, 'mrp' => null];
            unset($groups[$targetIndex]['packs'][$oldPackId]);
            $newPackName = Helper::getboxpackingnamebyid($newPackId);
            $oldPackData['pack_id'] = $newPackId;
            $oldPackData['pack_name'] = $newPackName;
            $groups[$targetIndex]['packs'][$newPackId] = $oldPackData;
            $msg = "Updated size to '{$newPackName}' in '{$targetGroup['name']}'.";
        } elseif ($action === 'remove_size') {
            $packId = (int) $request->input('pack_id');
            if (count($targetGroup['packs'] ?? []) <= 1) {
                return back()->with('error', 'At least one size must remain in a shade group.');
            }

            ProductAttributes::where('product_id', $product->id)
                ->whereIn('color', $shadeIds)
                ->where('quantity', $packId)
                ->delete();

            $packName = Helper::getboxpackingnamebyid($packId);
            unset($groups[$targetIndex]['packs'][$packId]);
            $msg = "Removed size '{$packName}' from '{$targetGroup['name']}'.";
        } else {
            return back()->with('error', 'Unsupported size action.');
        }

        if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'shade_groups')) {
            $groups[$targetIndex]['packs'] = Helper::sortPackArraySmallToHigh($groups[$targetIndex]['packs'] ?? []);
            $product->update([
                'shade_groups' => $this->serializeGroupsWithRecency($groups, $targetIndex),
            ]);
        }

        \App\Models\ProductReviewHistory::create([
            'product_id'      => $product->id,
            'company_id'      => $product->user?->company?->id ?? 0,
            'seller_user_id'  => Auth::id(),
            'reviewer_id'     => Auth::user()->isAdmin() ? Auth::id() : null,
            'action'          => 'seller_updated_group_sizes',
            'previous_status' => $product->approval_status,
            'new_status'      => $product->approval_status,
            'notes'           => $msg,
            'metadata'        => $request->only(['action', 'group_name', 'old_pack_id', 'new_pack_id', 'pack_id']),
        ]);

        return back()->with('success', $msg);
    }

    /**
     * Serialize shade groups preserving metadata, sorting packs small-to-high,
     * stamping the modified group's microsecond timestamp, and placing it last.
     */
    private function serializeGroupsWithRecency(array $groups, ?int $touchedIndex = null): array
    {
        $nowIso = now()->format('Y-m-d\TH:i:s.uP');
        $serialized = [];
        $touchedEntry = null;

        foreach (array_values($groups) as $idx => $g) {
            $entry = [
                'group_id'        => $g['group_id'] ?? ('group_' . ($idx + 1)),
                'name'            => $g['name'],
                'shades'          => array_values((array) ($g['shades'] ?? [])),
                'is_gst_included' => !empty($g['is_gst_included']) ? 1 : 0,
                'gst_rate'        => $g['gst_rate'] ?? 18,
                'packs'           => Helper::sortPackArraySmallToHigh((array) ($g['packs'] ?? [])),
                'updated_at'      => ($touchedIndex !== null && $idx === $touchedIndex)
                    ? $nowIso
                    : ($g['updated_at'] ?? null),
            ];

            if ($touchedIndex !== null && $idx === $touchedIndex) {
                $touchedEntry = $entry;
            } else {
                $serialized[] = $entry;
            }
        }

        if ($touchedEntry !== null) {
            $serialized[] = $touchedEntry;
        }

        return \App\Services\PaintPricingService::sortGroupsRecentlyUpdatedLast($serialized);
    }
     public function productdetail(Request $request){ 
         $rt=array();$rmn["sellerdetail"]=array();
         $rmn = Product::where("id",$request->get('productid'))->first();
         if (!$rmn) {
             return response()->json(['status' => false, 'message' => 'Product not found'], 404);
         }

         $caller = auth('sanctum')->user() ?? auth()->user();
         $canViewInternalPricing = $caller && ($caller->isAdmin() || (int)$caller->id === (int)$rmn->user_id);

         $companyActive = Company::active()->where('user_id', $rmn->user_id)->exists();
         $productActive = in_array(strtolower(trim((string) $rmn->status)), ['active', '1'], true);
         if ((!$companyActive || !$productActive) && !$canViewInternalPricing) {
             return response()->json(['status' => false, 'message' => 'This company or product is currently unavailable'], 404);
         }

         $catalogueType = \App\Services\CategoryTemplateService::resolveCatalogueType(
             (int) ($rmn->maincategory_id ?? 0),
             (int) ($rmn->category_id ?? 0),
             null,
             null,
             $rmn->catalogue_type ?? null
         );
         $templateConfig = \App\Services\CategoryTemplateService::getTemplateConfig($catalogueType);
         $rmn['catalogue_type'] = $catalogueType;
         $rmn['catalogue_label'] = $templateConfig['label'];
         $rmn['supports_shades'] = $templateConfig['supports_shades'];
         $rmn['size_column_label'] = $templateConfig['ui_labels']['size_label'] ?? 'Pack Size';
         $rmn['pcs_column_label'] = $templateConfig['ui_labels']['pcs_label'] ?? 'Pcs / Box';
         $rmn['spec_items'] = \App\Services\CategoryTemplateService::formatSpecItemsForDisplay($catalogueType, $rmn->category_specifications ?? null);

         $images = [];
         $primaryRaw = trim((string) ($rmn->image ?? ''));
         $isPlaceholder = static fn (string $path): bool => $path === '' || in_array(strtolower(basename($path)), ['default.png', 'default.jpg', 'default.jpeg', 'placeholder.png'], true);
         if (!$isPlaceholder($primaryRaw)) {
             $images[] = $primaryRaw;
         }
         $decodedGallery = $rmn->multipleimages;
         if (is_string($decodedGallery)) {
             $decodedGallery = json_decode($decodedGallery, true) ?: [];
         }
         if (is_array($decodedGallery)) {
             foreach ($decodedGallery as $gItem) {
                 $gPath = trim((string) $gItem);
                 if (!$isPlaceholder($gPath)) {
                     $images[] = $gPath;
                 }
             }
         }
         if (empty($images) && $primaryRaw !== '') {
             $images[] = $primaryRaw;
         }
         // Map to full universal URLs and deduplicate so mobile app slider displays every product photo
         $rmn['multipleimages'] = array_values(array_unique(array_filter(array_map([Helper::class, 'imageUrl'], $images))));
         $rmn['image'] = Helper::imageUrl($rmn->image);
             $reqColorId = $request->get('colorid');
             if ($reqColorId !== null && $reqColorId !== '' && (string) $reqColorId !== '0') {
                 $attribute = ProductAttributes::where("product_id", $request->get('productid'))->where("color", $reqColorId)->get();
             } else {
                 $attribute = collect();
             }
              if ($attribute->isEmpty()) {
                  $firstColor = ProductAttributes::where("product_id", $request->get('productid'))->value('color');
                  if ($firstColor) {
                      $attribute = ProductAttributes::where("product_id", $request->get('productid'))->where("color", $firstColor)->get();
                  } else {
                      $attribute = ProductAttributes::where("product_id", $request->get('productid'))->get();
                  }
              }
              foreach($attribute as $atrbt){
                   $color = (!empty($atrbt->color) && (int)$atrbt->color > 0) ? ShadeCard::where("id",$atrbt->color)->first() : null;
                   $sbm['color']=$color ? $color->name : '';
                   $sbm['hexcode']=$color ? $color->hexcode : '';
                   $quantity=BoxPacking::where("id",$atrbt->quantity)->first();
                   $packName = Helper::formatSizeInchMm(trim((string) ($atrbt->variant_label ?: ($quantity ? $quantity->name : ''))));
                   $pcsCount = (!empty($atrbt->pcs_per_box) && (int)$atrbt->pcs_per_box > 0)
                       ? (int)$atrbt->pcs_per_box
                       : ($quantity ? (int)$quantity->pcs : 1);
                   $sbm['boxpacking']=$packName;
                   $sbm['quantity']=$pcsCount;
                   $sbm['size_inch']=$atrbt->size_inch ?? null;
                   $sbm['size_mm']=$atrbt->size_mm ?? null;
                   $sbm['variant_spec']=$atrbt->variant_spec ?? null;
                   $sbm['item_code']=$atrbt->item_code ?? null;
                   $sbm['pack_litres']=$atrbt->pack_litres ?: 1.0;
                   if ($canViewInternalPricing) {
                       $sbm['seller_price'] = $atrbt->seller_price ?: $atrbt->price;
                   }
                   $sbm['price']=(float)$atrbt->price;
                   $sbm['oldprice']=(float)$atrbt->oldprice;
                   $sbm['attributeid']=$atrbt->id;
                   array_push($rt,$sbm);
              }
              usort($rt, static function (array $a, array $b): int {
                  return Helper::comparePackSize($a['boxpacking'] ?? '', $a['quantity'] ?? 1, $b['boxpacking'] ?? '', $b['quantity'] ?? 1, false);
              });
              $rmn['attributes'] = $rt;
              /////////////////seller detail (confidential contact info restricted to authenticated admin/owner)
              $sellerdetail = Company::with('user:id,profilephoto')->where("user_id",$rmn->user_id)->first();
              $isPurchasable = $sellerdetail ? $sellerdetail->isPurchaseAllowed() : true;
              $rmn['is_purchasable'] = $isPurchasable;
              $srh["company_id"] = $sellerdetail ? (int)$sellerdetail->id : 0;
              $srh["name"] =  $sellerdetail ? $sellerdetail->name : '';
              if ($canViewInternalPricing) {
                  $srh["email"] =  $sellerdetail ? $sellerdetail->email : '';
                  $srh["mobile"] =  $sellerdetail ? $sellerdetail->mobile : '';
              }
              $srh["city"] =  $sellerdetail ? $sellerdetail->city : '';
              $srh["photo"] =  $sellerdetail ? ($sellerdetail->preferredLogoOrPhotoPath() ?: $sellerdetail->photo) : '';
              $srh["logo"] =  $sellerdetail ? $sellerdetail->preferredLogoOrPhotoPath() : '';
              $srh["is_purchasable"] = $isPurchasable;
              $rmn['sellerdetail'] = $srh;
              
              ////////////////product reviews
              $revary = $related = array();
              $reviewlist = ProductReviews::where("product_id",$request->get('productid'))->whereIn("status", ["Active", "active", "1"])->get();
              foreach($reviewlist as $review){
                  $custmr = Customer::where("id",$review->customer_id)->first();
                  if(!empty($custmr)){
                  $rw["customername"] = $custmr->name;
                  $rw["customerimage"] = $custmr->image;
                  $rw["review"] = $review->review;
                  $rw["rating"] = $review->rating;
                  $rw["date"] = $review->created_at; 
                  array_push($revary,$rw);
                  }
              }
              $rmn["reviewlist"] = $revary;
              ///////////is customer cable to post review
               $rmn["postreview"]=true;
               $rmn["wishlist"]=false;
                $wihl = DB::table("wishlist")->where("userid",$request->get('userid'))->where("productid",$request->get('productid'))->first();
                if(!empty($wihl)){ $rmn["wishlist"]=true; }
                ///////////related product/////
               $relatedpr = Product::where("user_id",$rmn->user_id)->where("id","!=",$rmn->id)->orderby("id","desc")->limit(5)->get();
               foreach($relatedpr as $rel){
                   $rlt['id'] = $rel->id;
                   $rlt['name'] = $rel->name;
                   $rlt['image'] = $rel->image;
                   $price = ProductAttributes::where("product_id",$rel->id)->orderby('price','asc')->first();
                   $rlt['color']= $price ? Helper::getcolorsnamebyid($price->color) : '';
                   $rlt['colorid']= $price ? $price->color : 0;
                   $quantity= $price ? BoxPacking::where("id",$price->quantity)->first() : null;
                   $qtyName = trim((string)($quantity ? $quantity->name : ''));
                   $packPcs = ($quantity && (int)$quantity->pcs > 0) ? (int)$quantity->pcs : null;
                   $numPrice = $price ? round((float)$price->price, 2) : 0;
                   $formattedPrice = number_format($numPrice, 2, '.', '');
                   $rlt['price'] = $price ? ('₹' . $formattedPrice) : '';
                   $rlt['unit_price'] = $price ? $numPrice : null;
                   $rlt['pack_size'] = $qtyName !== '' ? $qtyName : null;
                   $rlt['pack_pcs'] = $packPcs;
                   $rlt['is_purchasable'] = $isPurchasable;
                   array_push($related,$rlt);
               }
              $rmn["relatedproductlist"] = $related;
                if($request->get('colorid')!==''){
                    $list=ShadeCard::where("id",$request->get('colorid'))->first();
                         $rmn['colordetail']= $list;
                }
          return response()->json(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$rmn]);
      }
     public function productattributeprice(Request $request){ 
          $attribute = ProductAttributes::where("product_id",$request->get('productid'));
          if($request->get('color')!=''){
             $attribute = $attribute->where("color",$request->get('color'));
          }
          if($request->get('quantity')!=''){
             $attribute = $attribute->where("quantity",$request->get('quantity'));
          }
          $attribute = $attribute->first();
          
          if ($attribute && empty($attribute->seller_price)) {
              $attribute->seller_price = $attribute->price;
          }
          
          return response()->json(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$attribute]);
      }
     
     public function update(Request $request, $id)
{ 
    // 1. Find your product/detail record
    $detail = Product::findOrFail($id);

    // 2. Initialize array with existing images that the user DID NOT delete
    $finalImages = (array) $request->input('current_images', []);

    // Optional: If you want to delete removed files completely from your server disk storage:
    if (!empty($detail->multipleimages)) {
        $oldImages = is_array($detail->multipleimages)
            ? $detail->multipleimages
            : (json_decode((string) $detail->multipleimages, true) ?: []);
        // Find which images were deleted by comparing arrays
        $deletedImages = array_diff($oldImages, $finalImages);
        
        foreach ($deletedImages as $deletedImage) {
            // Adjust the disk and path depending on your setup
            // if (Storage::disk('public')->exists($deletedImage)) {
            //     Storage::disk('public')->delete($deletedImage);
            // }
        }
    }

    $fnlimgs = in_array($detail->image, $finalImages, true)
        ? $detail->image
        : (!empty($finalImages) ? reset($finalImages) : ($detail->home_image ?: 'default.png'));

    // 3. Process and upload NEW images if any were added
    if ($request->hasFile('new_images')) {
        foreach ($request->file('new_images') as $file) {
            $savedPath = ProductImageService::saveUploadedProductImage($file);
            if ($savedPath) {
                $finalImages[] = $savedPath;
                $fnlimgs = $savedPath;
            }
        }
    }

    // 4. Save back to the database as a JSON string
    $detail->multipleimages = array_values($finalImages);
    $detail->image = $fnlimgs;

    if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'home_image')) {
        if ($request->hasFile('home_image')) {
            $savedHome = ProductImageService::saveUploadedProductImage($request->file('home_image'), 'home_');
            if ($savedHome) {
                $detail->home_image = $savedHome;
            }
        } elseif ($request->filled('home_image_choice')) {
            $detail->home_image = $request->input('home_image_choice');
        }
    }

    if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'show_on_home')) {
        if ($request->has('show_on_home')) {
            $detail->show_on_home = $request->show_on_home ? 1 : 0;
        }
    }

    if ($request->filled('name')) {
        $detail->name = $request->name;
    }
    if ($request->filled('brand')) {
        $detail->brand_id = $request->brand;
    }
    if ($request->filled('maincategory')) {
        $detail->maincategory_id = $request->maincategory;
    }
    if ($request->filled('category')) {
        $detail->category_id = $request->category;
    }
    if ($request->filled('status')) {
        $st = (string)$request->status;
        $detail->status = ($st === '1' || strtolower($st) === 'active') ? 'Active' : 'Deactive';
    }
    if ($request->has('details')) {
        $detail->description = $request->details;
    }
    if ($request->has('hsncode')) {
        $detail->hsncode = $request->hsncode;
    }
    if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'catalogue_type')) {
        $detail->catalogue_type = \App\Services\CategoryTemplateService::resolveCatalogueType(
            (int) ($detail->maincategory_id ?? 0),
            (int) ($detail->category_id ?? 0),
            null,
            null,
            $request->input('catalogue_type', $detail->catalogue_type ?? null)
        );
    }
    if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'category_specifications') && $request->has('category_specs')) {
        $incomingSpecs = array_filter(
            (array) $request->input('category_specs', []),
            static fn ($v) => $v !== null && trim((string) $v) !== ''
        );
        $detail->category_specifications = $incomingSpecs;
    }
    $detail->save();

    return redirect()->back()->with('success', 'Product details and images updated successfully!');
}
 public function destroyFilter($id)
{
        $filter =  DB::table("product_attributes")->find($id);
        DB::table("product_attributes")->where('id', $id)->delete();
         

        // 3. Redirect back with a success message
        return redirect()->back()->with('success', 'Product variant deleted successfully.');

}
}
