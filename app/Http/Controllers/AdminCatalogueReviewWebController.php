<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Services\ProductCatalogueApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class AdminCatalogueReviewWebController extends Controller
{
    public function __construct(
        private ProductCatalogueApprovalService $approvalService
    ) {
        $this->middleware('auth');
    }

    private function ensureAdmin(): void
    {
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            abort(403, 'Forbidden: Administrator privileges required for this catalogue review area.');
        }
    }

    /**
     * Display the Administrative Catalogue Review Queue.
     */
    public function queue(Request $request)
    {
        $this->ensureAdmin();

        $currentStatus = $request->input('status', 'pending');
        $filters = $request->only(['category_id', 'brand_id', 'company_id', 'search', 'date_from', 'date_to']);

        if ($currentStatus === 'gst_review') {
            $filters['has_gst_included'] = 1;
            $filters['status'] = null;
        } elseif ($currentStatus === 'pending') {
            $filters['status'] = null; // triggers pending_review & resubmitted
        } elseif ($currentStatus !== 'all') {
            $filters['status'] = $currentStatus;
        } else {
            $filters['status'] = 'all';
        }

        $products = $this->approvalService->getReviewQueue($filters, 15);

        // Counts for tabs
        $counts = [
            'pending'               => Product::whereIn('approval_status', ['pending_review', 'resubmitted'])->count(),
            'gst_review'            => Product::where('has_gst_included', 1)->whereIn('approval_status', ['pending_review', 'resubmitted'])->count(),
            'pending_review'        => Product::where('approval_status', 'pending_review')->count(),
            'resubmitted'           => Product::where('approval_status', 'resubmitted')->count(),
            'corrections_requested' => Product::where('approval_status', 'corrections_requested')->count(),
            'rejected'              => Product::where('approval_status', 'rejected')->count(),
            'approved'              => Product::where('approval_status', 'approved')->count(),
            'all'                   => Product::count(),
        ];

        $categories = Category::orderBy('name')->get(['id', 'name']);
        $brands     = Brand::orderBy('name')->get(['id', 'name']);
        $companies  = Company::orderBy('name')->get(['id', 'name']);

        return view('admin.catalogue.review-queue', compact(
            'products',
            'counts',
            'currentStatus',
            'categories',
            'brands',
            'companies'
        ));
    }

    /**
     * Show comprehensive product review detail page for admin moderation.
     */
    public function show(int $id)
    {
        $this->ensureAdmin();

        $product = Product::findOrFail($id);
        $details = $this->approvalService->getReviewDetails($product);

        return view('admin.catalogue.review-detail', $details);
    }

    /**
     * Admin Action: Approve product and publish to live marketplace.
     */
    public function approve(Request $request, int $id)
    {
        $this->ensureAdmin();

        $product = Product::findOrFail($id);

        try {
            $this->approvalService->approveProduct($product, auth()->user(), $request->input('notes'));
            Cache::forget('admin_active_products_badge');

            $msg = "Product '{$product->name}' has been approved and removed from pending reviews.";
            if ($request->headers->has('referer')) {
                return back()->with('success', $msg);
            }
            return redirect()->route('admin.catalogue.reviews')->with('success', $msg);
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?: 'Product approval failed validation.';
            return back()->with('error', $msg);
        } catch (\Throwable $e) {
            return back()->with('error', \App\Helper\Helper::friendlyError($e, 'Unable to approve product right now. Please try again.'));
        }
    }

    /**
     * Admin Action: Approve multiple selected pending products in bulk.
     */
    public function bulkApprove(Request $request)
    {
        $this->ensureAdmin();

        $productIds = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('product_ids', [])))));
        if (empty($productIds)) {
            return back()->with('error', 'Please select at least one product to approve.');
        }

        $products = Product::whereIn('id', $productIds)->get();
        if ($products->isEmpty()) {
            return back()->with('error', 'No matching pending products were found.');
        }

        $approvedCount = 0;
        $errors = [];

        foreach ($products as $product) {
            try {
                $this->approvalService->approveProduct(
                    $product,
                    auth()->user(),
                    $request->input('notes', 'Bulk approved from GST Review Bucket.')
                );
                $approvedCount++;
            } catch (ValidationException $e) {
                $reason = collect($e->errors())->flatten()->first() ?: 'Validation failed';
                $errors[] = "{$product->name}: {$reason}";
            } catch (\Throwable $e) {
                $errors[] = "{$product->name}: " . $e->getMessage();
            }
        }

        Cache::forget('admin_active_products_badge');

        if ($approvedCount > 0 && empty($errors)) {
            return back()->with('success', "{$approvedCount} product(s) approved, published live, and moved to Review History.");
        }

        if ($approvedCount > 0 && !empty($errors)) {
            return back()
                ->with('success', "{$approvedCount} product(s) approved and moved to Review History.")
                ->with('error', 'Some products could not be approved: ' . implode(' | ', $errors));
        }

        return back()->with('error', 'Unable to approve selected products: ' . implode(' | ', $errors));
    }

    /**
     * Admin Action: Update product attribute pricing (Display Price, Factory Price, MRP).
     */
    public function updatePricing(Request $request, int $id)
    {
        $this->ensureAdmin();

        $product = Product::findOrFail($id);
        $attributesData = $request->input('attributes', []);
        $groupsData = $request->input('groups', []);

        $updatedCount = 0;

        // 1. Group-level pricing update
        if (!empty($groupsData) && is_array($groupsData)) {
            $pricingService = app(\App\Services\PaintPricingService::class);
            $existingGroups = $pricingService->formatShadeGroupsForProduct($product);

            foreach ($groupsData as $gKey => $gVal) {
                $groupName = $gVal['name'] ?? $gKey;
                $packs = $gVal['packs'] ?? [];

                $matchedShades = [];
                foreach ($existingGroups as $eg) {
                    if (strcasecmp($eg['name'], $groupName) === 0 || ($eg['group_id'] ?? '') === $gKey) {
                        $matchedShades = (array)($eg['shades'] ?? []);
                        break;
                    }
                }

                foreach ($packs as $packId => $pData) {
                    $updates = [];
                    if (isset($pData['price']) && is_numeric($pData['price'])) {
                        $updates['price'] = round((float)$pData['price'], 2);
                    }
                    if (isset($pData['seller_price']) && is_numeric($pData['seller_price'])) {
                        $updates['seller_price'] = round((float)$pData['seller_price'], 2);
                    }
                    if (isset($pData['mrp'])) {
                        $updates['mrp'] = is_numeric($pData['mrp']) ? round((float)$pData['mrp'], 2) : null;
                    }

                    if (!empty($updates)) {
                        $q = \App\Models\ProductAttributes::where('product_id', $product->id)->where('quantity', $packId);
                        if (!empty($matchedShades)) {
                            $q->whereIn('color', $matchedShades);
                        } else {
                            $q->where('group_name', $groupName);
                        }
                        $count = $q->update($updates);
                        $updatedCount += $count;
                    }
                }
            }
        }

        // 2. Individual attribute update
        foreach ($attributesData as $attrId => $vals) {
            $attr = \App\Models\ProductAttributes::where('product_id', $product->id)->find($attrId);
            if ($attr) {
                $updates = [];
                if (isset($vals['price']) && is_numeric($vals['price'])) {
                    $updates['price'] = round((float)$vals['price'], 2);
                }
                if (isset($vals['seller_price']) && is_numeric($vals['seller_price'])) {
                    $updates['seller_price'] = round((float)$vals['seller_price'], 2);
                }
                if (isset($vals['mrp'])) {
                    $updates['mrp'] = is_numeric($vals['mrp']) ? round((float)$vals['mrp'], 2) : null;
                }
                if (isset($vals['is_gst_included'])) {
                    $updates['is_gst_included'] = (int)$vals['is_gst_included'] === 1;
                }
                if (!empty($updates)) {
                    $attr->update($updates);
                    $updatedCount++;
                }
            }
        }

        // Record in review audit history
        \App\Models\ProductReviewHistory::create([
            'product_id'      => $product->id,
            'company_id'      => $product->user?->company?->id ?? 0,
            'seller_user_id'  => $product->user_id,
            'reviewer_id'     => auth()->id(),
            'action'          => 'pricing_adjusted_by_admin',
            'previous_status' => $product->approval_status,
            'new_status'      => $product->approval_status,
            'notes'           => "Admin updated pricing on {$updatedCount} SKU attribute(s).",
            'metadata'        => $attributesData,
        ]);

        if ($request->boolean('approve_after_save')) {
            try {
                $this->approvalService->approveProduct(
                    $product->fresh(),
                    auth()->user(),
                    'Display price verified & product approved from GST Review Bucket.'
                );
                Cache::forget('admin_active_products_badge');
                return back()->with('success', "Pricing saved ({$updatedCount} SKUs) and '{$product->name}' approved live & moved to Review History!");
            } catch (ValidationException $e) {
                $msg = collect($e->errors())->flatten()->first() ?: 'Validation failed';
                return back()->with('error', "Pricing saved, but approval failed: {$msg}");
            } catch (\Throwable $e) {
                return back()->with('error', 'Pricing saved, but approval failed: ' . $e->getMessage());
            }
        }

        return back()->with('success', "Product pricing updated successfully ({$updatedCount} SKUs modified).");
    }

    /**
     * Admin Action: Reject product submission with reason.
     */
    public function reject(Request $request, int $id)
    {
        $this->ensureAdmin();

        $request->validate([
            'reason' => 'required|string|min:3|max:1000',
        ]);

        $product = Product::findOrFail($id);

        try {
            $this->approvalService->rejectProduct($product, auth()->user(), $request->input('reason'));

            return redirect()->route('admin.catalogue.reviews')
                ->with('success', "Product '{$product->name}' has been rejected. Seller notified.");
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?: 'Product rejection failed.';
            return back()->with('error', $msg);
        } catch (\Throwable $e) {
            return back()->with('error', \App\Helper\Helper::friendlyError($e, 'Unable to reject product right now. Please try again.'));
        }
    }

    /**
     * Admin Action: Request corrections from seller with instructions.
     */
    public function requestCorrections(Request $request, int $id)
    {
        $this->ensureAdmin();

        $request->validate([
            'instructions' => 'required|string|min:3|max:1000',
        ]);

        $product = Product::findOrFail($id);

        try {
            $this->approvalService->requestCorrections($product, auth()->user(), $request->input('instructions'));

            return redirect()->route('admin.catalogue.reviews')
                ->with('success', "Corrections requested for product '{$product->name}'. Product returned to seller.");
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?: 'Correction request could not be sent.';
            return back()->with('error', $msg);
        } catch (\Throwable $e) {
            return back()->with('error', \App\Helper\Helper::friendlyError($e, 'Unable to send correction request right now. Please try again.'));
        }
    }
}

