<?php

namespace App\Http\Controllers;

use App\Models\ReturnRequest;
use App\Services\ReturnManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SellerReturnWebController extends Controller
{
    public function __construct(
        protected ReturnManagementService $returnService
    ) {
    }

    public function index(Request $request): View
    {
        $user = auth()->user();
        $sellerId = ($user && method_exists($user, 'resolveSellerUserId'))
            ? $user->resolveSellerUserId()
            : ($user ? (int) $user->id : 0);

        $query = ReturnRequest::where('seller_user_id', $sellerId)
            ->with(['items', 'customer', 'order', 'evidence'])
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $returns = $query->paginate(15)->withQueryString();

        $summary = [
            'total'            => ReturnRequest::where('seller_user_id', $sellerId)->count(),
            'action_required'  => ReturnRequest::where('seller_user_id', $sellerId)->whereIn('status', [ReturnRequest::STATUS_REQUESTED, ReturnRequest::STATUS_SELLER_RESPONSE_PENDING])->count(),
            'disputed'         => ReturnRequest::where('seller_user_id', $sellerId)->where('status', ReturnRequest::STATUS_SELLER_DISPUTED)->count(),
            'active_hold_amt'  => (float) ReturnRequest::where('seller_user_id', $sellerId)->whereIn('status', ReturnRequest::SETTLEMENT_HOLD_STATUSES)->sum('total_return_amount'),
        ];

        return view('seller.returns.index', compact('returns', 'summary'));
    }

    public function show(int $id): View
    {
        $user = auth()->user();
        $sellerId = ($user && method_exists($user, 'resolveSellerUserId'))
            ? $user->resolveSellerUserId()
            : ($user ? (int) $user->id : 0);

        $rma = ReturnRequest::with([
            'items',
            'evidence',
            'sellerResponses',
            'statusHistory',
            'shipments',
            'inspections',
            'replacement',
            'order',
            'customer',
        ])->findOrFail($id);

        if ($user && !$user->isAdmin() && (int) $rma->seller_user_id !== $sellerId) {
            abort(403, 'Unauthorized. You can only view return requests for your own orders.');
        }

        // Hide confidential admin internal remarks
        unset($rma->admin_remarks);

        return view('seller.returns.show', compact('rma'));
    }

    public function respond(Request $request, int $id): RedirectResponse
    {
        $user = auth()->user();
        $sellerId = ($user && method_exists($user, 'resolveSellerUserId'))
            ? $user->resolveSellerUserId()
            : ($user ? (int) $user->id : 0);
        $rma = ReturnRequest::findOrFail($id);

        if ($user && !$user->isAdmin() && (int) $rma->seller_user_id !== $sellerId) {
            abort(403, 'Unauthorized.');
        }

        $validated = $request->validate([
            'action'   => 'required|string|in:accept,dispute,offer_replacement,request_info',
            'reason'   => 'nullable|string|max:255',
            'comments' => 'nullable|string|max:1500',
            'evidence' => 'nullable|file|mimes:jpg,jpeg,png,webp,mp4,mov,pdf|max:10240',
        ]);

        $this->returnService->sellerRespond(
            $rma,
            (int) $rma->seller_user_id,
            $user?->name ?? 'Seller',
            $validated['action'],
            $validated,
            $request->file('evidence')
        );

        return redirect()->route('seller.returns.show', $rma->id)->with('success', 'Your response has been recorded on RMA ' . $rma->rma_number . '.');
    }
}
