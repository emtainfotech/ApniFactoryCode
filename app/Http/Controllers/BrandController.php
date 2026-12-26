<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Company;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Auth;
use DB;
class BrandController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
     public function __construct()
    {
        $this->middleware('auth')->except('logout');
    }

    private function storeBrandLogo($file): string
    {
        $targetDir = storage_path('app/public/brand');
        if (!file_exists($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $fname = time() . '_' . uniqid() . '.' . $ext;
        $file->move($targetDir, $fname);

        return 'brand/' . $fname;
    }
  public function updateImage(Request $request)
    {
        $request->validate([
            'brand_image' => 'required|image|mimes:jpeg,png,jpg,gif,webp,svg|max:4096',
        ], [
            'brand_image.required' => 'Please choose a brand image to upload.',
            'brand_image.image'    => 'The selected file must be a valid image.',
            'brand_image.max'      => 'Brand image size must not exceed 4 MB.',
        ]);

        if (!$request->hasFile('brand_image') || !$request->file('brand_image')->isValid()) {
            return redirect()->back()->with('error', 'The uploaded image file is invalid or missing.');
        }

        $file = $request->file('brand_image');
        $images = $this->storeBrandLogo($file);

        $userId = Auth::user()->resolveSellerUserId();
        $oldImageName = trim((string) $request->input('old_image_name', ''));
        $brandName = trim((string) $request->input('brand_name', ''));
        $mid = $request->input('mid');

        $baseQuery = Brand::where('user_id', $userId);
        if ($brandName !== '') {
            $baseQuery->where('name', $brandName);
        }
        if ($mid !== null && $mid !== '') {
            $baseQuery->where('mid', $mid);
        }

        $updateFields = [
            'image'         => $images,
            'type'          => 'Processing',
            'adminresponse' => 'Brand image updated by seller - pending admin approval',
        ];
        $updatedRowsCount = 0;

        // Narrow by previous image first so multiple logos under one brand stay distinct when intended
        if ($oldImageName !== '' && !in_array($oldImageName, ['brand/default.png', 'default.png', 'null'], true)) {
            $updatedRowsCount = (clone $baseQuery)
                ->where('image', $oldImageName)
                ->update($updateFields);
        }

        // Fall back to matching the seller's brand rows (handles null, empty, default.png, or brand_name-scoped updates)
        if ($updatedRowsCount === 0 && $brandName !== '') {
            $updatedRowsCount = (clone $baseQuery)->update($updateFields);
        } elseif ($updatedRowsCount === 0 && $mid !== null && $mid !== '') {
            $updatedRowsCount = Brand::where('user_id', $userId)
                ->where('mid', $mid)
                ->where(function ($q) {
                    $q->whereNull('image')
                      ->orWhere('image', '')
                      ->orWhere('image', 'brand/default.png')
                      ->orWhere('image', 'default.png');
                })
                ->update($updateFields);
        }

        if ($updatedRowsCount === 0) {
            return redirect()->back()->with('error', 'No matching brand record was found to update for your account.');
        }

        Cache::forget('admin_processing_brands_badge');

        try {
            $companyId = Brand::where('user_id', $userId)->value('company_id');
            app(\App\Services\NotificationService::class)->notifyAdmins(
                'Brand Logo Updated (Approval Required)' . ($brandName !== '' ? ": {$brandName}" : ''),
                'Seller (' . (Auth::user()->name ?? 'Seller') . ") updated a brand logo ({$updatedRowsCount} entries). Sent for admin review.",
                [
                    'image'     => $images,
                    'deep_link' => $companyId ? url("/admin/brands/{$companyId}/edit") : url('/admin/brands'),
                    'screen'    => 'admin_brand_review',
                    'screenid'  => (string) ($companyId ?? ''),
                ]
            );
        } catch (\Throwable $e) {}

        $label = $updatedRowsCount === 1 ? 'entry' : 'entries';
        return redirect()->back()->with('success', "Brand image updated successfully ({$updatedRowsCount} {$label}) and sent to Admin Panel for approval.");
    }
    public function index(Request $request)
    {
        $data['title'] = 'Brand';
        $userId = Auth::user()->resolveSellerUserId();

        $maincategory = Company::select('maincategory_id')->where('user_id', $userId)->first();
        $maincatid = $maincategory?->maincategory_id;
        $data['maincatid'] = $maincatid;
        $data['categorylist'] = $maincatid
            ? Category::whereIn('status', [1, '1', 'Active', 'active'])->where('maincategory_id', $maincatid)->orderby('name', 'asc')->get()
            : Category::whereIn('status', [1, '1', 'Active', 'active'])->orderby('name', 'asc')->get();

        $data['allCategoriesByMainCat'] = Category::whereIn('status', [1, '1', 'Active'])
            ->orderby('name', 'asc')
            ->get(['id', 'name', 'maincategory_id'])
            ->groupBy('maincategory_id')
            ->map(function ($items) {
                return $items->map(function ($cat) {
                    return ['id' => (int) $cat->id, 'name' => (string) $cat->name];
                })->values();
            });

        $query = Brand::select(
                'mid',
                'user_id',
                'name',
                'image',
                'status',
                'adminresponse',
                DB::raw('MAX(trademarkno) as trademarkno'),
                DB::raw('GROUP_CONCAT(id) as brand_ids'),
                DB::raw("CASE WHEN SUM(CASE WHEN type = 'Processing' THEN 1 ELSE 0 END) > 0 THEN 'Processing' WHEN SUM(CASE WHEN type IN ('Unregistred', 'Unregistered') THEN 1 ELSE 0 END) > 0 THEN 'Unregistred' ELSE MAX(type) END as type"),
                DB::raw('GROUP_CONCAT(category_id) as categories')
            )
            ->where('user_id', $userId);

        if ($request->filled('brand')) {
            $query->where('name', 'like', '%' . trim($request->input('brand')) . '%');
        }
        if ($request->filled('srchcategory')) {
            $query->where('category_id', $request->input('srchcategory'));
        }

        $data['list'] = $query
            ->groupBy('mid', 'user_id', 'name', 'image', 'status', 'adminresponse')
            ->orderBy('name', 'asc')
            ->get();

        return view('seller.brand', $data);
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
        $request->validate([
            'maincategory' => 'required',
            'category'     => 'required|array|min:1',
            'name'         => 'required|string|max:255',
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,gif,webp,svg|max:4096',
        ], [
            'maincategory.required' => 'Please select a main category.',
            'category.required'     => 'Please select at least one sub category.',
            'name.required'         => 'Please enter a brand name.',
            'image.image'           => 'The brand logo must be a valid image file.',
        ]);

        $mid = $request->maincategory;
        $name = trim((string) $request->name);
        $addby = Auth::user()->resolveSellerUserId();
        $cmp = Auth::user()->resolveSellerCompany() ?: Company::where("user_id", $addby)->first();
        if (!$cmp) {
            $user = User::find($addby) ?: Auth::user();
            $cmp = Company::create([
                'user_id' => $addby,
                'name' => $user->name ?: ($name . ' Company'),
                'status' => '1',
                'comission' => 0,
            ]);
        }
        $cmpid = $cmp->id;
        $status = '1';
        $nt = 0;
        $addedCount = 0;
        $trade = $request->tno;

        $images = 'brand/default.png';
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            if ($file && $file->isValid()) {
                $images = $this->storeBrandLogo($file);
            }
        }

        $cats = is_array($request->category) ? $request->category : ($request->filled('category') ? [$request->category] : []);
        foreach ($cats as $cat) {
            $check = Brand::where("user_id", $addby)->where("name", $name)->where("category_id", $cat)->first();
            if (empty($check)) {
                $brandInitialType = \App\Filament\Resources\BrandResource::isMissingTrademark($trade)
                    ? 'Unregistred'
                    : 'Processing';
                $array = array(
                    "category_id" => $cat,
                    "mid"         => $mid,
                    "name"        => $name,
                    "company_id"  => $cmpid,
                    "status"      => $status,
                    "user_id"     => $addby,
                    "image"       => $images,
                    "trademarkno" => $trade,
                    "type"        => $brandInitialType
                );
                Brand::insert($array);
                $addedCount++;
            } else {
                $nt++;
            }
        }

        if ($addedCount === 0) {
            return back()->withInput()->with('warning', 'This brand already exists for all selected sub-categories.');
        }

        Cache::forget('admin_processing_brands_badge');

        try {
            app(\App\Services\NotificationService::class)->notifyAdmins(
                "New Brand Submitted for Approval: {$name}",
                "Seller ({$cmp->name}) submitted brand '{$name}' across {$addedCount} categories for verification.",
                [
                    'image'     => $images !== 'brand/default.png' ? $images : null,
                    'deep_link' => url("/admin/brands/{$cmpid}/edit"),
                    'screen'    => 'admin_brand_review',
                    'screenid'  => (string) $cmpid,
                ]
            );
        } catch (\Throwable $e) {}

        $msg = "Brand added successfully ({$addedCount} " . ($addedCount === 1 ? 'category' : 'categories') . ").";
        if ($nt > 0) {
            $msg .= " ({$nt} duplicate skipped.)";
        }
        return back()->with('success', $msg);
    }

    /**
     * Allow a seller to edit brand details (name, main category, sub-categories,
     * trademark number, and/or logo). Any edit sends the brand back to Admin
     * with type='Processing' for re-approval.
     */
    public function editDetails(Request $request)
    {
        $request->validate([
            'original_name' => 'required|string|max:100',
            'original_mid'  => 'required|integer',
            'maincategory'  => 'required|integer',
            'category'      => 'required|array|min:1',
            'category.*'    => 'integer',
            'name'          => 'required|string|max:100',
            'tno'           => 'nullable|string|max:100',
            'image'         => 'nullable|image|mimes:jpeg,png,jpg,gif,webp,svg|max:4096',
        ], [
            'maincategory.required' => 'Please select a main category.',
            'category.required'     => 'Please select at least one sub category.',
            'name.required'         => 'Please enter a brand name.',
            'image.image'           => 'The brand logo must be a valid image file.',
        ]);

        $userId = Auth::user()->resolveSellerUserId();
        $originalName = trim((string) $request->input('original_name'));
        $originalMid = (int) $request->input('original_mid');

        $existingRows = $this->resolveSellerBrandRows(
            $userId,
            (string) $request->input('brand_ids', ''),
            $originalName,
            $originalMid
        );

        if ($existingRows->isEmpty()) {
            return redirect()->back()->with('error', 'No matching brand record was found to update for your account.');
        }

        $newName = trim((string) $request->input('name'));
        $newMid = (int) $request->input('maincategory');
        $newTno = trim((string) ($request->input('tno') ?? ''));
        $newCats = array_values(array_unique(array_map('intval', (array) $request->input('category', []))));
        sort($newCats);

        $existingCats = $existingRows->pluck('category_id')->map(fn ($v) => (int) $v)->unique()->sort()->values()->all();
        $existingTno = trim((string) ($existingRows->first()->trademarkno ?? ''));
        $hasNewImage = $request->hasFile('image') && $request->file('image')->isValid();

        $hasChanges = ($newName !== $originalName)
            || ($newMid !== $originalMid)
            || ($newTno !== $existingTno)
            || ($newCats !== $existingCats)
            || $hasNewImage;

        $isCurrentlyApproved = $existingRows->every(fn ($r) => $r->type === 'Registered');

        if (!$hasChanges && $isCurrentlyApproved) {
            return redirect()->back()->with('warning', 'No changes were detected in brand details.');
        }

        $firstRow = $existingRows->first();
        $cmpId = (int) ($firstRow->company_id ?: (Company::where('user_id', $userId)->value('id') ?: 0));
        $imagePath = $hasNewImage
            ? $this->storeBrandLogo($request->file('image'))
            : ($firstRow->image ?: 'brand/default.png');

        DB::transaction(function () use ($existingRows, $newCats, $newName, $newMid, $newTno, $imagePath, $cmpId, $userId) {
            $resolvedEditType = \App\Filament\Resources\BrandResource::isMissingTrademark($newTno)
                ? 'Unregistred'
                : 'Processing';
            $updatePayload = [
                'name'          => $newName,
                'mid'           => $newMid,
                'trademarkno'   => $newTno !== '' ? $newTno : null,
                'image'         => $imagePath,
                'type'          => $resolvedEditType,
                'adminresponse' => 'Edited by seller - pending admin approval',
            ];

            $rowsByCategory = $existingRows->keyBy(fn ($r) => (int) $r->category_id);

            foreach ($newCats as $catId) {
                if ($rowsByCategory->has($catId)) {
                    $rowsByCategory->get($catId)->update($updatePayload);
                } else {
                    Brand::create(array_merge($updatePayload, [
                        'category_id' => $catId,
                        'company_id'  => $cmpId,
                        'status'      => '1',
                        'user_id'     => $userId,
                    ]));
                }
            }

            foreach ($existingRows as $row) {
                if (!in_array((int) $row->category_id, $newCats, true)) {
                    if (Product::where('brand_id', $row->id)->exists()) {
                        $row->update(array_merge($updatePayload, ['status' => 0]));
                    } else {
                        $row->delete();
                    }
                }
            }
        });

        Cache::forget('admin_processing_brands_badge');

        try {
            app(\App\Services\NotificationService::class)->notifyAdmins(
                "Brand Edited (Re-approval Needed): {$newName}",
                'Seller (' . (Auth::user()->name ?? 'Seller') . ") modified brand '{$newName}' details. Status reset to Processing.",
                [
                    'image'     => ($imagePath && $imagePath !== 'brand/default.png') ? $imagePath : null,
                    'deep_link' => $cmpId ? url("/admin/brands/{$cmpId}/edit") : url('/admin/brands'),
                    'screen'    => 'admin_brand_review',
                    'screenid'  => (string) $cmpId,
                ]
            );
        } catch (\Throwable $e) {}

        return redirect()->back()->with('success', "Brand \"{$newName}\" updated successfully and sent to Admin Panel for approval.");
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Brand  $brand
     * @return \Illuminate\Http\Response
     */
    public function show(Brand $brand)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Brand  $brand
     * @return \Illuminate\Http\Response
     */
    public function edit(Brand $brand)
    {
        //
    }

    /**
     * Resolve grouped seller brand rows safely scoped to the seller account.
     */
    private function resolveSellerBrandRows(int $userId, string $brandIdsCsv = '', string $brandName = '', int $mid = 0)
    {
        $rawBrandIds = array_values(array_unique(array_filter(array_map('intval', explode(',', $brandIdsCsv)))));

        if (!empty($rawBrandIds)) {
            $rows = Brand::where('user_id', $userId)
                ->whereIn('id', $rawBrandIds)
                ->get();
            if ($rows->isNotEmpty()) {
                return $rows;
            }
        }

        if ($brandName === '') {
            return collect();
        }

        $query = Brand::where('user_id', $userId)->where('name', $brandName);
        if ($mid > 0) {
            $query->where('mid', $mid);
        }

        return $query->get();
    }

    /**
     * Toggle active/deactive status for all rows in a seller brand group.
     */
    public function toggleStatus(Request $request)
    {
        $request->validate([
            'target_status' => 'required|in:0,1',
        ]);

        $userId = Auth::user()->resolveSellerUserId();
        $brandNameInput = trim((string) $request->input('brand_name', ''));
        $mid = (int) $request->input('mid', 0);

        $existingRows = $this->resolveSellerBrandRows(
            $userId,
            (string) $request->input('brand_ids', ''),
            $brandNameInput,
            $mid
        );

        if ($existingRows->isEmpty()) {
            return redirect()->back()->with('error', 'No matching brand record was found for your account.');
        }

        $rowIds = $existingRows->pluck('id')->map(fn ($id) => (int) $id)->all();
        $targetStatus = (string) $request->input('target_status');
        $brandName = trim((string) ($existingRows->first()->name ?? $brandNameInput));

        Brand::where('user_id', $userId)
            ->whereIn('id', $rowIds)
            ->update(['status' => $targetStatus]);

        Cache::forget('admin_processing_brands_badge');
        Cache::forget('admin_active_products_badge');

        $actionLabel = $targetStatus === '1' ? 'activated' : 'deactivated';

        return redirect()->back()->with('success', "Brand \"{$brandName}\" {$actionLabel} successfully.");
    }

    /**
     * Delete a seller brand group when no products are linked to its brand IDs.
     */
    public function deleteGroup(Request $request)
    {
        $userId = Auth::user()->resolveSellerUserId();
        $brandNameInput = trim((string) $request->input('brand_name', ''));
        $mid = (int) $request->input('mid', 0);

        $existingRows = $this->resolveSellerBrandRows(
            $userId,
            (string) $request->input('brand_ids', ''),
            $brandNameInput,
            $mid
        );

        if ($existingRows->isEmpty()) {
            return redirect()->back()->with('error', 'No matching brand record was found to delete for your account.');
        }

        $rowIds = $existingRows->pluck('id')->map(fn ($id) => (int) $id)->all();
        $brandName = trim((string) ($existingRows->first()->name ?? $brandNameInput));

        $linkedProductsCount = Product::whereIn('brand_id', $rowIds)->count();
        if ($linkedProductsCount > 0) {
            return redirect()->back()->with(
                'error',
                "Cannot delete \"{$brandName}\" because {$linkedProductsCount} product(s) are linked to it. Please deactivate the brand or delete its linked products first."
            );
        }

        DB::transaction(function () use ($userId, $rowIds) {
            Brand::where('user_id', $userId)
                ->whereIn('id', $rowIds)
                ->delete();
        });

        Cache::forget('admin_processing_brands_badge');
        Cache::forget('admin_active_products_badge');

        return redirect()->back()->with('success', "Brand \"{$brandName}\" deleted successfully.");
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Brand  $brand
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Brand $brand)
    {
        $id = (int) $request->upid;
        $status = in_array((string) $request->changestatus, ['0', '1'], true) ? (string) $request->changestatus : '0';
        $userId = Auth::user()->resolveSellerUserId();

        Brand::where('user_id', $userId)->where('id', $id)->update(['status' => $status]);
        Cache::forget('admin_processing_brands_badge');
        Cache::forget('admin_active_products_badge');

        return redirect()->back()->with('success', 'Brand status updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Brand  $brand
     * @return \Illuminate\Http\Response
     */
    public function destroy(Brand $brand)
    {
        $userId = Auth::user()->resolveSellerUserId();
        if ((int) $brand->user_id !== (int) $userId) {
            return redirect()->back()->with('error', 'Unauthorized brand action.');
        }

        if (Product::where('brand_id', $brand->id)->exists()) {
            return redirect()->back()->with('error', 'Cannot delete this brand because products are linked to it. Please deactivate it instead.');
        }

        $brand->delete();
        Cache::forget('admin_processing_brands_badge');
        Cache::forget('admin_active_products_badge');

        return redirect()->back()->with('success', 'Brand deleted successfully.');
    }
}
