<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SellerSettlement extends Model
{
    use HasFactory;

    protected $table = 'seller_settlements';

    public const STATUS_PENDING    = 'pending';
    public const STATUS_ON_HOLD    = 'on_hold';
    public const STATUS_ELIGIBLE   = 'eligible';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED  = 'completed';
    public const STATUS_CANCELLED  = 'cancelled';

    protected $fillable = [
        'settlement_ref',
        'parent_order_id',
        'order_id',
        'seller_user_id',
        'company_id',
        'gross_order_amount',
        'commission_amount',
        'commission_gst_amount',
        'tcs_amount',
        'total_platform_deduction',
        'net_seller_payable',
        'seller_invoice_no',
        'commission_invoice_no',
        'commission_invoice_id',
        'commission_invoice_sent_at',
        'wallet_id',
        'disputed_hold_amount',
        'approved_return_deduction',
        'payable_after_returns',
        'has_active_return',
        'settlement_status',
        'hold_until',
        'dispatched_at',
        'payout_due_at',
        'payout_reference',
        'payout_mode',
        'processed_at',
        'processed_by_user_id',
        'notes',
        'bank_snapshot_json',
    ];

    protected $casts = [
        'gross_order_amount'        => 'decimal:2',
        'commission_amount'         => 'decimal:2',
        'commission_gst_amount'     => 'decimal:2',
        'tcs_amount'                => 'decimal:2',
        'total_platform_deduction'  => 'decimal:2',
        'net_seller_payable'        => 'decimal:2',
        'commission_invoice_sent_at'=> 'datetime',
        'commission_invoice_id'     => 'integer',
        'wallet_id'                 => 'integer',
        'disputed_hold_amount'      => 'decimal:2',
        'approved_return_deduction' => 'decimal:2',
        'payable_after_returns'     => 'decimal:2',
        'has_active_return'         => 'boolean',
        'hold_until'                => 'datetime',
        'dispatched_at'             => 'datetime',
        'payout_due_at'             => 'datetime',
        'processed_at'              => 'datetime',
        'bank_snapshot_json'        => 'array',
        'parent_order_id'           => 'integer',
        'order_id'                  => 'integer',
        'seller_user_id'            => 'integer',
        'company_id'                => 'integer',
        'processed_by_user_id'      => 'integer',
    ];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_user_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function parentOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'parent_order_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(FinancialLedger::class, 'settlement_id');
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class, 'order_id', 'order_id')->orderBy('id', 'desc');
    }

    public function bankDetails(): HasMany
    {
        return $this->hasMany(BankDetails::class, 'user_id', 'seller_user_id');
    }

    public function isCompleted(): bool
    {
        return $this->settlement_status === self::STATUS_COMPLETED;
    }

    public function isEligible(): bool
    {
        return $this->settlement_status === self::STATUS_ELIGIBLE;
    }

    public function isOnHold(): bool
    {
        return $this->settlement_status === self::STATUS_ON_HOLD;
    }

    public function effectivePayable(): float
    {
        if ($this->payable_after_returns !== null) {
            return max(0.0, round((float) $this->payable_after_returns, 2));
        }

        $net = (float) $this->net_seller_payable;
        $deducted = (float) ($this->approved_return_deduction ?? 0);
        $held = (float) ($this->disputed_hold_amount ?? 0);

        return max(0.0, round($net - $deducted - $held, 2));
    }

    /**
     * Computes live 21-day payout countdown starting from seller/factory dispatch date.
     */
    public function getPayoutWindowMetricsAttribute(): array
    {
        $windowDays = (int) config('returns.seller_payout_window_days', 21);
        $dispatchedAt = $this->dispatched_at;
        $payoutDueAt = $this->payout_due_at ?? ($dispatchedAt ? $dispatchedAt->copy()->addDays($windowDays) : null);

        if ($this->isCompleted()) {
            return [
                'window_days'      => $windowDays,
                'is_dispatched'    => (bool) $dispatchedAt,
                'dispatched_at'    => $dispatchedAt?->toDateTimeString(),
                'payout_due_at'    => $payoutDueAt?->toDateTimeString(),
                'days_elapsed'     => $windowDays,
                'days_remaining'   => 0,
                'progress_percent' => 100,
                'is_matured'       => true,
                'status_label'     => 'Paid Out',
            ];
        }

        if (!$dispatchedAt) {
            return [
                'window_days'      => $windowDays,
                'is_dispatched'    => false,
                'dispatched_at'    => null,
                'payout_due_at'    => null,
                'days_elapsed'     => 0,
                'days_remaining'   => $windowDays,
                'progress_percent' => 0,
                'is_matured'       => false,
                'status_label'     => 'Awaiting Dispatch (21-day timer starts on dispatch)',
            ];
        }

        $now = now();
        $daysElapsed = min($windowDays, max(0, (int) $dispatchedAt->diffInDays($now, false)));
        $daysRemaining = max(0, $windowDays - $daysElapsed);
        $isMatured = $payoutDueAt ? $now->greaterThanOrEqualTo($payoutDueAt) : ($daysElapsed >= $windowDays);
        $progressPercent = (int) min(100, max(0, round(($daysElapsed / max(1, $windowDays)) * 100)));

        $label = $this->has_active_return
            ? "Return Hold (Day {$daysElapsed}/{$windowDays})"
            : ($isMatured
                ? 'Matured — Ready for Payout'
                : "Day {$daysElapsed} of {$windowDays} ({$daysRemaining} days left)");

        return [
            'window_days'      => $windowDays,
            'is_dispatched'    => true,
            'dispatched_at'    => $dispatchedAt->toDateTimeString(),
            'payout_due_at'    => $payoutDueAt?->toDateTimeString(),
            'days_elapsed'     => $daysElapsed,
            'days_remaining'   => $daysRemaining,
            'progress_percent' => $progressPercent,
            'is_matured'       => $isMatured,
            'status_label'     => $label,
        ];
    }
}

