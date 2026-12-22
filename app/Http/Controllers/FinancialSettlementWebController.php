<?php

namespace App\Http\Controllers;

use App\Models\FinancialLedger;
use App\Models\SellerSettlement;
use App\Services\FinancialLedgerService;
use App\Services\SellerPayoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FinancialSettlementWebController extends Controller
{
    public function __construct(
        protected FinancialLedgerService $ledgerService,
        protected SellerPayoutService $payoutService
    ) {
    }

    /**
     * Admin view of seller settlements and 21-day payout queue.
     */
    public function settlementsIndex(Request $request)
    {
        $this->payoutService->syncOverdueSettlements();

        $query = $this->ledgerService->getSettlementsQuery($request->all());
        $windowFilter = $request->input('window_stage');

        if ($windowFilter === 'awaiting_dispatch') {
            $query->whereNull('dispatched_at')->where('settlement_status', '!=', SellerSettlement::STATUS_COMPLETED);
        } elseif ($windowFilter === 'in_window') {
            $query->whereNotNull('dispatched_at')
                ->where('payout_due_at', '>', now())
                ->whereNotIn('settlement_status', [SellerSettlement::STATUS_COMPLETED, SellerSettlement::STATUS_CANCELLED]);
        } elseif ($windowFilter === 'ready_21') {
            $query->whereIn('settlement_status', [SellerSettlement::STATUS_ELIGIBLE, SellerSettlement::STATUS_PROCESSING]);
        } elseif ($windowFilter === 'return_hold') {
            $query->where('has_active_return', true);
        }

        $metrics = $this->payoutService->getAdminSummary();
        $settlements = $query->paginate(20)->withQueryString();

        return view('admin.finance.settlements.index', compact('settlements', 'metrics'));
    }

    /**
     * Trigger manual 21-day eligibility sync across all settlements.
     */
    public function syncEligibility()
    {
        $promoted = $this->payoutService->syncOverdueSettlements();

        return redirect()->back()->with('success', "21-day payout eligibility synced. Promoted {$promoted} matured order(s) to Eligible for Payout.");
    }

    /**
     * Admin update settlement status or disburse 21-day payout with UTR & mode.
     */
    public function updateSettlementStatus(Request $request, int $id)
    {
        $request->validate([
            'status'           => 'required|string|in:pending,on_hold,eligible,processing,completed,cancelled',
            'payout_reference' => 'nullable|string|max:100',
            'payout_mode'      => 'nullable|string|max:48',
            'notes'            => 'nullable|string|max:1000',
        ]);

        $settlement = SellerSettlement::findOrFail($id);
        $user = Auth::user();
        $adminId = $user ? (int) $user->id : 1;
        $status = (string) $request->input('status');

        if ($status === SellerSettlement::STATUS_COMPLETED) {
            $payoutRef = (string) $request->input('payout_reference');
            $payoutMode = (string) ($request->input('payout_mode') ?: 'NEFT/IMPS');
            $this->payoutService->disbursePayout($settlement, $payoutRef, $payoutMode, $adminId, $request->input('notes'));
        } else {
            $this->ledgerService->updateSettlementStatus(
                $settlement,
                $status,
                $request->input('payout_reference'),
                $adminId,
                $request->input('notes')
            );
        }

        return redirect()->back()->with('success', "Settlement #{$settlement->settlement_ref} updated to " . ucwords(str_replace('_', ' ', $status)) . '.');
    }

    /**
     * Download / view the combined Commission Tax Invoice + Seller Settlement Statement PDF.
     */
    public function downloadSettlementPdf(int $id)
    {
        $settlement = SellerSettlement::findOrFail($id);
        $user = Auth::user();
        $sellerId = $user && method_exists($user, 'resolveSellerUserId') ? $user->resolveSellerUserId() : (int) ($user?->id ?? 0);
        if (!$user || (!$user->isAdmin() && (int) $settlement->seller_user_id !== $sellerId)) {
            abort(403, 'Unauthorized access to settlement statement.');
        }

        $service = app(\App\Services\CommissionSettlementInvoiceService::class);
        $data = $service->buildStatementDataFromSettlement($settlement);
        $pdfContent = $service->renderPdfBytes($data);

        $safeNo = preg_replace('/[^A-Za-z0-9_-]/', '-', (string) ($data['invoice_no'] ?? $settlement->settlement_ref));
        return response($pdfContent, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="commission-settlement-' . $safeNo . '.pdf"',
        ]);
    }

    /**
     * Admin-only: Generate & send the Commission Tax Invoice + Seller Settlement Statement to Seller.
     */
    public function issueAndSendCommissionInvoice(int $id)
    {
        $user = Auth::user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Only Apni Factory Admin can generate Commission Tax Invoices.');
        }

        $settlement = SellerSettlement::findOrFail($id);
        $res = app(\App\Services\CommissionSettlementInvoiceService::class)
            ->issueAndSendForSettlement($settlement, (int) $user->id, true);

        $invNo = $res['data']['invoice_no'] ?? $settlement->settlement_ref;
        return redirect()->back()->with('success', "Commission Tax Invoice ({$invNo}) & Settlement Statement issued and sent to seller.");
    }

    /**
     * Export seller settlements schedule to CSV (Excel-compatible).
     */
    public function exportCsv(Request $request)
    {
        $this->payoutService->syncOverdueSettlements();
        $rows = $this->ledgerService->getSettlementsQuery($request->all())->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="seller_payouts_' . date('Y-m-d_His') . '.csv"',
        ];

        return response()->stream(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Settlement Ref', 'Order No', 'Seller / Factory', 'Dispatch Date',
                'Day Progress', 'Expected Payout Date (21 Days)', 'Gross Order Amount',
                'Commission', 'Commission GST', 'Return Hold', 'Return Deduction',
                'Net Payable After Returns', 'Status', 'Payout Mode', 'UTR / Ref', 'Bank Account', 'IFSC',
            ]);

            foreach ($rows as $st) {
                $m = $st->payout_window_metrics;
                $bank = $st->bank_snapshot_json ?: $this->payoutService->resolveBankSnapshot((int) $st->seller_user_id);
                fputcsv($handle, [
                    $st->settlement_ref,
                    $st->order?->orderno ?? $st->order_id,
                    $st->company?->name ?? $st->seller?->name ?? ('Seller #' . $st->seller_user_id),
                    $st->dispatched_at ? $st->dispatched_at->format('Y-m-d H:i') : 'Awaiting Dispatch',
                    $m['status_label'],
                    $st->payout_due_at ? $st->payout_due_at->format('Y-m-d') : 'Starts on Dispatch',
                    number_format((float) $st->gross_order_amount, 2, '.', ''),
                    number_format((float) $st->commission_amount, 2, '.', ''),
                    number_format((float) $st->commission_gst_amount, 2, '.', ''),
                    number_format((float) ($st->disputed_hold_amount ?? 0), 2, '.', ''),
                    number_format((float) ($st->approved_return_deduction ?? 0), 2, '.', ''),
                    number_format($st->effectivePayable(), 2, '.', ''),
                    $st->settlement_status,
                    $st->payout_mode ?? '-',
                    $st->payout_reference ?? '-',
                    $bank['account_mask'] ?? '-',
                    $bank['ifsc'] ?? '-',
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Admin view of double-entry financial ledger.
     */
    public function ledgerIndex(Request $request)
    {
        $query = FinancialLedger::query()->with(['seller', 'company', 'order']);

        if ($request->filled('seller_user_id')) {
            $query->where('seller_user_id', $request->input('seller_user_id'));
        }
        if ($request->filled('entry_type')) {
            $query->where('entry_type', $request->input('entry_type'));
        }
        if ($request->filled('direction')) {
            $query->where('direction', $request->input('direction'));
        }

        $metrics = [
            'total_credits' => (clone $query)->where('direction', FinancialLedger::DIRECTION_CREDIT)->sum('amount'),
            'total_debits'  => (clone $query)->where('direction', FinancialLedger::DIRECTION_DEBIT)->sum('amount'),
            'entry_count'   => (clone $query)->count(),
        ];

        $entries = $query->orderBy('id', 'desc')->paginate(25)->withQueryString();

        return view('admin.finance.ledger.index', compact('entries', 'metrics'));
    }

    /**
     * Seller-isolated 21-day post-dispatch payouts & settlements schedule.
     */
    public function sellerSettlements(Request $request)
    {
        $user = Auth::user();
        $sellerId = ($user && method_exists($user, 'resolveSellerUserId'))
            ? $user->resolveSellerUserId()
            : (int) $user->id;

        $this->payoutService->syncOverdueSettlements($sellerId);

        $query = SellerSettlement::where('seller_user_id', $sellerId)
            ->with(['order', 'returnRequests'])
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('settlement_status', $request->input('status'));
        }

        $settlements = $query->paginate(20)->withQueryString();
        $summary = $this->payoutService->getSellerSummary($sellerId);
        $totalPayable = $summary['total_earned'];
        $pendingPayable = $summary['pending_total'];
        $bankSnapshot = $this->payoutService->resolveBankSnapshot($sellerId);

        return view('seller.finance.settlements', compact('settlements', 'summary', 'totalPayable', 'pendingPayable', 'bankSnapshot'));
    }
}
