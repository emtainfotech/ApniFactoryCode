<?php

namespace App\Http\Controllers;

use App\Models\ProductAttributes;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use DB;
class ProductAttributesController extends Controller
{
    
 public function updateattributeprice(Request $request){
     $id = $request->aid;
     $attr = ProductAttributes::find($id);
     if (!$attr) {
         return response()->json(['status' => false, 'message' => 'Variant not found'], 404);
     }

     $product = Product::find($attr->product_id);
     $pricingService = app(\App\Services\PaintPricingService::class);
     $commissionRate = $pricingService->getEffectiveCommissionRate(
         $product?->user_id ?? auth()->id(),
         null,
         $product?->category_id,
         null,
         $product?->maincategory_id
     );

     $rawSellerPrice = $request->input('seller_price');
     $rawDisplayPrice = $request->input('price');

     // If seller price wasn't passed directly, try price
     if (($rawSellerPrice === null || $rawSellerPrice === '') && ($rawDisplayPrice !== null && $rawDisplayPrice !== '')) {
         $rawSellerPrice = $rawDisplayPrice;
     }

     // Parse seller price: fallback to current variant price if input was empty
     $sellerPrice = ($rawSellerPrice !== null && $rawSellerPrice !== '') 
         ? (float)$rawSellerPrice 
         : (float)($attr->seller_price ?: $attr->price);

     $isGstIncluded = $request->boolean('is_gst_included') || $request->input('is_gst_included') == '1' || $request->input('is_gst_included') === 1 ? 1 : 0;
     $gstRate = $request->input('gst_rate') !== null && $request->input('gst_rate') !== ''
         ? (float)$request->input('gst_rate')
         : (float)($attr->gst_rate ?: ($product?->tax ?? 18.00));

     // Calculate display price using proper GST deduction (when GST included) + commission
     $displayPrice = $pricingService->calculateCustomerDisplayPrice(
         $sellerPrice,
         (float)$commissionRate,
         (bool)$isGstIncluded,
         (float)$gstRate
     );

     // Optional size (BoxPacking) update
     $newPackingId = $request->input('packing_id');
     if ($newPackingId !== null && $newPackingId !== '' && (int)$newPackingId !== (int)$attr->quantity) {
         $newPackingInt = (int)$newPackingId;
         $duplicate = ProductAttributes::where('product_id', $attr->product_id)
             ->where('color', $attr->color)
             ->where('quantity', $newPackingInt)
             ->where('id', '!=', $attr->id)
             ->exists();
         if ($duplicate) {
             return response()->json([
                 'status' => false,
                 'message' => 'A variant with this Shade and Pack Size already exists on this product.',
             ], 422);
         }
     }
     $mrp = $request->input('mrp', null);
     if ($mrp !== null && $mrp !== '') {
         $mrp = (float)$mrp;
     } else {
         $mrp = null;
     }

     $updateData = ['price' => $displayPrice];
     if ($newPackingId !== null && $newPackingId !== '' && (int)$newPackingId !== (int)$attr->quantity) {
         $updateData['quantity'] = (int)$newPackingId;
         $updateData['pack_litres'] = $pricingService->parsePackLitres((int)$newPackingId);
     }
     if (Schema::hasColumn('product_attributes', 'seller_price')) {
         $updateData['seller_price'] = $sellerPrice;
     }
     if (Schema::hasColumn('product_attributes', 'is_gst_included')) {
         $updateData['is_gst_included'] = $isGstIncluded;
     }
     if ($gstRate !== null && Schema::hasColumn('product_attributes', 'gst_rate')) {
         $updateData['gst_rate'] = $gstRate;
     }
     if (Schema::hasColumn('product_attributes', 'mrp')) {
         $updateData['mrp'] = $mrp;
     }
     if (!empty($mrp) && Schema::hasColumn('product_attributes', 'oldprice')) {
         $updateData['oldprice'] = $mrp;
     } elseif (Schema::hasColumn('product_attributes', 'oldprice')) {
         $updateData['oldprice'] = $displayPrice;
     }
     foreach (['variant_label', 'size_inch', 'size_mm', 'variant_spec', 'item_code'] as $metaCol) {
         if ($request->has($metaCol) && Schema::hasColumn('product_attributes', $metaCol)) {
             $updateData[$metaCol] = trim((string) $request->input($metaCol, '')) ?: null;
         }
     }
     if ($request->has('pcs_per_box') && Schema::hasColumn('product_attributes', 'pcs_per_box')) {
         $pcsVal = (int) $request->input('pcs_per_box', 0);
         $updateData['pcs_per_box'] = $pcsVal > 0 ? $pcsVal : null;
     }
     if (
         Schema::hasColumn('product_attributes', 'variant_label') &&
         ($request->has('size_inch') || $request->has('size_mm') || $request->has('variant_spec')) &&
         !$request->filled('variant_label')
     ) {
         $updateData['variant_label'] = \App\Services\CategoryTemplateService::buildVariantLabel(
             $request->input('size_inch', $attr->size_inch ?? null),
             $request->input('size_mm', $attr->size_mm ?? null),
             $request->input('variant_spec', $attr->variant_spec ?? null),
             $attr->boxPacking
         );
     }

     $attr->update($updateData);

     // Log to ProductReviewHistory
     if ($product) {
         $authUser = auth()->user();
         $sellerOwnerId = $product->user_id ?: ($authUser && method_exists($authUser, 'resolveSellerUserId') ? $authUser->resolveSellerUserId() : auth()->id());
         \App\Models\ProductReviewHistory::create([
             'product_id'      => $product->id,
             'company_id'      => $product->user?->company?->id ?? ($authUser?->resolveSellerCompany()?->id ?? 0),
             'seller_user_id'  => $sellerOwnerId,
             'reviewer_id'     => $authUser && $authUser->isAdmin() ? $authUser->id : null,
             'action'          => 'variant_price_updated',
             'previous_status' => $product->approval_status,
             'new_status'      => $isGstIncluded ? 'pending_review' : $product->approval_status,
             'notes'           => "Updated variant SKU #{$id} (Pack: {$attr->quantity}, Shade: {$attr->color}). Factory: ₹{$sellerPrice}, Display: ₹{$displayPrice}" . ($isGstIncluded ? " [GST Incl. {$gstRate}%]" : ''),
             'metadata'        => $updateData,
         ]);
     }

     // If GST is included, route product to admin review bucket
     if ($isGstIncluded) {
         if ($product) {
             $pUpdate = [];
             if (Schema::hasColumn('products', 'has_gst_included')) {
                 $pUpdate['has_gst_included'] = 1;
             }
             if (Schema::hasColumn('products', 'approval_status')) {
                 $pUpdate['approval_status'] = 'pending_review';
             }
             if (Schema::hasColumn('products', 'status')) {
                 $pUpdate['status'] = 'Deactive';
             }
             if (Schema::hasColumn('products', 'submitted_at')) {
                 $pUpdate['submitted_at'] = now();
             }
             if (!empty($pUpdate)) {
                 $product->update($pUpdate);
             }
         }
     }

     return response()->json([
         'status' => true,
         'message' => 'Successfully Updated',
         'is_gst_included' => $isGstIncluded,
         'seller_price' => $sellerPrice,
         'price' => $displayPrice,
         'mrp' => $mrp
     ]);
 }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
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
        $color = $request->input('colorid', 0);
        $packing = $request->input('packingid');
        $proid = $request->input('productid');
        $sellerPrice = (float) $request->input('seller_price', $request->input('price', 0));
        $isGstIncluded = $request->boolean('is_gst_included') || $request->input('is_gst_included') == '1' || $request->input('is_gst_included') === 1 ? 1 : 0;

