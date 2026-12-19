<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Helper\Helper;
use App\Models\BoxPacking;
use App\Models\ProductAttributes;
use App\Models\ProductReviewHistory;
use App\Models\ShadeCard;
use App\Services\PaintPricingService;
use Filament\Notifications\Notification;
use Filament\Pages\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    public array $groupsState = [];
    public float $effectiveCommissionRate = 33.33;
    public float $defaultTaxRate = 18.0;

    public array $selectedAddShadeByGroup = [];

    // Inline Add Size panel state
    public string $activeSizePanelGroup = '';
    public string $addSizePackId = '';
    public string $addSizeSellerPrice = '';
    public string $addSizeMrp = '';

    // Inline Swap/Edit Size panel state
    public string $swapSizeGroupKey = '';
    public int $swapOldPackId = 0;
    public string $swapNewPackId = '';

    // Quick Create BoxPacking size state
    public bool $showQuickSizeForm = false;
    public string $quickSizeName = '';
    public int $quickSizePcs = 1;

    // Create New Group panel state
    public bool $showCreateGroupPanel = false;
    public string $newGroupName = '';
    public bool $newGroupGstIncluded = false;
    public float $newGroupGstRate = 18.0;
    public array $newGroupShades = [];
    public array $newGroupVisiblePackIds = [];
    public array $newGroupPacks = [];

    protected function getActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterFill(): void
    {
        $this->refreshShadeGroupsState();
    }

    protected function afterSave(): void
    {
        Cache::forget('admin_active_products_badge');
        $this->refreshShadeGroupsState();
    }

    public function refreshShadeGroupsState(): void
    {
        $product = $this->record->fresh();
        if (!$product) {
            return;
        }
        $this->record = $product;

        $pricingService = app(PaintPricingService::class);
        $this->effectiveCommissionRate = (float) $pricingService->getEffectiveCommissionRate(
            $product->user_id,
            null,
            $product->category_id,
            null,
            $product->maincategory_id
        );
        $this->defaultTaxRate = (float) ($product->tax ?: 18.0);
        $this->newGroupGstRate = $this->defaultTaxRate;

        $groups = $pricingService->formatShadeGroupsForProduct($product);
        $boxPackMap = BoxPacking::get(['id', 'name', 'pcs'])->keyBy('id');

        $state = [];
        $allDistinctPackIds = [];
        foreach ($groups as $idx => $g) {
            $groupKey = (string) (!empty($g['group_id']) ? $g['group_id'] : ('group_' . ($idx + 1)));
            // Ensure unique key
            while (isset($state[$groupKey])) {
                $groupKey .= '_' . ($idx + 1);
            }

            $packs = [];
            foreach ((array) ($g['packs'] ?? []) as $pid => $pData) {
                $pidInt = (int) $pid;
                if ($pidInt <= 0) {
                    continue;
                }
                $allDistinctPackIds[$pidInt] = $pidInt;
                $bp = $boxPackMap->get($pidInt);
                $sellerP = isset($pData['seller_price']) ? (float) $pData['seller_price'] : (float) ($pData['price'] ?? 0);
                $dispP = isset($pData['price']) ? (float) $pData['price'] : 0;
                $mrpP = !empty($pData['mrp']) ? (float) $pData['mrp'] : null;

                $packs[(string) $pidInt] = [
                    'pack_id'      => $pidInt,
                    'pack_name'    => (string) ($bp?->name ?? $pData['pack_name'] ?? ('Pack #' . $pidInt)),
                    'pack_pcs'     => (int) ($bp?->pcs ?? $pData['pack_pcs'] ?? 0),
                    'seller_price' => $sellerP > 0 ? number_format($sellerP, 2, '.', '') : '0.00',
                    'price'        => $dispP > 0 ? number_format($dispP, 2, '.', '') : '0.00',
                    'mrp'          => $mrpP !== null && $mrpP > 0 ? number_format($mrpP, 2, '.', '') : '',
                ];
            }

            $state[$groupKey] = [
                'group_id'        => $groupKey,
                'original_name'   => (string) ($g['name'] ?? ('Group ' . ($idx + 1))),
                'name'            => (string) ($g['name'] ?? ('Group ' . ($idx + 1))),
                'is_gst_included' => !empty($g['is_gst_included']),
                'gst_rate'        => (float) (!empty($g['gst_rate']) ? $g['gst_rate'] : $this->defaultTaxRate),
                'shades'          => array_values(array_map('intval', (array) ($g['shades'] ?? []))),
                'shades_info'     => (array) ($g['shades_info'] ?? []),
                'packs'           => $packs,
            ];

            if (!isset($this->selectedAddShadeByGroup[$groupKey])) {
                $this->selectedAddShadeByGroup[$groupKey] = '';
            }
        }

        $this->groupsState = $state;

        // Default columns for "Create New Group"
        if (empty($this->newGroupVisiblePackIds)) {
            $initPacks = array_values($allDistinctPackIds);
            if (empty($initPacks)) {
                $initPacks = BoxPacking::whereIn('status', ['1', 'Active', 1])
                    ->orderBy('name', 'asc')
                    ->take(6)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }
            $this->newGroupVisiblePackIds = $initPacks;
        }
        foreach ($this->newGroupVisiblePackIds as $pid) {
            $key = (string) $pid;
            if (!isset($this->newGroupPacks[$key])) {
                $this->newGroupPacks[$key] = [
                    'seller_price' => '',
                    'price'        => '',
                    'mrp'          => '',
                ];
            }
        }
    }

    protected function serializeGroupsStateForStorage(): array
    {
        $serialized = [];
        foreach ($this->groupsState as $gKey => $grp) {
            $packs = [];
            foreach ((array) ($grp['packs'] ?? []) as $pid => $pData) {
                $packs[(int) $pid] = [
                    'pack_id'      => (int) $pid,
                    'pack_name'    => (string) ($pData['pack_name'] ?? Helper::getboxpackingnamebyid($pid)),
                    'pack_pcs'     => (int) ($pData['pack_pcs'] ?? 0),
                    'seller_price' => round((float) ($pData['seller_price'] ?? 0), 2),
                    'price'        => round((float) ($pData['price'] ?? 0), 2),
                    'mrp'          => !empty($pData['mrp']) && is_numeric($pData['mrp']) ? round((float) $pData['mrp'], 2) : null,
                ];
            }

            $serialized[] = [
                'group_id'        => (string) ($grp['group_id'] ?? $gKey),
                'name'            => trim((string) ($grp['name'] ?? 'Group')),
                'shades'          => array_values(array_map('intval', (array) ($grp['shades'] ?? []))),
                'is_gst_included' => !empty($grp['is_gst_included']) ? 1 : 0,
                'gst_rate'        => (float) ($grp['gst_rate'] ?? $this->defaultTaxRate),
                'packs'           => $packs,
            ];
        }

        return $serialized;
    }

    protected function syncProductShadeGroupsJson(): void
    {
        if (Schema::hasColumn('products', 'shade_groups')) {
            $this->record->update([
                'shade_groups' => $this->serializeGroupsStateForStorage(),
            ]);
        }
    }

    public function updateGroupPricingAdmin(string $groupKey): void
    {
        $grp = $this->groupsState[$groupKey] ?? null;
        if (!$grp) {
            Notification::make()->danger()->title('Shade group not found.')->send();
            return;
        }

        $product = $this->record;
        $groupName = trim((string) ($grp['name'] ?? $grp['original_name'] ?? 'Group 1'));
        if ($groupName === '') {
            $groupName = (string) ($grp['original_name'] ?? 'Group 1');
        }
        $originalName = trim((string) ($grp['original_name'] ?? $groupName));

        $isGst = !empty($grp['is_gst_included']) ? 1 : 0;
        $gstRate = max(0.0, (float) ($grp['gst_rate'] ?? $this->defaultTaxRate));
        $shadeIds = array_values(array_filter(array_map('intval', (array) ($grp['shades'] ?? []))));
        $packs = (array) ($grp['packs'] ?? []);

        $pricingService = app(PaintPricingService::class);
        $commissionRate = (float) $pricingService->getEffectiveCommissionRate(
            $product->user_id,
            null,
            $product->category_id,
            null,
            $product->maincategory_id
        );

        $updatedSkus = 0;
        foreach ($packs as $pid => &$pData) {
            $packId = (int) $pid;
            if ($packId <= 0) {
                continue;
            }
            $factoryPrice = max(0.0, round((float) ($pData['seller_price'] ?? 0), 2));
            $submittedDisplay = isset($pData['price']) && is_numeric($pData['price'])
                ? round((float) $pData['price'], 2)
                : 0.0;

            $displayPrice = $submittedDisplay > 0
                ? $submittedDisplay
                : $pricingService->calculateCustomerDisplayPrice($factoryPrice, $commissionRate, (bool) $isGst, $gstRate);

            $mrp = !empty($pData['mrp']) && is_numeric($pData['mrp'])
                ? round((float) $pData['mrp'], 2)
                : null;

            $pData['seller_price'] = number_format($factoryPrice, 2, '.', '');
            $pData['price'] = number_format($displayPrice, 2, '.', '');

            foreach ($shadeIds as $shadeId) {
                $attr = ProductAttributes::where('product_id', $product->id)
                    ->where('color', $shadeId)
                    ->where('quantity', $packId)
                    ->first();

                $attrData = [
                    'group_name'      => $groupName,
                    'seller_price'    => $factoryPrice,
                    'price'           => $displayPrice,
                    'oldprice'        => $mrp ?: $displayPrice,
                    'commission_rate' => $commissionRate,
                    'is_gst_included' => $isGst,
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
        unset($pData);

        if ($originalName !== $groupName) {
            ProductAttributes::where('product_id', $product->id)
                ->where('group_name', $originalName)
                ->update(['group_name' => $groupName]);
        }

        $this->groupsState[$groupKey]['name'] = $groupName;
        $this->groupsState[$groupKey]['original_name'] = $groupName;
        $this->groupsState[$groupKey]['packs'] = $packs;
        $this->syncProductShadeGroupsJson();

        if ($isGst && Schema::hasColumn('products', 'has_gst_included')) {
            $product->update(['has_gst_included' => 1]);
        }

        ProductReviewHistory::create([
            'product_id'      => $product->id,
            'company_id'      => $product->user?->company?->id ?? 0,
            'seller_user_id'  => $product->user_id,
            'reviewer_id'     => Auth::id(),
            'action'          => 'admin_updated_group_pricing',
            'previous_status' => $product->approval_status,
            'new_status'      => $product->approval_status,
            'notes'           => "Admin updated pricing for Shade Group '{$groupName}' ({$updatedSkus} SKUs updated). GST Included: " . ($isGst ? "Yes ({$gstRate}%)" : 'No'),
            'metadata'        => [
                'group_name' => $groupName,
                'packs'      => $packs,
                'gst_rate'   => $gstRate,
            ],
        ]);

        $this->refreshShadeGroupsState();

        Notification::make()
            ->success()
            ->title("Group '{$groupName}' pricing updated ({$updatedSkus} SKUs).")
            ->send();
    }

    public function recalculateGroupDisplayPricesAdmin(string $groupKey): void
    {
        if (!isset($this->groupsState[$groupKey])) {
            return;
        }

        $grp = $this->groupsState[$groupKey];
        $isGst = !empty($grp['is_gst_included']);
        $gstRate = max(0.0, (float) ($grp['gst_rate'] ?? $this->defaultTaxRate));
        $pricingService = app(PaintPricingService::class);

        foreach ($this->groupsState[$groupKey]['packs'] as $pid => &$pData) {
            $factoryPrice = max(0.0, (float) ($pData['seller_price'] ?? 0));
            $disp = $pricingService->calculateCustomerDisplayPrice($factoryPrice, $this->effectiveCommissionRate, $isGst, $gstRate);
            $pData['price'] = number_format($disp, 2, '.', '');
        }
        unset($pData);

        Notification::make()
            ->info()
            ->title("Recalculated display prices (+{$this->effectiveCommissionRate}% comm.). Click 'Update Group Pricing' to save.")
            ->send();
    }

    public function addShadeToGroupAdmin(string $groupKey): void
    {
        $grp = $this->groupsState[$groupKey] ?? null;
        $colorId = (int) ($this->selectedAddShadeByGroup[$groupKey] ?? 0);

        if (!$grp || $colorId <= 0) {
            Notification::make()->warning()->title('Please select a shade to add.')->send();
            return;
        }

        $product = $this->record;
        $groupName = trim((string) ($grp['name'] ?? $grp['original_name'] ?? 'Group 1'));

        $existingOtherGroup = ProductAttributes::where('product_id', $product->id)
            ->where('color', $colorId)
            ->where('group_name', '!=', $groupName)
            ->whereNotNull('group_name')
            ->first();

        if ($existingOtherGroup) {
            Notification::make()
                ->danger()
                ->title("Shade already belongs to '{$existingOtherGroup->group_name}'.")
                ->send();
            return;
        }

        $pricingService = app(PaintPricingService::class);
        $commissionRate = (float) $pricingService->getEffectiveCommissionRate(
            $product->user_id,
            null,
            $product->category_id,
            null,
            $product->maincategory_id
        );
        $isGst = !empty($grp['is_gst_included']) ? 1 : 0;
        $gstRate = (float) ($grp['gst_rate'] ?? $this->defaultTaxRate);

        foreach ((array) ($grp['packs'] ?? []) as $packId => $pData) {
            $sellerPrice = (float) ($pData['seller_price'] ?? 0);
            $displayPrice = (float) ($pData['price'] ?? 0);
            if ($displayPrice <= 0 && $sellerPrice > 0) {
                $displayPrice = $pricingService->calculateCustomerDisplayPrice($sellerPrice, $commissionRate, (bool) $isGst, $gstRate);
            }
            $mrp = !empty($pData['mrp']) && is_numeric($pData['mrp']) ? (float) $pData['mrp'] : null;

            ProductAttributes::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'color'      => $colorId,
                    'quantity'   => (int) $packId,
                ],
                [
                    'group_name'      => $groupName,
                    'seller_price'    => $sellerPrice,
                    'price'           => $displayPrice,
                    'oldprice'        => $mrp ?: $displayPrice,
                    'commission_rate' => $commissionRate,
                    'pack_litres'     => $pricingService->parsePackLitres($packId),
                    'is_gst_included' => $isGst,
                    'gst_rate'        => $gstRate,
                    'mrp'             => $mrp,
                    'status'          => '1',
                ]
            );
        }

        if (!in_array($colorId, $this->groupsState[$groupKey]['shades'], true)) {
            $this->groupsState[$groupKey]['shades'][] = $colorId;
        }
        $this->syncProductShadeGroupsJson();
        $this->selectedAddShadeByGroup[$groupKey] = '';

        $shadeName = Helper::getcolorsnamebyid($colorId);
        ProductReviewHistory::create([
            'product_id'      => $product->id,
            'company_id'      => $product->user?->company?->id ?? 0,
            'seller_user_id'  => $product->user_id,
            'reviewer_id'     => Auth::id(),
            'action'          => 'admin_added_shade_to_group',
            'previous_status' => $product->approval_status,
            'new_status'      => $product->approval_status,
            'notes'           => "Admin added shade '{$shadeName}' to group '{$groupName}'.",
            'metadata'        => ['color_id' => $colorId, 'group_name' => $groupName],
        ]);

        $this->refreshShadeGroupsState();
        Notification::make()->success()->title("Added shade '{$shadeName}' to '{$groupName}'.")->send();
    }

    public function removeShadeFromGroupAdmin(string $groupKey, int $colorId): void
    {
        $grp = $this->groupsState[$groupKey] ?? null;
        if (!$grp) {
            return;
        }

        $product = $this->record;
        $groupName = (string) ($grp['original_name'] ?? $grp['name'] ?? '');

        ProductAttributes::where('product_id', $product->id)
            ->where('color', $colorId)
            ->where(function ($q) use ($groupName) {
                $q->where('group_name', $groupName)->orWhereNull('group_name');
            })
            ->delete();

        $this->groupsState[$groupKey]['shades'] = array_values(
            array_filter($this->groupsState[$groupKey]['shades'], fn ($sid) => (int) $sid !== $colorId)
        );
        $this->syncProductShadeGroupsJson();

        $shadeName = Helper::getcolorsnamebyid($colorId);
        ProductReviewHistory::create([
            'product_id'      => $product->id,
            'company_id'      => $product->user?->company?->id ?? 0,
            'seller_user_id'  => $product->user_id,
            'reviewer_id'     => Auth::id(),
            'action'          => 'admin_removed_shade_from_group',
            'previous_status' => $product->approval_status,
            'new_status'      => $product->approval_status,
            'notes'           => "Admin removed shade '{$shadeName}' from group '{$groupName}'.",
            'metadata'        => ['color_id' => $colorId, 'group_name' => $groupName],
        ]);

        $this->refreshShadeGroupsState();
        Notification::make()->success()->title("Removed shade '{$shadeName}' from '{$groupName}'.")->send();
    }

    public function openAddSizePanel(string $groupKey): void
    {
        $this->activeSizePanelGroup = $this->activeSizePanelGroup === $groupKey ? '' : $groupKey;
        $this->addSizePackId = '';
        $this->addSizeSellerPrice = '';
        $this->addSizeMrp = '';
        $this->showQuickSizeForm = false;
    }

    public function addSizeToGroupAdmin(string $groupKey): void
    {
        $grp = $this->groupsState[$groupKey] ?? null;
        $newPackId = (int) $this->addSizePackId;

        if (!$grp || $newPackId <= 0 || !BoxPacking::find($newPackId)) {
            Notification::make()->warning()->title('Please select a valid pack size.')->send();
            return;
        }
        if (isset($grp['packs'][(string) $newPackId])) {
            Notification::make()->warning()->title('This size already exists in the selected group.')->send();
            return;
        }

        $product = $this->record;
        $shadeIds = array_values(array_filter(array_map('intval', (array) ($grp['shades'] ?? []))));
        if (empty($shadeIds)) {
            Notification::make()->warning()->title('Assign at least one shade to this group first.')->send();
            return;
        }

        $pricingService = app(PaintPricingService::class);
        $commissionRate = (float) $pricingService->getEffectiveCommissionRate(
            $product->user_id,
            null,
            $product->category_id,
            null,
            $product->maincategory_id
        );
        $isGst = !empty($grp['is_gst_included']) ? 1 : 0;
        $gstRate = (float) ($grp['gst_rate'] ?? $this->defaultTaxRate);

        $sellerPrice = max(0.0, (float) $this->addSizeSellerPrice);
        $mrp = is_numeric($this->addSizeMrp) && (float) $this->addSizeMrp > 0
            ? round((float) $this->addSizeMrp, 2)
            : null;
        $displayPrice = $pricingService->calculateCustomerDisplayPrice($sellerPrice, $commissionRate, (bool) $isGst, $gstRate);
        $packLitres = $pricingService->parsePackLitres($newPackId);

        foreach ($shadeIds as $shadeId) {
            ProductAttributes::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'color'      => $shadeId,
                    'quantity'   => $newPackId,
                ],
                [
                    'group_name'      => $grp['name'],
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
        $this->groupsState[$groupKey]['packs'][(string) $newPackId] = [
            'pack_id'      => $newPackId,
            'pack_name'    => $packName,
            'pack_pcs'     => (int) (BoxPacking::find($newPackId)?->pcs ?? 0),
            'seller_price' => number_format($sellerPrice, 2, '.', ''),
            'price'        => number_format($displayPrice, 2, '.', ''),
            'mrp'          => $mrp !== null ? number_format($mrp, 2, '.', '') : '',
        ];
        $this->syncProductShadeGroupsJson();

        ProductReviewHistory::create([
            'product_id'      => $product->id,
            'company_id'      => $product->user?->company?->id ?? 0,
            'seller_user_id'  => $product->user_id,
            'reviewer_id'     => Auth::id(),
            'action'          => 'admin_added_group_size',
            'previous_status' => $product->approval_status,
            'new_status'      => $product->approval_status,
            'notes'           => "Admin added size '{$packName}' to group '{$grp['name']}'.",
            'metadata'        => ['group_name' => $grp['name'], 'pack_id' => $newPackId],
        ]);

        $this->activeSizePanelGroup = '';
        $this->addSizePackId = '';
        $this->addSizeSellerPrice = '';
        $this->addSizeMrp = '';
        $this->refreshShadeGroupsState();

        Notification::make()->success()->title("Added size '{$packName}' to '{$grp['name']}'.")->send();
    }

    public function startSwapGroupSize(string $groupKey, int $oldPackId): void
    {
        if ($this->swapSizeGroupKey === $groupKey && $this->swapOldPackId === $oldPackId) {
            $this->swapSizeGroupKey = '';
            $this->swapOldPackId = 0;
            $this->swapNewPackId = '';
            return;
        }
        $this->swapSizeGroupKey = $groupKey;
        $this->swapOldPackId = $oldPackId;
        $this->swapNewPackId = (string) $oldPackId;
    }

    public function swapGroupSizeAdmin(): void
    {
        $groupKey = $this->swapSizeGroupKey;
        $oldPackId = $this->swapOldPackId;
        $newPackId = (int) $this->swapNewPackId;

        $grp = $this->groupsState[$groupKey] ?? null;
        if (!$grp || $oldPackId <= 0 || $newPackId <= 0 || !BoxPacking::find($newPackId)) {
            Notification::make()->warning()->title('Select a valid replacement size.')->send();
            return;
        }
        if ($oldPackId === $newPackId) {
            $this->swapSizeGroupKey = '';
            return;
        }
        if (isset($grp['packs'][(string) $newPackId])) {
            Notification::make()->danger()->title('Target size already exists in this group.')->send();
            return;
        }

        $product = $this->record;
        $shadeIds = array_values(array_filter(array_map('intval', (array) ($grp['shades'] ?? []))));
        $pricingService = app(PaintPricingService::class);

        ProductAttributes::where('product_id', $product->id)
            ->whereIn('color', $shadeIds)
            ->where('quantity', $oldPackId)
            ->update([
                'quantity'    => $newPackId,
                'pack_litres' => $pricingService->parsePackLitres($newPackId),
            ]);

        $oldPackData = $this->groupsState[$groupKey]['packs'][(string) $oldPackId] ?? [];
        unset($this->groupsState[$groupKey]['packs'][(string) $oldPackId]);
        $newBp = BoxPacking::find($newPackId);
        $oldPackData['pack_id'] = $newPackId;
        $oldPackData['pack_name'] = $newBp?->name ?? ('Pack #' . $newPackId);
        $oldPackData['pack_pcs'] = (int) ($newBp?->pcs ?? 0);
        $this->groupsState[$groupKey]['packs'][(string) $newPackId] = $oldPackData;
        $this->syncProductShadeGroupsJson();

        $this->swapSizeGroupKey = '';
        $this->swapOldPackId = 0;
        $this->swapNewPackId = '';
        $this->refreshShadeGroupsState();

        Notification::make()->success()->title("Updated pack size to '{$oldPackData['pack_name']}'.")->send();
    }

    public function removeSizeFromGroupAdmin(string $groupKey, int $packId): void
    {
        $grp = $this->groupsState[$groupKey] ?? null;
        if (!$grp) {
            return;
        }
        if (count($grp['packs'] ?? []) <= 1) {
            Notification::make()->warning()->title('At least one pack size must remain in a shade group.')->send();
            return;
        }

        $shadeIds = array_values(array_filter(array_map('intval', (array) ($grp['shades'] ?? []))));
        ProductAttributes::where('product_id', $this->record->id)
            ->whereIn('color', $shadeIds)
            ->where('quantity', $packId)
            ->delete();

        $packName = Helper::getboxpackingnamebyid($packId);
        unset($this->groupsState[$groupKey]['packs'][(string) $packId]);
        $this->syncProductShadeGroupsJson();
        $this->refreshShadeGroupsState();

        Notification::make()->success()->title("Removed size '{$packName}' from '{$grp['name']}'.")->send();
    }

    public function createQuickBoxPackingAdmin(): void
    {
        $name = trim($this->quickSizeName);
        $pcs = max(1, (int) $this->quickSizePcs);

        if ($name === '') {
            Notification::make()->warning()->title('Enter a pack size name (e.g. 10 Ltr).')->send();
            return;
        }

        $bp = BoxPacking::whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->where('pcs', $pcs)
            ->first();

        if (!$bp) {
            $bp = BoxPacking::create([
                'name'            => $name,
                'pcs'             => $pcs,
                'maincategory_id' => (int) ($this->record->maincategory_id ?? 0),
                'status'          => '1',
            ]);
            Cache::forget('filament_boxpackings_pluck');
            Cache::forget('filament_boxpackings_label_pluck');
        }

        $this->addSizePackId = (string) $bp->id;
        $this->quickSizeName = '';
        $this->quickSizePcs = 1;
        $this->showQuickSizeForm = false;

        Notification::make()->success()->title("Pack size '{$bp->name}' ({$bp->pcs} pcs) ready.")->send();
    }

    public function toggleNewGroupPackColumn(int $packId): void
    {
        if (in_array($packId, $this->newGroupVisiblePackIds, true)) {
            $this->newGroupVisiblePackIds = array_values(array_diff($this->newGroupVisiblePackIds, [$packId]));
        } else {
            $this->newGroupVisiblePackIds[] = $packId;
            if (!isset($this->newGroupPacks[(string) $packId])) {
                $this->newGroupPacks[(string) $packId] = ['seller_price' => '', 'price' => '', 'mrp' => ''];
            }
        }
    }

    public function createShadeGroupAdmin(): void
    {
        $product = $this->record;
        $groupName = trim($this->newGroupName);
        if ($groupName === '') {
            $groupName = 'Group ' . (count($this->groupsState) + 1);
        }

        $shadeIds = array_values(array_filter(array_map('intval', $this->newGroupShades)));
        if (empty($shadeIds)) {
            Notification::make()->warning()->title('Select at least one shade for the new group.')->send();
            return;
        }

        $alreadyAssigned = ProductAttributes::where('product_id', $product->id)
            ->whereIn('color', $shadeIds)
            ->whereNotNull('group_name')
            ->pluck('color')
            ->unique()
            ->all();

        if (!empty($alreadyAssigned)) {
            $names = ShadeCard::whereIn('id', $alreadyAssigned)->pluck('name')->implode(', ');
            Notification::make()
                ->danger()
                ->title("Shades already belong to another group: {$names}")
                ->send();
            return;
        }

        $pricingService = app(PaintPricingService::class);
        $commissionRate = (float) $pricingService->getEffectiveCommissionRate(
            $product->user_id,
            null,
            $product->category_id,
            null,
            $product->maincategory_id
        );
        $isGst = $this->newGroupGstIncluded ? 1 : 0;
        $gstRate = max(0.0, (float) $this->newGroupGstRate);

        $rowsToInsert = [];
        foreach ($this->newGroupVisiblePackIds as $pid) {
            $pData = $this->newGroupPacks[(string) $pid] ?? [];
            $sellerPrice = (float) ($pData['seller_price'] ?? 0);
            if ($sellerPrice <= 0) {
                continue;
            }
            $submittedDisplay = isset($pData['price']) && is_numeric($pData['price']) ? (float) $pData['price'] : 0.0;
            $displayPrice = $submittedDisplay > 0
                ? round($submittedDisplay, 2)
                : $pricingService->calculateCustomerDisplayPrice($sellerPrice, $commissionRate, (bool) $isGst, $gstRate);
            $mrp = !empty($pData['mrp']) && is_numeric($pData['mrp']) ? round((float) $pData['mrp'], 2) : null;
            $packLitres = $pricingService->parsePackLitres($pid);

            foreach ($shadeIds as $colorId) {
                $rowsToInsert[] = [
                    'product_id'      => $product->id,
                    'color'           => $colorId,
                    'quantity'        => (int) $pid,
                    'group_name'      => $groupName,
                    'seller_price'    => $sellerPrice,
                    'price'           => $displayPrice,
                    'oldprice'        => $mrp ?: $displayPrice,
                    'commission_rate' => $commissionRate,
                    'pack_litres'     => $packLitres,
                    'is_gst_included' => $isGst,
                    'gst_rate'        => $gstRate,
                    'mrp'             => $mrp,
                    'status'          => '1',
                ];
            }
        }

        if (empty($rowsToInsert)) {
            Notification::make()->warning()->title('Enter a Factory Price (> 0) for at least one pack size.')->send();
            return;
        }

        foreach (array_chunk($rowsToInsert, 250) as $chunk) {
            ProductAttributes::insert($chunk);
        }

        $newGroups = $pricingService->formatShadeGroupsForProduct($product->fresh());
        if (Schema::hasColumn('products', 'shade_groups')) {
            $product->update([
                'shade_groups' => array_map(fn ($g) => [
                    'group_id'        => $g['group_id'] ?? '',
                    'name'            => $g['name'],
                    'shades'          => (array) $g['shades'],
                    'is_gst_included' => $g['is_gst_included'],
                    'gst_rate'        => $g['gst_rate'],
                    'packs'           => $g['packs'],
                ], $newGroups),
            ]);
        }

        ProductReviewHistory::create([
            'product_id'      => $product->id,
            'company_id'      => $product->user?->company?->id ?? 0,
            'seller_user_id'  => $product->user_id,
            'reviewer_id'     => Auth::id(),
            'action'          => 'admin_created_shade_group',
            'previous_status' => $product->approval_status,
            'new_status'      => $product->approval_status,
            'notes'           => "Admin created shade group '{$groupName}' with " . count($shadeIds) . ' shade(s).',
            'metadata'        => ['group_name' => $groupName, 'shades' => $shadeIds, 'gst_rate' => $gstRate],
        ]);

        $this->newGroupName = '';
        $this->newGroupShades = [];
        $this->newGroupPacks = [];
        $this->showCreateGroupPanel = false;
        $this->refreshShadeGroupsState();

        Notification::make()->success()->title("Created shade group '{$groupName}' successfully!")->send();
    }

    public function deleteShadeGroupAdmin(string $groupKey): void
    {
        $grp = $this->groupsState[$groupKey] ?? null;
        if (!$grp) {
            return;
        }

        $product = $this->record;
        $groupName = (string) ($grp['original_name'] ?? $grp['name'] ?? '');
        $shadeIds = array_values(array_filter(array_map('intval', (array) ($grp['shades'] ?? []))));

        ProductAttributes::where('product_id', $product->id)
            ->where(function ($q) use ($groupName, $shadeIds) {
                if ($groupName !== '') {
                    $q->where('group_name', $groupName);
                }
                if (!empty($shadeIds)) {
                    $q->orWhereIn('color', $shadeIds);
                }
            })
            ->delete();

        unset($this->groupsState[$groupKey]);
        $this->syncProductShadeGroupsJson();

        ProductReviewHistory::create([
            'product_id'      => $product->id,
            'company_id'      => $product->user?->company?->id ?? 0,
            'seller_user_id'  => $product->user_id,
            'reviewer_id'     => Auth::id(),
            'action'          => 'admin_deleted_shade_group',
            'previous_status' => $product->approval_status,
            'new_status'      => $product->approval_status,
            'notes'           => "Admin deleted shade group '{$groupName}'.",
            'metadata'        => ['group_name' => $groupName],
        ]);

        $this->refreshShadeGroupsState();
        Notification::make()->success()->title("Deleted shade group '{$groupName}'.")->send();
    }
}
