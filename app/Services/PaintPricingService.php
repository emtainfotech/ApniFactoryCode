<?php

namespace App\Services;

use App\Models\BoxPacking;
use App\Models\Company;
use App\Models\PaintPriceAdjustment;
use App\Models\Product;
use App\Models\ProductAttributes;
use App\Models\ShadeCard;
use Illuminate\Support\Facades\DB;

class PaintPricingService
{
    /**
     * Parse pack size to litre float value (e.g. '1 L' => 1.0, '4 Ltr' => 4.0, '500 ML' => 0.5, '20 Litres' => 20.0).
     * Falls back to pcs or 1.0.
     */
    public function parsePackLitres($boxPacking): float
    {
        if (is_numeric($boxPacking)) {
            $packing = BoxPacking::find($boxPacking);
        } elseif ($boxPacking instanceof BoxPacking) {
            $packing = $boxPacking;
        } else {
            $packing = null;
        }

        if (!$packing) {
            return 1.00;
        }

        $name = trim($packing->name);

        // Check for Millilitres (ML)
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:ml|millilitre|milliliter)/i', $name, $matches)) {
            return round((float)$matches[1] / 1000, 3);
        }

        // Check for Litres (L / Ltr / Litre / Liter / Litres)
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:l|ltr|ltrs|liter|litre|liters|litres)/i', $name, $matches)) {
            return (float)$matches[1];
        }

        // Check for Kilograms / Grams if applicable
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:kg|kilo|kilogram)/i', $name, $matches)) {
            return (float)$matches[1];
        }
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:gm|g|gram)/i', $name, $matches)) {
            return round((float)$matches[1] / 1000, 3);
        }

        // Fallback to pcs column if positive
        if (!empty($packing->pcs) && $packing->pcs > 0) {
            return (float)$packing->pcs;
        }

        return 1.00;
    }

    /**
     * Get effective commission rate for a seller / product / category / subcategory (default 33.33%).
     * Follows hierarchical precedence: SubCategory -> Category -> MainCategory -> Seller/Company -> Default 33.33%.
     */
    public function getEffectiveCommissionRate($sellerId = null, $productId = null, $categoryId = null, $subcategoryId = null, $maincategoryId = null): float
    {
        // 1. If product provided, load category IDs
        if ($productId) {
            $product = Product::find($productId);
            if ($product) {
                $subcategoryId = $subcategoryId ?: $product->subcategory_id;
                $categoryId = $categoryId ?: $product->category_id;
                $maincategoryId = $maincategoryId ?: $product->maincategory_id;
                $sellerId = $sellerId ?: $product->user_id;
            }
        }

        // 2. Check SubCategory commission
        if ($subcategoryId) {
            $subcat = \App\Models\SubCatgory::find($subcategoryId);
            if ($subcat && $subcat->commission_rate !== null && (float)$subcat->commission_rate >= 0) {
                return (float)$subcat->commission_rate;
            }
            if ($subcat && !$categoryId) {
                $categoryId = $subcat->cid ?: $subcat->category_id;
            }
        }

        // 3. Check Category commission
        if ($categoryId) {
            $cat = \App\Models\Category::find($categoryId);
            if ($cat && $cat->commission_rate !== null && (float)$cat->commission_rate >= 0) {
                return (float)$cat->commission_rate;
            }
            if ($cat && !$maincategoryId) {
                $maincategoryId = $cat->maincategory_id;
            }
        }

        // 4. Check MainCategory commission
        if ($maincategoryId) {
            $mainCat = \App\Models\MainCategory::find($maincategoryId);
            if ($mainCat && $mainCat->commission_rate !== null && (float)$mainCat->commission_rate >= 0) {
                return (float)$mainCat->commission_rate;
            }
        }

        // 5. Check Seller/Company agreed commission
        if ($sellerId) {
            $company = Company::where('user_id', $sellerId)->first();
            if ($company && !empty($company->comission) && (float)$company->comission > 0) {
                return (float)$company->comission;
            }
        }

        return 33.33; // Standard default 33.33%
    }

    /**
     * Extract base Ex-GST factory price using the proper GST back-calculation formula:
     *   Base = EnteredPrice / (1 + gstRate / 100)
     */
    public function extractBaseFactoryPrice(float $enteredFactoryPrice, bool $isGstIncluded = false, float $gstRate = 0.0): float
    {
        if ($enteredFactoryPrice <= 0) {
            return 0.0;
        }
        if ($isGstIncluded && $gstRate > 0) {
            return round($enteredFactoryPrice / (1 + ($gstRate / 100)), 2);
        }
        return round($enteredFactoryPrice, 2);
    }

    /**
     * Calculate customer Display Price:
     * If GST is included in entered Factory Price, deduct GST using proper GST formula first,
     * then apply platform commission on the ex-GST base price.
     *
     * Formula: round((enteredPrice / (1 + gstRate/100)) * (1 + commissionRate/100), 2)
     */
    public function calculateCustomerDisplayPrice(
        float $enteredFactoryPrice,
        float $commissionRate,
        bool $isGstIncluded = false,
        float $gstRate = 0.0
    ): float {
        if ($enteredFactoryPrice <= 0) {
            return 0.0;
        }
        $basePrice = ($isGstIncluded && $gstRate > 0)
            ? ($enteredFactoryPrice / (1 + ($gstRate / 100)))
            : $enteredFactoryPrice;

        return round($basePrice * (1 + ($commissionRate / 100)), 2);
    }

    /**
     * Update all products' display prices when an admin changes a category/maincategory commission rate.
     * Formula: Display Price = round(Factory Price * (1 + new_commission / 100), 2)
     */
    public function syncDisplayPricesForCommissionChange(string $level, int $id, ?float $rate = null, bool $cascade = false): array
    {
        $productQuery = Product::query();

        if ($level === 'main') {
            if ($cascade) {
                $catIds = \App\Models\Category::where('maincategory_id', $id)->orWhere('mid', $id)->pluck('id')->toArray();
                $productQuery->where(function ($q) use ($id, $catIds) {
                    $q->where('maincategory_id', $id)
                      ->orWhereIn('category_id', $catIds);
                });
            } else {
                $productQuery->where('maincategory_id', $id);
            }
        } elseif ($level === 'category') {
            if ($cascade) {
                $subcatIds = \App\Models\SubCatgory::where('category_id', $id)->orWhere('cid', $id)->pluck('id')->toArray();
                $productQuery->where(function ($q) use ($id, $subcatIds) {
                    $q->where('category_id', $id)
                      ->orWhereIn('subcategory_id', $subcatIds);
                });
            } else {
                $productQuery->where('category_id', $id);
            }
        } elseif ($level === 'subcategory') {
            $productQuery->where('subcategory_id', $id);
        } elseif ($level === 'company') {
            $company = \App\Models\Company::find($id);
            if ($company) {
                $productQuery->where('user_id', $company->user_id);
            }
        }

        $products = $productQuery->with('product_attributes')->get();

        $updatedProductsCount = 0;
        $updatedSkusCount = 0;

        foreach ($products as $product) {
            $effectiveRate = $this->getEffectiveCommissionRate(
                $product->user_id,
                $product->id,
                $product->category_id,
                $product->subcategory_id,
                $product->maincategory_id
            );

            $hasUpdates = false;
            foreach ($product->product_attributes as $attr) {
                $factoryPrice = $attr->seller_price;
                if ($factoryPrice === null || $factoryPrice <= 0) {
                    $factoryPrice = $attr->oldprice ?: $attr->price;
                }

                if ($factoryPrice > 0) {
                    $isGstAttr = !empty($attr->is_gst_included) && ((int) $attr->is_gst_included === 1 || $attr->is_gst_included === '1');
                    $gstAttrRate = !empty($attr->gst_rate) ? (float) $attr->gst_rate : (float) ($product->tax ?: 18.00);
                    $newDisplayPrice = $this->calculateCustomerDisplayPrice(
                        (float) $factoryPrice,
                        (float) $effectiveRate,
                        $isGstAttr,
                        $gstAttrRate
                    );

                    $attrUpdates = [
                        'price' => $newDisplayPrice,
                    ];
                    if (\Illuminate\Support\Facades\Schema::hasColumn('product_attributes', 'seller_price') && empty($attr->seller_price)) {
                        $attrUpdates['seller_price'] = $factoryPrice;
                    }

                    $attr->update($attrUpdates);
                    $updatedSkusCount++;
                    $hasUpdates = true;
                }
            }

            if ($hasUpdates) {
                $updatedProductsCount++;
            }
        }

        return [
            'products_updated' => $updatedProductsCount,
            'skus_updated'     => $updatedSkusCount,
        ];
    }

    /**
     * Query SKUs matching the provided scope.
     *
     * $scope format:
     * [
     *   'type' => 'family'|'shades'|'packings'|'skus',
     *   'shades' => [1, 2, ...],
     *   'packings' => [1, 2, ...],
     *   'skus' => [101, 102, ...]
     * ]
     */
    public function getScopedSkus(int $productId, array $scope = [])
    {
        $query = ProductAttributes::where('product_id', $productId);

        $scopeType = $scope['type'] ?? 'family';

        if ($scopeType === 'shades' && !empty($scope['shades'])) {
            $query->whereIn('color', (array)$scope['shades']);
        } elseif ($scopeType === 'packings' && !empty($scope['packings'])) {
            $query->whereIn('quantity', (array)$scope['packings']);
        } elseif ($scopeType === 'skus' && !empty($scope['skus'])) {
            $query->whereIn('id', (array)$scope['skus']);
        }

        return $query->get();
    }

    /**
     * Calculate non-persisted preview for proposed price adjustments.
     */
    public function calculatePreview(
        int $productId,
        string $adjustmentType,
        float $adjustmentValue,
        array $scope = []
    ): array {
        $skus = $this->getScopedSkus($productId, $scope);
        $product = Product::findOrFail($productId);
        $commissionRate = $this->getEffectiveCommissionRate($product->user_id, $productId);

        $previewItems = [];
        $totalOldSellerPrice = 0;
        $totalNewSellerPrice = 0;

        foreach ($skus as $sku) {
            $packLitres = $sku->pack_litres && (float)$sku->pack_litres > 0
                ? (float)$sku->pack_litres
                : $this->parsePackLitres($sku->quantity);

            // Seller factory price (fallback to price / 1.25 if seller_price not set)
            $currentSellerPrice = $sku->seller_price !== null && (float)$sku->seller_price > 0
                ? (float)$sku->seller_price
                : ((float)$sku->price > 0 ? round((float)$sku->price / (1 + ($commissionRate / 100)), 2) : 0);

            $currentCustomerPrice = (float)$sku->price > 0
                ? (float)$sku->price
                : round($currentSellerPrice * (1 + ($commissionRate / 100)), 2);

            $newSellerPrice = $currentSellerPrice;
            $appliedDelta = 0;

            switch (strtolower($adjustmentType)) {
                case 'per_litre':
                case 'per_liter':
                    $appliedDelta = $adjustmentValue * $packLitres;
                    $newSellerPrice = max(0, $currentSellerPrice + $appliedDelta);
                    break;

                case 'percentage':
                    $appliedDelta = $currentSellerPrice * ($adjustmentValue / 100);
                    $newSellerPrice = max(0, $currentSellerPrice + $appliedDelta);
                    break;

                case 'fixed':
                    $appliedDelta = $adjustmentValue;
                    $newSellerPrice = max(0, $currentSellerPrice + $appliedDelta);
                    break;
            }

            $newSellerPrice = round($newSellerPrice, 2);
            $newCustomerPrice = round($newSellerPrice * (1 + ($commissionRate / 100)), 2);

            $shade = ShadeCard::find($sku->color);
            $packing = BoxPacking::find($sku->quantity);

            $previewItems[] = [
                'sku_id'                 => $sku->id,
                'shade_id'               => $sku->color,
                'shade_name'             => $shade ? $shade->name : ('Shade #' . $sku->color),
                'hexcode'                => $shade ? $shade->hexcode : '#CCCCCC',
                'packing_id'             => $sku->quantity,
                'packing_name'           => $packing ? $packing->name : ('Pack #' . $sku->quantity),
                'pack_litres'            => $packLitres,
                'old_seller_price'       => $currentSellerPrice,
                'new_seller_price'       => $newSellerPrice,
                'adjustment_delta'       => round($newSellerPrice - $currentSellerPrice, 2),
                'old_customer_price'     => $currentCustomerPrice,
                'new_customer_price'     => $newCustomerPrice,
                'commission_rate'        => $commissionRate,
            ];

            $totalOldSellerPrice += $currentSellerPrice;
            $totalNewSellerPrice += $newSellerPrice;
        }

        return [
            'product_id'             => $productId,
            'product_name'           => $product->name,
            'adjustment_type'        => $adjustmentType,
            'adjustment_value'       => $adjustmentValue,
            'scope'                  => $scope,
            'commission_rate'        => $commissionRate,
            'affected_count'         => count($previewItems),
            'total_old_seller_price' => round($totalOldSellerPrice, 2),
            'total_new_seller_price' => round($totalNewSellerPrice, 2),
            'items'                  => $previewItems,
        ];
    }

    /**
     * Apply confirmed bulk price adjustment atomically inside a DB transaction.
     */
    public function applyAdjustment(
        int $productId,
        string $adjustmentType,
        float $adjustmentValue,
        array $scope = [],
        $userId = null
    ): array {
        $preview = $this->calculatePreview($productId, $adjustmentType, $adjustmentValue, $scope);

        if (empty($preview['items'])) {
            return [
                'success' => false,
                'message' => 'No SKUs matched the selected scope.',
                'affected_count' => 0,
            ];
        }

        return DB::transaction(function () use ($productId, $adjustmentType, $adjustmentValue, $scope, $userId, $preview) {
            foreach ($preview['items'] as $item) {
                ProductAttributes::where('id', $item['sku_id'])->update([
                    'oldprice'        => $item['old_customer_price'],
                    'seller_price'    => $item['new_seller_price'],
                    'price'           => $item['new_customer_price'],
                    'commission_rate' => $item['commission_rate'],
                    'pack_litres'     => $item['pack_litres'],
                ]);
            }

            $audit = PaintPriceAdjustment::create([
                'user_id'          => $userId,
                'product_id'       => $productId,
                'adjustment_type'  => $adjustmentType,
                'adjustment_value' => $adjustmentValue,
                'scope_type'       => $scope['type'] ?? 'family',
                'scope_json'       => $scope,
                'affected_count'   => count($preview['items']),
                'preview_data'     => $preview['items'],
                'created_by'       => $userId,
            ]);

            // Also record in CompanyAuditLog for Company history
            $company = Company::where('user_id', $userId)->first();
            if ($company) {
                \App\Models\CompanyAuditLog::logChange(
                    $company->id,
                    'price_adjustment',
                    "Price Adjustment: {$preview['product_name']}",
                    "Applied " . ($adjustmentType === 'percentage' ? (($adjustmentValue > 0 ? '+' : '') . $adjustmentValue . '%') : ('₹' . number_format($adjustmentValue, 2))) . " (" . ucfirst(str_replace('_', ' ', $adjustmentType)) . ") across " . count($preview['items']) . " SKUs.",
                    ['old_total' => $preview['total_old_seller_price']],
                    ['new_total' => $preview['total_new_seller_price']],
                    $userId
                );
            }

            return [
                'success'        => true,
                'message'        => 'Successfully updated ' . count($preview['items']) . ' SKU prices.',
                'affected_count' => count($preview['items']),
                'audit_id'       => $audit->id,
                'preview'        => $preview,
            ];
        });
    }

    /**
     * Calculate Category-Wise Price Adjustment Preview across all products in a Category.
     */
    public function calculateCategoryPreview(
        int $categoryId,
        string $adjustmentType,
        float $adjustmentValue,
        $userId = null
    ): array {
        $category = \App\Models\Category::find($categoryId);
        $productsQuery = Product::where('category_id', $categoryId)
            ->where(function($q) {
                $q->where('status', '1')
                  ->orWhere('status', 'Active')
                  ->orWhere('status', 'active');
            });

        if ($userId) {
            $productsQuery->where('user_id', $userId);
        }

        $products = $productsQuery->get();

        $allProductPreviews = [];
        $totalAffectedCount = 0;
        $grandOldTotal = 0;
        $grandNewTotal = 0;

        foreach ($products as $prod) {
            $prodPreview = $this->calculatePreview($prod->id, $adjustmentType, $adjustmentValue, ['type' => 'family']);
            if (!empty($prodPreview['items'])) {
                $allProductPreviews[] = $prodPreview;
                $totalAffectedCount += $prodPreview['affected_count'];
                $grandOldTotal += $prodPreview['total_old_seller_price'];
                $grandNewTotal += $prodPreview['total_new_seller_price'];
            }
        }

        return [
            'category_id'            => $categoryId,
            'category_name'          => $category ? $category->name : ('Category #' . $categoryId),
            'adjustment_type'        => $adjustmentType,
            'adjustment_value'       => $adjustmentValue,
            'products_count'         => count($allProductPreviews),
            'affected_count'         => $totalAffectedCount,
            'total_old_seller_price' => round($grandOldTotal, 2),
            'total_new_seller_price' => round($grandNewTotal, 2),
            'product_previews'       => $allProductPreviews,
        ];
    }

    /**
     * Apply Category-Wise Price Adjustment atomically across all products in a Category.
     */
    public function applyCategoryAdjustment(
        int $categoryId,
        string $adjustmentType,
        float $adjustmentValue,
        $userId = null
    ): array {
        $catPreview = $this->calculateCategoryPreview($categoryId, $adjustmentType, $adjustmentValue, $userId);

        if (empty($catPreview['product_previews'])) {
            return [
                'success' => false,
                'message' => 'No active products found in the selected category.',
                'affected_count' => 0,
            ];
        }

        return DB::transaction(function () use ($categoryId, $adjustmentType, $adjustmentValue, $userId, $catPreview) {
            $allFlattenedItems = [];

            foreach ($catPreview['product_previews'] as $prodPreview) {
                foreach ($prodPreview['items'] as $item) {
                    ProductAttributes::where('id', $item['sku_id'])->update([
                        'oldprice'        => $item['old_customer_price'],
                        'seller_price'    => $item['new_seller_price'],
                        'price'           => $item['new_customer_price'],
                        'commission_rate' => $item['commission_rate'],
                        'pack_litres'     => $item['pack_litres'],
                    ]);
                    $allFlattenedItems[] = array_merge($item, ['product_name' => $prodPreview['product_name']]);
                }

                PaintPriceAdjustment::create([
                    'user_id'          => $userId,
                    'product_id'       => $prodPreview['product_id'],
                    'adjustment_type'  => $adjustmentType,
                    'adjustment_value' => $adjustmentValue,
                    'scope_type'       => 'category',
                    'scope_json'       => ['type' => 'category', 'category_id' => $categoryId],
                    'affected_count'   => count($prodPreview['items']),
                    'preview_data'     => $prodPreview['items'],
                    'created_by'       => $userId,
                ]);
            }

            // Log once at Category level in CompanyAuditLog
            $company = Company::where('user_id', $userId)->first();
            if ($company) {
                \App\Models\CompanyAuditLog::logChange(
                    $company->id,
                    'category_price_adjustment',
                    "Category Bulk Adjustment: {$catPreview['category_name']}",
                    "Applied " . ($adjustmentType === 'percentage' ? (($adjustmentValue > 0 ? '+' : '') . $adjustmentValue . '%') : ('₹' . number_format($adjustmentValue, 2))) . " (" . ucfirst(str_replace('_', ' ', $adjustmentType)) . ") across {$catPreview['products_count']} products ({$catPreview['affected_count']} SKUs) in {$catPreview['category_name']}.",
                    ['old_total' => $catPreview['total_old_seller_price']],
                    ['new_total' => $catPreview['total_new_seller_price']],
                    $userId
                );
            }

            return [
                'success'        => true,
                'message'        => "Successfully updated {$catPreview['affected_count']} SKUs across {$catPreview['products_count']} products in {$catPreview['category_name']}.",
                'affected_count' => $catPreview['affected_count'],
                'products_count' => $catPreview['products_count'],
                'preview'        => $catPreview,
            ];
        });
    }

    /**
     * Format shade groups for a product.
     * If stored in products.shade_groups JSON, parse and resolve names.
     * Otherwise, reconstruct from product_attributes grouping by group_name.
     */
    public function formatShadeGroupsForProduct(Product $product): array
    {
        $attributes = $product->product_attributes()->with(['boxPacking', 'shadeCard'])->get();
        if ($attributes->isEmpty()) {
            return [];
        }

        // 1. If stored in shade_groups JSON, use it as base and reconcile with actual product_attributes
        $storedGroups = is_array($product->shade_groups)
            ? $product->shade_groups
            : (is_string($product->shade_groups) ? json_decode($product->shade_groups, true) : null);

        if (!empty($storedGroups) && is_array($storedGroups)) {
            $formatted = [];
            $usedGroupIds = [];
            $coveredGroupNames = [];
            $coveredShadeIds = [];

            foreach ($storedGroups as $idx => $grp) {
                $groupName = trim((string) ($grp['name'] ?? ('Group ' . ($idx + 1))));
                $groupNameKey = strtolower($groupName);
                $shadeIds = array_values(array_unique(array_filter(array_map('intval', (array) ($grp['shades'] ?? [])))));
                $isGst = !empty($grp['is_gst_included']) && ($grp['is_gst_included'] === 1 || $grp['is_gst_included'] === '1' || $grp['is_gst_included'] === true);
                $gstRate = !empty($grp['gst_rate']) ? (float) $grp['gst_rate'] : (float) ($product->tax ?: 18.00);

                // Match attributes belonging to this group by group_name first, falling back to shade IDs when group_name is blank
                $groupAttrs = $attributes->filter(function ($attr) use ($groupNameKey, $shadeIds) {
                    $attrGroup = strtolower(trim((string) ($attr->group_name ?? '')));
                    if ($attrGroup !== '') {
                        return $attrGroup === $groupNameKey;
                    }
                    return in_array((int) $attr->color, $shadeIds, true);
                });

                if ($groupAttrs->isNotEmpty()) {
                    $shadeIds = array_values(array_unique(array_merge(
                        $shadeIds,
                        $groupAttrs->pluck('color')->map(fn ($c) => (int) $c)->filter()->all()
                    )));
                    $groupAttrs = $attributes->whereIn('color', $shadeIds)->filter(function ($attr) use ($groupNameKey) {
                        $attrGroup = strtolower(trim((string) ($attr->group_name ?? '')));
                        return $attrGroup === '' || $attrGroup === $groupNameKey;
                    });
                } else {
                    $groupAttrs = $attributes->whereIn('color', $shadeIds);
                }

                $shadesInfo = !empty($shadeIds)
                    ? ShadeCard::whereIn('id', $shadeIds)->orderBy('name', 'asc')->get(['id', 'name', 'hexcode'])
                    : collect();
                if ($shadesInfo->isNotEmpty()) {
                    $shadeIds = $shadesInfo->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
                }

                $packs = [];
                foreach ($groupAttrs as $attr) {
                    $pid = $attr->quantity;
                    if (!isset($packs[$pid])) {
                        $packs[$pid] = [
                            'pack_id'      => $pid,
                            'pack_name'    => $attr->boxPacking?->name ?? ('Pack #' . $pid),
                            'pack_pcs'     => (int) ($attr->boxPacking?->pcs ?? 0),
                            'seller_price' => (float) ($attr->seller_price ?: $attr->price),
                            'price'        => (float) $attr->price,
                            'mrp'          => $attr->mrp ? (float) $attr->mrp : null,
                        ];
                    }
                }
                $packs = \App\Helper\Helper::sortPackArraySmallToHigh($packs);

                $gid = (string) (!empty($grp['group_id']) ? $grp['group_id'] : ('group_' . ($idx + 1)));
                while (isset($usedGroupIds[$gid])) {
                    $gid .= '_' . ($idx + 1);
                }
                $usedGroupIds[$gid] = true;
                $coveredGroupNames[$groupNameKey] = true;
                foreach ($shadeIds as $sid) {
                    $coveredShadeIds[(int) $sid] = true;
                }

                $formatted[] = [
                    'group_id'        => $gid,
                    'name'            => $groupName,
                    'shades'          => $shadeIds,
                    'shades_info'     => $shadesInfo->toArray(),
                    'is_gst_included' => $isGst,
                    'gst_rate'        => $gstRate,
                    'packs'           => $packs,
                    'updated_at'      => $grp['updated_at'] ?? null,
                ];
            }

            // Reconcile any extra groups present in product_attributes (e.g. newly added Group 3 not yet in JSON)
            $uncoveredAttrs = $attributes->filter(function ($attr) use ($coveredGroupNames, $coveredShadeIds) {
                $attrGroup = strtolower(trim((string) ($attr->group_name ?? '')));
                if ($attrGroup !== '' && isset($coveredGroupNames[$attrGroup])) {
                    return false;
                }
                return !isset($coveredShadeIds[(int) $attr->color]);
            });

            if ($uncoveredAttrs->isNotEmpty()) {
                $extraGrouped = $uncoveredAttrs->groupBy(function ($attr) {
                    return !empty(trim((string) $attr->group_name)) ? trim((string) $attr->group_name) : 'Unassigned Group';
                });
                $nextNum = count($formatted) + 1;
                foreach ($extraGrouped as $extraName => $eAttrs) {
                    $extraShadeIds = $eAttrs->pluck('color')->map(fn ($c) => (int) $c)->unique()->values()->all();
                    $extraShadesInfo = ShadeCard::whereIn('id', $extraShadeIds)->orderBy('name', 'asc')->get(['id', 'name', 'hexcode']);
                    if ($extraShadesInfo->isNotEmpty()) {
                        $extraShadeIds = $extraShadesInfo->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
                    }
                    $extraIsGst = $eAttrs->contains(fn ($a) => (int) $a->is_gst_included === 1 || $a->is_gst_included === '1');
                    $extraGstRate = $eAttrs->whereNotNull('gst_rate')->pluck('gst_rate')->first() ?: ($product->tax ?: 18.00);

                    $extraPacks = [];
                    foreach ($eAttrs as $attr) {
                        $pid = $attr->quantity;
                        if (!isset($extraPacks[$pid])) {
                            $extraPacks[$pid] = [
                                'pack_id'      => $pid,
                                'pack_name'    => $attr->boxPacking?->name ?? ('Pack #' . $pid),
                                'pack_pcs'     => (int) ($attr->boxPacking?->pcs ?? 0),
                                'seller_price' => (float) ($attr->seller_price ?: $attr->price),
                                'price'        => (float) $attr->price,
                                'mrp'          => $attr->mrp ? (float) $attr->mrp : null,
                            ];
                        }
                    }
                    $extraPacks = \App\Helper\Helper::sortPackArraySmallToHigh($extraPacks);

                    $gid = 'group_' . $nextNum;
                    while (isset($usedGroupIds[$gid])) {
                        $nextNum++;
                        $gid = 'group_' . $nextNum;
                    }
                    $usedGroupIds[$gid] = true;
                    $nextNum++;

                    $formatted[] = [
                        'group_id'        => $gid,
                        'name'            => $extraName,
                        'shades'          => $extraShadeIds,
                        'shades_info'     => $extraShadesInfo->toArray(),
                        'is_gst_included' => $extraIsGst,
                        'gst_rate'        => (float) $extraGstRate,
                        'packs'           => $extraPacks,
                        'updated_at'      => null,
                    ];
                }
            }

            if (!empty($formatted)) {
                return self::sortGroupsRecentlyUpdatedLast($formatted);
            }
        }

        // 2. Fallback: Reconstruct from product_attributes grouping by group_name
        $grouped = $attributes->groupBy(function ($attr) {
            return !empty($attr->group_name) ? trim($attr->group_name) : 'Group 1';
        });

        $result = [];
        $gIdx = 1;
        foreach ($grouped as $groupName => $attrs) {
            $shadeIds = $attrs->pluck('color')->unique()->values()->all();
            $shadesInfo = ShadeCard::whereIn('id', $shadeIds)->orderBy('name', 'asc')->get(['id', 'name', 'hexcode']);
            if ($shadesInfo->isNotEmpty()) {
                $shadeIds = $shadesInfo->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
            }
            $isGst = $attrs->contains(fn($a) => (int)$a->is_gst_included === 1 || $a->is_gst_included === '1');
            $gstRate = $attrs->whereNotNull('gst_rate')->pluck('gst_rate')->first() ?: ($product->tax ?: 18.00);

            $packs = [];
            foreach ($attrs as $attr) {
                $pid = $attr->quantity;
                if (!isset($packs[$pid])) {
                    $packs[$pid] = [
                        'pack_id'      => $pid,
                        'pack_name'    => $attr->boxPacking?->name ?? ('Pack #' . $pid),
                        'pack_pcs'     => (int)($attr->boxPacking?->pcs ?? 0),
                        'seller_price' => (float)($attr->seller_price ?: $attr->price),
                        'price'        => (float)$attr->price,
                        'mrp'          => $attr->mrp ? (float)$attr->mrp : null,
                    ];
                }
            }
            $packs = \App\Helper\Helper::sortPackArraySmallToHigh($packs);

            $result[] = [
                'group_id'        => 'group_' . $gIdx,
                'name'            => $groupName,
                'shades'          => $shadeIds,
                'shades_info'     => $shadesInfo->toArray(),
                'is_gst_included' => $isGst,
                'gst_rate'        => (float)$gstRate,
                'packs'           => $packs,
                'updated_at'      => null,
            ];
            $gIdx++;
        }

        return self::sortGroupsRecentlyUpdatedLast($result);
    }

    /**
     * Order shade groups so untouched/older groups come first and the most recently updated group appears last.
     */
    public static function sortGroupsRecentlyUpdatedLast(array $groups): array
    {
        if (count($groups) <= 1) {
            return array_values($groups);
        }

        $indexed = [];
        foreach (array_values($groups) as $idx => $group) {
            $indexed[] = ['idx' => $idx, 'group' => $group];
        }

        usort($indexed, function (array $a, array $b) {
            $tsA = trim((string) ($a['group']['updated_at'] ?? ''));
            $tsB = trim((string) ($b['group']['updated_at'] ?? ''));

            $valA = $tsA !== '' ? $tsA : '0000-00-00T00:00:00.000000+00:00';
            $valB = $tsB !== '' ? $tsB : '0000-00-00T00:00:00.000000+00:00';

            if ($valA !== $valB) {
                return strcmp($valA, $valB);
            }

            return $a['idx'] <=> $b['idx'];
        });

        return array_map(fn (array $item) => $item['group'], $indexed);
    }
}
