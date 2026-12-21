<?php

namespace App\Services;

use App\Helper\Helper;
use App\Models\BankDetails;
use App\Models\Company;
use App\Models\FinancialLedger;
use App\Models\Order;
use App\Models\OrderCommissionSnapshot;
use App\Models\ReturnFinancialLedger;
use App\Models\ReturnRequest;
use App\Models\SellerFulfilment;
use App\Models\SellerSettlement;
use App\Models\User;
use App\Traits\WhatsappTraits;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SellerPayoutService
{
    use WhatsappTraits;

    public const PAYOUT_WINDOW_DAYS = 21;

    /**
     * Start / anchor the 21-day payout countdown when the seller or factory dispatches the order.
     */
    public function anchorDispatchWindow(Order $order, $dispatchedAt = null): ?SellerSettlement
    {
        if (!$order || !$order->id) {
            return null;
        }

        // Only anchor paid orders (or orders that already have a settlement)
        $isPaid = Order::where('id', $order->id)->paidOrders()->exists();
        $settlement = SellerSettlement::where('order_id', $order->id)->first();

        if (!$settlement && !$isPaid) {
            return null;
        }

        $dispatchCarbon = $dispatchedAt
            ? ($dispatchedAt instanceof Carbon ? $dispatchedAt->copy() : Carbon::parse($dispatchedAt))
            : now();

        $windowDays = (int) config('returns.seller_payout_window_days', self::PAYOUT_WINDOW_DAYS);
        $payoutDueAt = $dispatchCarbon->copy()->addDays($windowDays);

        if (!$settlement) {
            $settlement = $this->createMissingSettlementForOrder($order);
        }

        if (!$settlement) {
            return null;
        }

        $bankSnapshot = $settlement->bank_snapshot_json ?: $this->resolveBankSnapshot((int) $settlement->seller_user_id);

        // Anchor dispatch timestamp once (or update if never anchored yet)
        if (!$settlement->dispatched_at) {
            $settlement->update([
                'dispatched_at'      => $dispatchCarbon,
                'payout_due_at'      => $payoutDueAt,
                'hold_until'         => $payoutDueAt,
                'bank_snapshot_json' => $bankSnapshot,
                'notes'              => trim(($settlement->notes ?? '') . "\n21-day payout window anchored on dispatch at {$dispatchCarbon->format('d M Y H:i')}. Due on {$payoutDueAt->format('d M Y')}."),
            ]);
        } elseif (!$settlement->payout_due_at) {
            $due = $settlement->dispatched_at->copy()->addDays($windowDays);
            $settlement->update([
                'payout_due_at'      => $due,
                'hold_until'         => $due,
                'bank_snapshot_json' => $bankSnapshot,
            ]);
        }

        $settlement = $this->refreshReturnImpact($settlement->fresh());

        if (!$settlement->isCompleted() && $payoutDueAt->lessThanOrEqualTo(now()) && !$settlement->has_active_return && (float) $settlement->disputed_hold_amount <= 0) {
            $settlement->update(['settlement_status' => SellerSettlement::STATUS_ELIGIBLE]);
        }

        $this->notifySellerDispatchSchedule($settlement->fresh());

        return $settlement->fresh();
    }

    /**
     * Ensure settlement exists for a paid order if webhook missed generating it earlier.
     */
    protected function createMissingSettlementForOrder(Order $sellerOrder): ?SellerSettlement
    {
        $sellerUserId = (int) $sellerOrder->user_id;
        if ($sellerUserId <= 0) {
            return null;
        }

        return DB::transaction(function () use ($sellerOrder, $sellerUserId) {
            $existing = SellerSettlement::where('order_id', $sellerOrder->id)->first();
            if ($existing) {
                return $existing;
            }

            $grossOrderAmount = (float) $sellerOrder->grandtotal;
            $commissionSnapshot = OrderCommissionSnapshot::where('order_id', $sellerOrder->id)->first();
            if ($commissionSnapshot) {
                $commissionAmount = (float) $commissionSnapshot->commission_amount;
                $commissionGstAmount = (float) $commissionSnapshot->gst_amount;
            } else {
                $company = DB::table('companies')->where('user_id', $sellerUserId)->first();
                $commissionPct = $company ? (float) ($company->comission ?? 10.00) : 10.00;
                $commissionAmount = round(($grossOrderAmount * $commissionPct) / 100, 2);
                $commissionGstAmount = round($commissionAmount * 0.18, 2);
            }

            $totalDeduction = round($commissionAmount + $commissionGstAmount, 2);
            $netPayable = max(0, round($grossOrderAmount - $totalDeduction, 2));
            $companyId = DB::table('companies')->where('user_id', $sellerUserId)->value('id');

            return SellerSettlement::create([
                'settlement_ref'            => 'SETTLE-' . date('Y') . '-' . strtoupper(Str::random(8)),
                'parent_order_id'           => $sellerOrder->parent_order_id ?: $sellerOrder->id,
                'order_id'                  => $sellerOrder->id,
                'seller_user_id'            => $sellerUserId,
                'company_id'                => $companyId,
                'gross_order_amount'        => $grossOrderAmount,
                'commission_amount'         => $commissionAmount,
                'commission_gst_amount'     => $commissionGstAmount,
                'total_platform_deduction'  => $totalDeduction,
                'net_seller_payable'        => $netPayable,
                'disputed_hold_amount'      => 0,
                'approved_return_deduction' => 0,
                'payable_after_returns'     => $netPayable,
                'has_active_return'         => false,
                'settlement_status'         => SellerSettlement::STATUS_ON_HOLD,
                'bank_snapshot_json'        => $this->resolveBankSnapshot($sellerUserId),
                'notes'                     => "Settlement initialized for order #{$sellerOrder->orderno}.",
            ]);
        });
    }

    /**
     * Evaluate pending/on-hold settlements, backfill dispatch timestamps where dispatched,
     * update active return holds, and promote matured (>=21 days & undisputed) rows to 'eligible'.
     */
    public function syncOverdueSettlements(?int $sellerUserId = null): int
    {
        $promoted = 0;

        // Backfill settlements for any paid order missing a settlement row yet
        $this->backfillMissingSettlements($sellerUserId);

        $query = SellerSettlement::whereIn('settlement_status', [
            SellerSettlement::STATUS_PENDING,
            SellerSettlement::STATUS_ON_HOLD,
            SellerSettlement::STATUS_ELIGIBLE,
        ]);

        if ($sellerUserId !== null) {
            $query->where('seller_user_id', $sellerUserId);
        }

        $settlements = $query->get();

        foreach ($settlements as $settlement) {
            if (!$settlement->dispatched_at) {
                $inferredDispatch = $this->inferDispatchTimestamp($settlement->order_id);
                if ($inferredDispatch) {
                    $windowDays = (int) config('returns.seller_payout_window_days', self::PAYOUT_WINDOW_DAYS);
                    $dueAt = $inferredDispatch->copy()->addDays($windowDays);
                    $settlement->update([
                        'dispatched_at' => $inferredDispatch,
                        'payout_due_at' => $dueAt,
                        'hold_until'    => $dueAt,
                    ]);
                    $settlement = $settlement->fresh();
                }
            }

            $settlement = $this->refreshReturnImpact($settlement);

            $payoutDueAt = $settlement->payout_due_at;
            if (
                in_array($settlement->settlement_status, [SellerSettlement::STATUS_PENDING, SellerSettlement::STATUS_ON_HOLD], true)
                && $payoutDueAt
                && now()->greaterThanOrEqualTo($payoutDueAt)
                && !$settlement->has_active_return
                && (float) $settlement->disputed_hold_amount <= 0
            ) {
                $settlement->update([
                    'settlement_status' => SellerSettlement::STATUS_ELIGIBLE,
                    'notes'             => trim(($settlement->notes ?? '') . "\nEligible for payout after completing 21-day post-dispatch window."),
                ]);
                $this->markOrderDeliveredAfterWindow((int) $settlement->order_id, $payoutDueAt);
                $promoted++;
            } elseif (
                in_array($settlement->settlement_status, [SellerSettlement::STATUS_ELIGIBLE, SellerSettlement::STATUS_COMPLETED], true)
                && $payoutDueAt
                && now()->greaterThanOrEqualTo($payoutDueAt)
                && !$settlement->has_active_return
            ) {
                $this->markOrderDeliveredAfterWindow((int) $settlement->order_id, $payoutDueAt);
            }
        }

        return $promoted;
    }

    /**
     * Automatically transition order status to Successfully Delivered once the 21-day window completes.
     */
    public function markOrderDeliveredAfterWindow(int $orderId, ?Carbon $deliveredAt = null): bool
    {
        $order = Order::find($orderId);
        if (!$order) {
            return false;
        }

        $ts = $deliveredAt ?: now();

        if (Schema::hasTable('order_status')) {
            $statuses = DB::table('order_status')
                ->where(function ($q) use ($order) {
                    $q->where('order_id', $order->id)
                      ->orWhere('order_no', $order->orderno);
                })
                ->get(['status']);

            $hasTerminal = $statuses->contains(function ($row) {
                $st = strtolower(trim((string) ($row->status ?? '')));
                return str_contains($st, 'deliver')
                    || str_contains($st, 'complet')
                    || str_contains($st, 'cancel')
                    || str_contains($st, 'reject')
                    || str_contains($st, 'return');
            });

            if (!$hasTerminal) {
                DB::table('order_status')->insert([
                    'order_id'   => $order->id,
                    'order_no'   => $order->orderno,
                    'user_id'    => $order->user_id,
                    'status'     => 'Successfully Delivered',
                    'msg'        => 'Order automatically marked Successfully Delivered after completion of the 21-day window.',
                    'created_at' => $ts,
                    'updated_at' => now(),
                ]);
                Helper::$orderStatusCache = [];
            }
        }

        if (Schema::hasTable('seller_fulfilments')) {
            $fulfilment = SellerFulfilment::where('order_id', $order->id)->first();
            if ($fulfilment && !in_array(strtolower((string) $fulfilment->fulfilment_status), ['cancelled', 'rejected', 'delivered', 'completed'], true)) {
                $fulfilment->update([
                    'fulfilment_status'     => SellerFulfilment::STATUS_DELIVERED,
                    'buyer_acknowledged_at' => $fulfilment->buyer_acknowledged_at ?: $ts,
                ]);
            }
        }

        return true;
    }

    /**
     * Ensure every paid order has a corresponding SellerSettlement row so legacy or app orders appear in 21-day payouts.
     */
    public function backfillMissingSettlements(?int $sellerUserId = null): int
    {
        $created = 0;
        $ordersQuery = Order::query()->paidOrders()
            ->where('user_id', '>', 0)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('seller_settlements')
                    ->whereColumn('seller_settlements.order_id', 'orders.id');
            });

        if ($sellerUserId !== null) {
            $ordersQuery->where('user_id', $sellerUserId);
        }

        foreach ($ordersQuery->limit(100)->get() as $order) {
            // Skip parent wrapper rows if child seller orders exist
            if (Order::where('parent_order_id', $order->id)->exists()) {
                continue;
            }
            try {
                $st = $this->createMissingSettlementForOrder($order);
                if ($st) {
                    $created++;
                }
            } catch (\Throwable $e) {
                // Skip individual bad rows safely
            }
        }

        return $created;
    }

    /**
     * Recompute partial/full return holds and deductions without mutating original orders/invoices.
     */
    public function refreshReturnImpact(SellerSettlement $settlement): SellerSettlement
    {
        if (!Schema::hasTable('return_requests')) {
            return $settlement;
        }

        $activeReturnsAmount = (float) ReturnRequest::where('order_id', $settlement->order_id)
            ->whereIn('status', ReturnRequest::SETTLEMENT_HOLD_STATUSES)
            ->sum('total_return_amount');

        $hasActiveReturn = $activeReturnsAmount > 0 || ReturnRequest::where('order_id', $settlement->order_id)
            ->whereIn('status', ReturnRequest::SETTLEMENT_HOLD_STATUSES)
            ->exists();

        $approvedReturnDebit = 0.0;
        if (Schema::hasTable('return_financial_ledger')) {
            $approvedReturnDebit = (float) ReturnFinancialLedger::where('order_id', $settlement->order_id)
                ->where('entry_type', ReturnFinancialLedger::TYPE_SELLER_DEBIT_ADJUSTMENT)
                ->where('direction', 'debit')
                ->sum('amount');
        }

        $netPayable = (float) $settlement->net_seller_payable;
        $deducted = min($netPayable, round($approvedReturnDebit, 2));
        $remainingBeforeHold = max(0.0, round($netPayable - $deducted, 2));
        $heldAmount = min($remainingBeforeHold, round($activeReturnsAmount, 2));
        $payableAfterReturns = max(0.0, round($remainingBeforeHold - $heldAmount, 2));

        $updates = [
            'disputed_hold_amount'      => $heldAmount,
            'approved_return_deduction' => $deducted,
            'payable_after_returns'     => $payableAfterReturns,
            'has_active_return'         => $hasActiveReturn,
        ];

        // Keep hold if disputed return is active and payout hadn't started processing yet
        if ($hasActiveReturn && $settlement->settlement_status === SellerSettlement::STATUS_ELIGIBLE && $payableAfterReturns <= 0) {
            $updates['settlement_status'] = SellerSettlement::STATUS_ON_HOLD;
        }

        $settlement->update($updates);

        return $settlement->fresh();
    }

    /**
     * Disburse seller payout with idempotency, financial ledger debit, and seller notifications.
     */
    public function disbursePayout(
        SellerSettlement $settlement,
        string $payoutRef,
        string $payoutMode,
        int $adminId,
        ?string $notes = null
    ): SellerSettlement {
        $payoutRef = trim($payoutRef);
        if ($payoutRef === '') {
            throw ValidationException::withMessages([
                'payout_reference' => ['Bank UTR or payout transaction reference is required to complete payout.'],
            ]);
        }

        return DB::transaction(function () use ($settlement, $payoutRef, $payoutMode, $adminId, $notes) {
            $locked = SellerSettlement::where('id', $settlement->id)->lockForUpdate()->firstOrFail();

            if ($locked->isCompleted()) {
                return $locked;
            }

            $locked = $this->refreshReturnImpact($locked);

            if ($locked->has_active_return && (float) $locked->payable_after_returns <= 0) {
                throw ValidationException::withMessages([
                    'settlement' => ['Cannot disburse payout while full payable amount is held by an active return request.'],
                ]);
            }

            $disburseAmount = $locked->effectivePayable();
            $bankSnapshot = $locked->bank_snapshot_json ?: $this->resolveBankSnapshot((int) $locked->seller_user_id);

            $locked->update([
                'settlement_status'    => SellerSettlement::STATUS_COMPLETED,
                'payout_reference'     => $payoutRef,
                'payout_mode'          => $payoutMode ?: 'NEFT/IMPS',
                'processed_at'         => now(),
                'processed_by_user_id' => $adminId,
                'bank_snapshot_json'   => $bankSnapshot,
                'notes'                => trim(($locked->notes ?? '') . "\n" . ($notes ?: "Payout of INR " . number_format($disburseAmount, 2) . " disbursed via {$payoutMode} (Ref: {$payoutRef}).")),
            ]);

            if ($disburseAmount > 0) {
                $lastBalance = (float) (FinancialLedger::where('seller_user_id', $locked->seller_user_id)
                    ->orderBy('id', 'desc')
                    ->value('running_balance') ?? 0.00);

                $newBalance = round($lastBalance - $disburseAmount, 2);

                FinancialLedger::create([
                    'entry_ref'          => 'LEDGER-PAYOUT-' . strtoupper(Str::random(8)),
                    'seller_user_id'     => $locked->seller_user_id,
                    'company_id'         => $locked->company_id,
                    'parent_order_id'    => $locked->parent_order_id,
                    'order_id'           => $locked->order_id,
                    'settlement_id'      => $locked->id,
                    'entry_type'         => FinancialLedger::TYPE_PAYOUT_RELEASED,
                    'direction'          => FinancialLedger::DIRECTION_DEBIT,
                    'amount'             => $disburseAmount,
                    'currency'           => 'INR',
                    'running_balance'    => $newBalance,
                    'source_process'     => 'payout_disbursement',
                    'notes'              => "Seller payout disbursed via {$payoutMode} (UTR/Ref: {$payoutRef}).",
                    'created_by_user_id' => $adminId,
                ]);
            }

            $fresh = $locked->fresh();
            $this->notifySellerPayoutDisbursed($fresh, $disburseAmount);

            try {
                app(CommissionSettlementInvoiceService::class)->issueAndSendForSettlement($fresh, $adminId, true);
            } catch (\Throwable $e) {
                // Keep payout transaction durable even if notification/mail delivery fails
            }

            return $fresh->fresh();
        });
    }

    /**
     * Admin metrics summary across all seller settlements.
     */
    public function getAdminSummary(): array
    {
        $all = SellerSettlement::all();

        $inWindow = 0.0;
        $readyForPayout = 0.0;
        $readyCount = 0;
        $awaitingDispatch = 0.0;
        $returnHoldAmount = 0.0;
        $disbursed = 0.0;
        $totalCommissions = 0.0;

        foreach ($all as $st) {
            $totalCommissions += (float) $st->commission_amount;
            $effective = $st->effectivePayable();
            $returnHoldAmount += (float) ($st->disputed_hold_amount ?? 0);

            if ($st->settlement_status === SellerSettlement::STATUS_COMPLETED) {
                $disbursed += $effective;
                continue;
            }
            if ($st->settlement_status === SellerSettlement::STATUS_CANCELLED) {
                continue;
            }
            if (!$st->dispatched_at) {
                $awaitingDispatch += $effective;
            } elseif ($st->settlement_status === SellerSettlement::STATUS_ELIGIBLE || ($st->payout_due_at && now()->greaterThanOrEqualTo($st->payout_due_at) && !$st->has_active_return)) {
                $readyForPayout += $effective;
                $readyCount++;
            } else {
                $inWindow += $effective;
            }
        }

        return [
            'total_payable'            => round($inWindow + $readyForPayout + $awaitingDispatch, 2),
            'total_commissions'        => round($totalCommissions, 2),
            'awaiting_dispatch_amount' => round($awaitingDispatch, 2),
            'in_21_day_window_amount'  => round($inWindow, 2),
            'ready_for_payout_amount'  => round($readyForPayout, 2),
            'ready_for_payout_count'   => $readyCount,
            'return_hold_amount'       => round($returnHoldAmount, 2),
            'completed_disbursed'      => round($disbursed, 2),
            'pending_count'            => SellerSettlement::where('settlement_status', SellerSettlement::STATUS_PENDING)->count(),
            'on_hold_count'            => SellerSettlement::where('settlement_status', SellerSettlement::STATUS_ON_HOLD)->count(),
            'eligible_count'           => SellerSettlement::where('settlement_status', SellerSettlement::STATUS_ELIGIBLE)->count(),
            'completed_count'          => SellerSettlement::where('settlement_status', SellerSettlement::STATUS_COMPLETED)->count(),
        ];
    }

    /**
     * Seller-facing payout schedule KPI summary.
     */
    public function getSellerSummary(int $sellerUserId): array
    {
        $rows = SellerSettlement::where('seller_user_id', $sellerUserId)->get();

        $totalEarned = 0.0;
        $in21DayWindow = 0.0;
        $awaitingDispatch = 0.0;
        $readyForPayout = 0.0;
        $totalDisbursed = 0.0;
        $returnHeldOrDeducted = 0.0;
        $nextPayoutDue = null;

        foreach ($rows as $st) {
            $effective = $st->effectivePayable();
            $returnHeldOrDeducted += (float) ($st->disputed_hold_amount ?? 0) + (float) ($st->approved_return_deduction ?? 0);

            if ($st->settlement_status === SellerSettlement::STATUS_CANCELLED) {
                continue;
            }

            $totalEarned += $effective;

            if ($st->settlement_status === SellerSettlement::STATUS_COMPLETED) {
                $totalDisbursed += $effective;
                continue;
            }

            if ($st->payout_due_at && ($nextPayoutDue === null || $st->payout_due_at->lt($nextPayoutDue))) {
                $nextPayoutDue = $st->payout_due_at;
            }

            if (!$st->dispatched_at) {
                $awaitingDispatch += $effective;
            } elseif ($st->settlement_status === SellerSettlement::STATUS_ELIGIBLE || ($st->payout_due_at && now()->greaterThanOrEqualTo($st->payout_due_at) && !$st->has_active_return)) {
                $readyForPayout += $effective;
            } else {
                $in21DayWindow += $effective;
            }
        }

        return [
            'window_days'             => (int) config('returns.seller_payout_window_days', self::PAYOUT_WINDOW_DAYS),
            'total_earned'            => round($totalEarned, 2),
            'awaiting_dispatch'       => round($awaitingDispatch, 2),
            'in_21_day_window'        => round($in21DayWindow, 2),
            'ready_for_payout'        => round($readyForPayout, 2),
            'total_disbursed'         => round($totalDisbursed, 2),
            'return_held_or_deducted' => round($returnHeldOrDeducted, 2),
            'next_payout_date'        => $nextPayoutDue?->format('d M Y'),
            'pending_total'           => round($awaitingDispatch + $in21DayWindow + $readyForPayout, 2),
        ];
    }

    protected function inferDispatchTimestamp(int $orderId): ?Carbon
    {
        $fulfilment = SellerFulfilment::where('order_id', $orderId)->first();
        if ($fulfilment && $fulfilment->dispatched_at) {
            return $fulfilment->dispatched_at;
        }

        if (Schema::hasTable('order_status')) {
            $row = DB::table('order_status')
                ->where('order_id', $orderId)
                ->whereIn(DB::raw('LOWER(status)'), ['in transit', 'dispatched', 'out for delivery', 'delivered', 'successfully delivered'])
                ->orderBy('id', 'asc')
                ->first();
            if ($row && !empty($row->created_at)) {
                return Carbon::parse($row->created_at);
            }
        }

        return null;
    }

    public function resolveBankSnapshot(int $sellerUserId): ?array
    {
        $bank = BankDetails::where('user_id', $sellerUserId)
            ->orderByDesc('isprimary')
            ->orderByDesc('id')
            ->first();

        if (!$bank) {
            return null;
        }

        $acc = (string) ($bank->accountno ?? '');
        $masked = strlen($acc) > 4 ? str_repeat('*', max(0, strlen($acc) - 4)) . substr($acc, -4) : $acc;

        return [
            'accountholder' => $bank->accountholder,
            'bankname'      => $bank->bankname,
            'branch'        => $bank->branch,
            'accountno'     => $acc,
            'account_mask'  => $masked,
            'ifsc'          => $bank->ifsc,
            'status'        => $bank->status,
        ];
    }

    protected function notifySellerDispatchSchedule(SellerSettlement $settlement): void
    {
        try {
            $orderNo = $settlement->order?->orderno ?? ('#' . $settlement->order_id);
            $dueStr = $settlement->payout_due_at ? $settlement->payout_due_at->format('d M Y') : '21 days';
            $amountStr = number_format($settlement->effectivePayable(), 2);

            Helper::addnotificationindb(
                (int) $settlement->seller_user_id,
                'seller',
                "21-Day Payout Timer Started: Order #{$orderNo}",
                "Order #{$orderNo} was dispatched. Your estimated seller payout of Rs.{$amountStr} will become eligible on {$dueStr} (Day 21)."
            );
        } catch (\Throwable $e) {
            // Non-blocking
        }
    }

    protected function notifySellerPayoutDisbursed(SellerSettlement $settlement, float $amount): void
    {
        try {
            $orderNo = $settlement->order?->orderno ?? ('#' . $settlement->order_id);
            $amountStr = number_format($amount, 2);

            Helper::addnotificationindb(
                (int) $settlement->seller_user_id,
                'seller',
                "Payout Released: Rs.{$amountStr} ({$settlement->settlement_ref})",
                "Your payout of Rs.{$amountStr} for Order #{$orderNo} has been disbursed via {$settlement->payout_mode}. Ref/UTR: {$settlement->payout_reference}."
            );

            $company = Company::where('user_id', $settlement->seller_user_id)->first();
            $seller = User::find($settlement->seller_user_id);
            $mobile = $company?->mobile ?: ($seller?->mobile ?? '');
            if ($mobile !== '') {
                static::sendtobuyerthatorderstatuschangedororderplaced(
                    (string) $mobile,
                    'Payout Disbursed',
                    (string) $orderNo,
                    "Rs.{$amountStr} transferred. UTR: {$settlement->payout_reference}"
                );
            }
        } catch (\Throwable $e) {
            // Non-blocking
        }
    }
}