        $product = Product::find($proid);
        $sizeInch = trim((string) $request->input('size_inch', ''));
        $sizeMm = trim((string) $request->input('size_mm', ''));
        $variantSpec = trim((string) $request->input('variant_spec', ''));
        $itemCode = trim((string) $request->input('item_code', ''));
        $pcsPerBox = max(1, (int) $request->input('pcs_per_box', 1));

        if (empty($packing) && ($sizeInch !== '' || $sizeMm !== '')) {
            $label = \App\Services\CategoryTemplateService::buildVariantLabel($sizeInch, $sizeMm, null);
            $resolvedBox = \App\Services\CategoryTemplateService::resolveOrCreateBoxPacking(
                $label,
                $pcsPerBox,
                $product?->maincategory_id
            );
            $packing = $resolvedBox?->id ?? 0;
        }

        $pricingService = app(\App\Services\PaintPricingService::class);
        $commissionRate = $pricingService->getEffectiveCommissionRate(
            $product?->user_id ?? auth()->id(),
            null,
            $product?->category_id,
            null,
            $product?->maincategory_id
        );
        $gstRate = $request->filled('gst_rate') ? (float) $request->input('gst_rate') : (float) ($product?->tax ?: 18.00);

        $displayPrice = $pricingService->calculateCustomerDisplayPrice(
            $sellerPrice,
            (float) $commissionRate,
            (bool) $isGstIncluded,
            $gstRate
        );
        $mrp = $request->filled('mrp') && is_numeric($request->input('mrp'))
            ? round((float) $request->input('mrp'), 2)
            : $displayPrice;

