<?php

namespace App\Http\Controllers;

use App\Models\ReturnRequest;
use App\Models\User;
use App\Services\ReturnManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminReturnWebController extends Controller
{
    public function __construct(
        protected ReturnManagementService $returnService
    ) {
    }

    public function index(Request $request): View
    {
        $query = ReturnRequest::with(['items', 'customer', 'seller', 'company', 'order', 'refund', 'replacement'])
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('reason_code')) {
            $query->where('reason_code', $request->input('reason_code'));
        }
        if ($request->filled('return_type')) {
            $query->where('return_type', $request->input('return_type'));
        }
        if ($request->filled('seller_user_id')) {
            $query->where('seller_user_id', (int) $request->input('seller_user_id'));
        }
        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term) {
                $q->where('rma_number', 'like', "%{$term}%")
                  ->orWhere('orderno', 'like', "%{$term}%");
            });
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $returns = $query->paginate(20)->withQueryString();
        $metrics = $this->returnService->getAdminMetrics();
        $reasons = config('returns.reasons', []);
        $statuses = ReturnRequest::ALL_STATUSES;
        $sellers = User::select('id', 'name', 'email')->orderBy('name')->get();

        return view('admin.returns.index', compact('returns', 'metrics', 'reasons', 'statuses', 'sellers'));
    }

    public function show(int $id): View
    {
        $rma = ReturnRequest::with([
            'items',
            'evidence',
            'sellerResponses',
            'statusHistory',
            'inspections',
            'shipments',
            'refund',
            'replacement',
            'ledgerEntries',
            'order.settlement',
            'customer',
            'seller',
            'company',
        ])->findOrFail($id);

        return view('admin.returns.show', compact('rma'));
    }

    public function review(Request $request, int $id): RedirectResponse
    {
        $rma = ReturnRequest::findOrFail($id);
        $user = auth()->user();

        $validated = $request->validate([
            'decision'           => 'required|string|in:under_review,request_seller,approve,reject,override_dispute,close',
            'remarks'            => 'nullable|string|max:1500',
            'rejection_reason'   => 'nullable|string|max:1000',
            'freight_payer'      => 'nullable|string|in:seller,logistics,platform,buyer',
            'return_type'        => 'nullable|string|in:refund,replacement',
            'is_policy_override' => 'nullable|boolean',
            'override_reason'    => 'nullable|string|max:1000',
        ]);

        $this->returnService->adminReviewAction(
            $rma,
            $user ? (int) $user->id : 1,
            $user?->name ?? 'Operations Admin',
            $validated['decision'],
            $validated
        );

        return redirect()->route('admin.returns.show', $rma->id)->with('success', "Return {$rma->rma_number} updated successfully.");
    }

    public function schedulePickup(Request $request, int $id): RedirectResponse
    {
        $rma = ReturnRequest::findOrFail($id);
        $user = auth()->user();

        $validated = $request->validate([
            'courier_name'        => 'required|string|max:120',
            'awb_lr_number'       => 'nullable|string|max:120',
            'freight_payer'       => 'required|string|in:seller,logistics,platform,buyer',
            'freight_amount'      => 'nullable|numeric|min:0',
            'pickup_address'      => 'nullable|string|max:500',
            'drop_address'        => 'nullable|string|max:500',
            'pickup_scheduled_at' => 'nullable|date',
            'tracking_url'        => 'nullable|string|max:500',
            'notes'               => 'nullable|string|max:1000',
        ]);

        $this->returnService->scheduleReversePickup(
            $rma,
            $user ? (int) $user->id : 1,
            $user?->name ?? 'Operations Admin',
            $validated
        );

        return redirect()->route('admin.returns.show', $rma->id)->with('success', "Reverse pickup scheduled for {$rma->rma_number}.");
    }

    public function updateShipment(Request $request, int $id, int $shipmentId): RedirectResponse
    {
        $rma = ReturnRequest::findOrFail($id);
        $user = auth()->user();

        $validated = $request->validate([
            'stage'         => 'required|string|in:picked_up,in_transit,received',
            'awb_lr_number' => 'nullable|string|max:120',
        ]);

        $this->returnService->updateShipmentStage(
            $rma,
            $shipmentId,
            $validated['stage'],
            $user ? (int) $user->id : 1,
            $user?->name ?? 'Warehouse Ops',
            $validated['awb_lr_number'] ?? null
        );

        return redirect()->route('admin.returns.show', $rma->id)->with('success', "Shipment stage updated to {$validated['stage']}.");
    }

    public function recordInspection(Request $request, int $id): RedirectResponse
    {
        $rma = ReturnRequest::findOrFail($id);
        $user = auth()->user();

        $validated = $request->validate([
            'received_qty'    => 'required|integer|min:0|max:100000',
            'passed_qty'      => 'required|integer|min:0|max:100000',
            'condition_grade' => 'required|string|in:sealed,damaged_packaging,leaked,wrong_item,opened_used,defective',
            'result'          => 'required|string|in:passed,partial,failed',
            'remarks'         => 'nullable|string|max:1500',
            'evidence'        => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $this->returnService->recordInspection(
            $rma,
            $user ? (int) $user->id : 1,
            $user?->name ?? 'QC Inspector',
            $validated,
            $request->file('evidence')
        );

        return redirect()->route('admin.returns.show', $rma->id)->with('success', "Physical inspection recorded for {$rma->rma_number}.");
    }

    public function processRefund(Request $request, int $id): RedirectResponse
    {
        $rma = ReturnRequest::findOrFail($id);
        $user = auth()->user();

        $validated = $request->validate([
            'refund_amount'     => 'required|numeric|min:0.01',
            'refund_mode'       => 'required|string|in:payu,bank_transfer,wallet,credit_note',
            'gateway_refund_id' => 'nullable|string|max:120',
            'notes'             => 'nullable|string|max:1000',
        ]);

        $this->returnService->processRefund(
            $rma,
            $user ? (int) $user->id : 1,
            $user?->name ?? 'Finance Admin',
            $validated
        );

        return redirect()->route('admin.returns.show', $rma->id)->with('success', "Refund processed & ledger adjusted for {$rma->rma_number}.");
    }

    public function updateReplacement(Request $request, int $id): RedirectResponse
    {
        $rma = ReturnRequest::findOrFail($id);
        $user = auth()->user();

        $validated = $request->validate([
            'status'           => 'required|string|in:pending,dispatched,delivered,cancelled',
            'transporter_name' => 'nullable|string|max:120',
            'lr_awb_number'    => 'nullable|string|max:120',
            'notes'            => 'nullable|string|max:1000',
        ]);

        $this->returnService->updateReplacement(
            $rma,
            $user ? (int) $user->id : 1,
            $user?->name ?? 'Operations Admin',
            $validated
        );

        return redirect()->route('admin.returns.show', $rma->id)->with('success', "Replacement tracking updated for {$rma->rma_number}.");
    }

    public function exportCsv(Request $request)
    {
        $rows = ReturnRequest::with(['items', 'customer', 'company', 'refund'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByDesc('id')
            ->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="return_requests_' . date('Y-m-d_His') . '.csv"',
        ];

        return response()->stream(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'RMA Number', 'Order No', 'Buyer', 'Seller / Factory', 'Return Type',
                'Reason', 'Responsibility', 'Status', 'Total Return Qty', 'Total Amount',
                'Freight Payer', 'Requested At', 'Seller Response SLA', 'Refund Ref', 'Items Summary',
            ]);

            foreach ($rows as $r) {
                $itemSummary = $r->items->map(fn ($i) => "{$i->product_name} ({$i->pack_size}/{$i->color}) x{$i->return_qty}")->implode(' | ');
                fputcsv($handle, [
                    $r->rma_number,
                    $r->orderno,
                    $r->customer?->name ?? ('Customer #' . $r->customer_id),
                    $r->company?->name ?? ('Seller #' . $r->seller_user_id),
                    strtoupper($r->return_type),
                    $r->reason_label,
                    $r->responsibility_type,
                    $r->status,
                    $r->total_return_qty,
                    number_format((float) $r->total_return_amount, 2, '.', ''),
                    $r->freight_payer,
                    $r->requested_at?->format('Y-m-d H:i') ?? '',
                    $r->seller_response_deadline?->format('Y-m-d H:i') ?? '',
                    $r->refund?->refund_ref ?? '-',
                    $itemSummary,
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }
}
