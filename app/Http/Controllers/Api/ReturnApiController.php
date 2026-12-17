<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Services\ReturnManagementService;
use App\Services\SellerPayoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReturnApiController extends Controller
{
    public function __construct(
        protected ReturnManagementService $returnService,
        protected SellerPayoutService $payoutService
    ) {
    }

    /**
     * GET /api/returns/policies
     * Return eligibility policies & 21-day payout/return window metadata for Buyer App.
     */
    public function policies(): JsonResponse
    {
        $reasons = [];
        foreach (config('returns.reasons', []) as $code => $meta) {
            $reasons[] = [
                'code'           => $code,
                'label'          => $meta['label'],
                'eligible'       => (bool) ($meta['eligible'] ?? false),
                'responsibility' => $meta['responsibility'] ?? 'seller',
                'description'    => $meta['description'] ?? '',
            ];
        }

        return response()->json([
            'status' => true,
            'code'   => 100,
            'data'   => [
                'cancel_window_hours'       => (int) config('returns.cancel_window_hours', 24),
                'cancel_reasons'            => app(\App\Services\OrderWindowPolicyService::class)->getCancelReasons(),
                'return_window_days'        => (int) config('returns.return_window_days', 21),
                'seller_payout_window_days' => (int) config('returns.seller_payout_window_days', 21),
                'max_evidence_images'       => (int) config('returns.max_evidence_images', 5),
                'reasons'                   => $reasons,
            ],
        ]);
    }

    /**
     * GET/POST /api/returns/eligibility
     * Inspect an order's line items, pack sizes, and remaining eligible return quantities.
     */
    public function eligibility(Request $request): JsonResponse
    {
        $orderNo = trim((string) ($request->input('orderno') ?? $request->route('orderno') ?? ''));
        $orderId = (int) $request->input('order_id', 0);
        $customerId = (int) ($request->input('customer_id') ?? $request->user()?->id ?? 0);

        if ($orderId <= 0 && $orderNo === '') {
            return response()->json(['status' => false, 'code' => 422, 'msg' => 'Order ID or order number is required.'], 422);
        }

        $order = $orderId > 0
            ? Order::find($orderId)
            : Order::where('orderno', $orderNo)->first();

        if (!$order) {
            return response()->json(['status' => false, 'code' => 404, 'msg' => 'Order not found.'], 404);
        }

        $eligibility = $this->returnService->getEligibleOrderItems($order, $customerId > 0 ? $customerId : null);

        return response()->json([
            'status' => true,
            'code'   => 100,
            'msg'    => 'Return eligibility loaded.',
            'data'   => array_merge([
                'order_id' => $order->id,
                'orderno'  => $order->orderno,
            ], $eligibility),
        ]);
    }

    /**
     * GET /api/returns?customer_id=...
     * List buyer return requests with items, evidence & tracking.
     */
    public function buyerIndex(Request $request): JsonResponse
    {
        $customerId = (int) ($request->input('customer_id') ?? $request->user()?->id ?? 0);
        if ($customerId <= 0) {
            return response()->json(['status' => false, 'code' => 422, 'msg' => 'Customer ID is required.'], 422);
        }

        $query = ReturnRequest::where('customer_id', $customerId)
            ->with(['items', 'evidence', 'shipments', 'refund', 'replacement', 'statusHistory'])
            ->orderByDesc('id');

        if ($request->filled('orderno')) {
            $query->where('orderno', trim((string) $request->input('orderno')));
        }

        $returns = $query->paginate(20);

        return response()->json([
            'status' => true,
            'code'   => 100,
            'msg'    => 'Return requests loaded.',
            'data'   => $returns->items(),
            'pagination' => [
                'total'        => $returns->total(),
                'current_page' => $returns->currentPage(),
                'last_page'    => $returns->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/returns/{rmaOrId}
     */
    public function buyerShow(Request $request, string $rmaOrId): JsonResponse
    {
        $customerId = (int) ($request->input('customer_id') ?? $request->user()?->id ?? 0);

        $rma = ReturnRequest::with([
            'items',
            'evidence',
            'sellerResponses',
            'statusHistory',
            'shipments',
            'inspections',
            'refund',
            'replacement',
        ])
            ->where(function ($q) use ($rmaOrId) {
                if (ctype_digit($rmaOrId)) {
                    $q->where('id', (int) $rmaOrId);
                } else {
                    $q->where('rma_number', $rmaOrId);
                }
            })
            ->first();

        if (!$rma) {
            return response()->json(['status' => false, 'code' => 404, 'msg' => 'Return request not found.'], 404);
        }

        if ($customerId > 0 && (int) $rma->customer_id !== $customerId) {
            return response()->json(['status' => false, 'code' => 403, 'msg' => 'Unauthorized access to return request.'], 403);
        }

        unset($rma->admin_remarks);

        return response()->json([
            'status' => true,
            'code'   => 100,
            'data'   => $rma,
        ]);
    }

    /**
     * POST /api/returns
     * Create partial/full item/pack-size return request from Buyer App.
     */
    public function buyerStore(Request $request): JsonResponse
    {
        $rawItems = $request->input('items');
        if (is_string($rawItems)) {
            $decoded = json_decode($rawItems, true);
            if (is_array($decoded)) {
                $request->merge(['items' => $decoded]);
            }
        }

        $validated = $request->validate([
            'order_id'          => 'nullable|integer',
            'orderno'           => 'nullable|string|max:64',
            'customer_id'       => 'required|integer|min:1',
            'reason_code'       => 'required|string|max:64',
            'return_type'       => 'nullable|string|in:refund,replacement',
            'remarks'           => 'nullable|string|max:1500',
            'batch_number'      => 'nullable|string|max:80',
            'mfg_date'          => 'nullable|string|max:48',
            'shade_code'        => 'nullable|string|max:80',
            'product_condition' => 'nullable|string|max:80',
            'idempotency_key'   => 'nullable|string|max:100',
            'items'             => 'required|array|min:1',
            'items.*.return_qty'=> 'required|integer|min:1',
        ]);

        $order = !empty($validated['order_id'])
            ? Order::find((int) $validated['order_id'])
            : Order::where('orderno', trim((string) ($validated['orderno'] ?? '')))->first();

        if (!$order) {
            return response()->json(['status' => false, 'code' => 404, 'msg' => 'Order not found.'], 404);
        }

        $files = $request->file('evidence', []);
        if (!is_array($files)) {
            $files = [$files];
        }

        $rma = $this->returnService->createReturnRequest(
            $order,
            (int) $validated['customer_id'],
            $validated,
            $files
        );

        return response()->json([
            'status' => true,
            'code'   => 100,
            'msg'    => "Return request {$rma->rma_number} submitted successfully.",
            'data'   => $rma,
        ], 201);
    }

    /**
     * GET /api/v2/seller/payout-schedule
     * Returns Seller 21-day post-dispatch payout summary + per-order countdown rows.
     */
    public function sellerPayoutSchedule(Request $request): JsonResponse
    {
        $user = $request->user();
        $sellerId = $user ? (int) $user->id : (int) $request->input('seller_id', 0);

        $this->payoutService->syncOverdueSettlements($sellerId);
        $summary = $this->payoutService->getSellerSummary($sellerId);

        $settlements = \App\Models\SellerSettlement::where('seller_user_id', $sellerId)
            ->with('order')
            ->orderByDesc('id')
            ->paginate(20);

        $rows = collect($settlements->items())->map(function ($st) {
            return [
                'id'                       => $st->id,
                'settlement_ref'           => $st->settlement_ref,
                'order_id'                 => $st->order_id,
                'orderno'                  => $st->order?->orderno,
                'gross_order_amount'       => (float) $st->gross_order_amount,
                'total_platform_deduction' => (float) $st->total_platform_deduction,
                'net_seller_payable'       => (float) $st->net_seller_payable,
                'disputed_hold_amount'     => (float) ($st->disputed_hold_amount ?? 0),
                'approved_return_deduction'=> (float) ($st->approved_return_deduction ?? 0),
                'payable_after_returns'    => $st->effectivePayable(),
                'settlement_status'        => $st->settlement_status,
                'payout_reference'         => $st->payout_reference,
                'payout_mode'              => $st->payout_mode,
                'window'                   => $st->payout_window_metrics,
            ];
        });

        return response()->json([
            'status'  => true,
            'summary' => $summary,
            'data'    => $rows,
        ]);
    }

    /**
     * GET /api/v2/seller/returns
     */
    public function sellerIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        $sellerId = $user ? (int) $user->id : 0;

        $returns = ReturnRequest::where('seller_user_id', $sellerId)
            ->with(['items', 'evidence', 'customer', 'statusHistory'])
            ->orderByDesc('id')
            ->paginate(20);

        return response()->json(['status' => true, 'data' => $returns]);
    }

    /**
     * POST /api/v2/seller/returns/{id}/respond
     */
    public function sellerRespond(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $rma = ReturnRequest::findOrFail($id);

        $validated = $request->validate([
            'action'   => 'required|string|in:accept,dispute,offer_replacement,request_info',
            'reason'   => 'nullable|string|max:255',
            'comments' => 'nullable|string|max:1500',
        ]);

        $updated = $this->returnService->sellerRespond(
            $rma,
            (int) $user->id,
            $user->name ?? 'Seller',
            $validated['action'],
            $validated,
            $request->file('evidence')
        );

        return response()->json(['status' => true, 'message' => 'Response recorded.', 'data' => $updated]);
    }

    /**
     * GET /api/v2/admin/returns
     */
    public function adminIndex(Request $request): JsonResponse
    {
        $query = ReturnRequest::with(['items', 'customer', 'company', 'refund', 'replacement'])
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return response()->json([
            'status'  => true,
            'metrics' => $this->returnService->getAdminMetrics(),
            'data'    => $query->paginate(25),
        ]);
    }

    /**
     * POST /api/v2/admin/returns/{id}/review
     */
    public function adminReview(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $rma = ReturnRequest::findOrFail($id);

        $validated = $request->validate([
            'decision'           => 'required|string|in:under_review,request_seller,approve,reject,override_dispute,close',
            'remarks'            => 'nullable|string|max:1500',
            'rejection_reason'   => 'nullable|string|max:1000',
            'freight_payer'      => 'nullable|string|in:seller,logistics,platform,buyer',
            'return_type'        => 'nullable|string|in:refund,replacement',
            'is_policy_override' => 'nullable|boolean',
            'override_reason'    => 'nullable|string|max:1000',
        ]);

        $updated = $this->returnService->adminReviewAction(
            $rma,
            $user ? (int) $user->id : 1,
            $user?->name ?? 'Admin',
            $validated['decision'],
            $validated
        );

        return response()->json(['status' => true, 'data' => $updated]);
    }
}