        $pray = array(
            "product_id" => $proid,
            "color" => $color ?: 0,
            "quantity" => $packing ?: 0,
            "oldprice" => $mrp ?: $displayPrice,
            "price" => $displayPrice,
            "commission_rate" => $commissionRate,
            "pack_litres" => $packing ? $pricingService->parsePackLitres($packing) : 1.0,
            "status" => '1',
        );

        if (Schema::hasColumn('product_attributes', 'seller_price')) {
            $pray['seller_price'] = $sellerPrice;
        }
        if (Schema::hasColumn('product_attributes', 'is_gst_included')) {
            $pray['is_gst_included'] = $isGstIncluded;
        }
        if (Schema::hasColumn('product_attributes', 'gst_rate')) {
            $pray['gst_rate'] = $gstRate;
        }
        if (Schema::hasColumn('product_attributes', 'mrp')) {
            $pray['mrp'] = $mrp;
        }
        if (Schema::hasColumn('product_attributes', 'group_name') && $request->filled('group_name')) {
            $pray['group_name'] = trim((string) $request->input('group_name'));
        }
        if (Schema::hasColumn('product_attributes', 'size_inch') && $sizeInch !== '') {
            $pray['size_inch'] = $sizeInch;
        }
        if (Schema::hasColumn('product_attributes', 'size_mm') && $sizeMm !== '') {
            $pray['size_mm'] = $sizeMm;
        }
        if (Schema::hasColumn('product_attributes', 'pcs_per_box') && $request->filled('pcs_per_box')) {
            $pray['pcs_per_box'] = $pcsPerBox;
        }
        if (Schema::hasColumn('product_attributes', 'variant_spec') && $variantSpec !== '') {
            $pray['variant_spec'] = $variantSpec;
        }
        if (Schema::hasColumn('product_attributes', 'item_code') && $itemCode !== '') {
            $pray['item_code'] = $itemCode;
        }
        if (Schema::hasColumn('product_attributes', 'variant_label') && ($sizeInch !== '' || $sizeMm !== '' || $variantSpec !== '')) {
            $pray['variant_label'] = \App\Services\CategoryTemplateService::buildVariantLabel($sizeInch, $sizeMm, $variantSpec);
        }

        ProductAttributes::insert($pray);

        // If GST is included, route product to admin review bucket
        if ($isGstIncluded) {
            $product = Product::find($proid);
            if ($product) {
                $pUpdate = [];
                if (Schema::hasColumn('products', 'has_gst_included')) {
                    $pUpdate['has_gst_included'] = 1;
                }
                if (Schema::hasColumn('products', 'approval_status')) {
                    $pUpdate['approval_status'] = 'pending_review';
                }
                if (Schema::hasColumn('products', 'status')) {
                    $pUpdate['status'] = 'Deactive';
                }
                if (Schema::hasColumn('products', 'submitted_at')) {
                    $pUpdate['submitted_at'] = now();
                }
                if (!empty($pUpdate)) {
                    $product->update($pUpdate);
                }
            }
        }

        return back()->with('success', 'Product attribute successfully added!');
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\ProductAttributes  $productAttributes
     * @return \Illuminate\Http\Response
     */
    public function show(ProductAttributes $productAttributes)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\ProductAttributes  $productAttributes
     * @return \Illuminate\Http\Response
     */
    public function edit(ProductAttributes $productAttributes)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\ProductAttributes  $productAttributes
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, ProductAttributes $productAttributes)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\ProductAttributes  $productAttributes
     * @return \Illuminate\Http\Response
     */
    public function destroy(ProductAttributes $productAttributes)
    {
        //
    }
}
