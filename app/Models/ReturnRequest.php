<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReturnRequest extends Model
{
    use HasFactory;

    protected $table = 'return_requests';

    protected $guarded = [];

    // 17 Fixed Blueprint System Statuses
    public const STATUS_REQUESTED               = 'REQUESTED';
    public const STATUS_UNDER_REVIEW            = 'UNDER_REVIEW';
    public const STATUS_SELLER_RESPONSE_PENDING = 'SELLER_RESPONSE_PENDING';
    public const STATUS_SELLER_ACCEPTED         = 'SELLER_ACCEPTED';
    public const STATUS_SELLER_DISPUTED         = 'SELLER_DISPUTED';
    public const STATUS_APPROVED                = 'APPROVED';
    public const STATUS_REJECTED                = 'REJECTED';
    public const STATUS_RETURN_INITIATED        = 'RETURN_INITIATED';
    public const STATUS_IN_TRANSIT              = 'IN_TRANSIT';
    public const STATUS_RECEIVED                = 'RECEIVED';
    public const STATUS_INSPECTION_PENDING      = 'INSPECTION_PENDING';
    public const STATUS_INSPECTION_COMPLETED    = 'INSPECTION_COMPLETED';
    public const STATUS_REFUND_PENDING          = 'REFUND_PENDING';
    public const STATUS_REFUND_PROCESSED        = 'REFUND_PROCESSED';
    public const STATUS_REPLACEMENT_PENDING     = 'REPLACEMENT_PENDING';
    public const STATUS_REPLACED                = 'REPLACED';
    public const STATUS_CLOSED                  = 'CLOSED';

    public const ALL_STATUSES = [
        self::STATUS_REQUESTED,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_SELLER_RESPONSE_PENDING,
        self::STATUS_SELLER_ACCEPTED,
        self::STATUS_SELLER_DISPUTED,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_RETURN_INITIATED,
        self::STATUS_IN_TRANSIT,
        self::STATUS_RECEIVED,
        self::STATUS_INSPECTION_PENDING,
        self::STATUS_INSPECTION_COMPLETED,
        self::STATUS_REFUND_PENDING,
        self::STATUS_REFUND_PROCESSED,
        self::STATUS_REPLACEMENT_PENDING,
        self::STATUS_REPLACED,
        self::STATUS_CLOSED,
    ];

    public const TERMINAL_STATUSES = [
        self::STATUS_REJECTED,
        self::STATUS_REFUND_PROCESSED,
        self::STATUS_REPLACED,
        self::STATUS_CLOSED,
    ];

    public const SETTLEMENT_HOLD_STATUSES = [
        self::STATUS_REQUESTED,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_SELLER_RESPONSE_PENDING,
        self::STATUS_SELLER_ACCEPTED,
        self::STATUS_SELLER_DISPUTED,
        self::STATUS_APPROVED,
        self::STATUS_RETURN_INITIATED,
        self::STATUS_IN_TRANSIT,
        self::STATUS_RECEIVED,
        self::STATUS_INSPECTION_PENDING,
        self::STATUS_INSPECTION_COMPLETED,
        self::STATUS_REFUND_PENDING,
        self::STATUS_REPLACEMENT_PENDING,
    ];

    protected $casts = [
        'is_policy_override'       => 'boolean',
        'requested_at'             => 'datetime',
        'delivered_at_snapshot'    => 'datetime',
        'return_window_ends_at'    => 'datetime',
        'seller_response_deadline' => 'datetime',
        'approved_at'              => 'datetime',
        'closed_at'                => 'datetime',
        'total_tax_amount'         => 'decimal:2',
        'total_return_amount'      => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function parentOrder()
    {
        return $this->belongsTo(Order::class, 'parent_order_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_user_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function fulfilment()
    {
        return $this->belongsTo(SellerFulfilment::class, 'fulfilment_id');
    }

    public function items()
    {
        return $this->hasMany(ReturnItem::class, 'return_request_id');
    }

    public function evidence()
    {
        return $this->hasMany(ReturnEvidence::class, 'return_request_id')->orderBy('id', 'asc');
    }

    public function sellerResponses()
    {
        return $this->hasMany(ReturnSellerResponse::class, 'return_request_id')->orderBy('id', 'desc');
    }

    public function statusHistory()
    {
        return $this->hasMany(ReturnStatusHistory::class, 'return_request_id')->orderBy('id', 'desc');
    }

    public function inspections()
    {
        return $this->hasMany(ReturnInspection::class, 'return_request_id')->orderBy('id', 'desc');
    }

    public function shipments()
    {
        return $this->hasMany(ReturnShipment::class, 'return_request_id')->orderBy('id', 'desc');
    }

    public function refund()
    {
        return $this->hasOne(ReturnRefund::class, 'return_request_id');
    }

    public function replacement()
    {
        return $this->hasOne(ReturnReplacement::class, 'return_request_id');
    }

    public function ledgerEntries()
    {
        return $this->hasMany(ReturnFinancialLedger::class, 'return_request_id')->orderBy('id', 'desc');
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, self::TERMINAL_STATUSES, true);
    }

    public function isActiveHold(): bool
    {
        return in_array($this->status, self::SETTLEMENT_HOLD_STATUSES, true);
    }

    public function getStatusBadgeColorAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_REQUESTED,
            self::STATUS_UNDER_REVIEW,
            self::STATUS_SELLER_RESPONSE_PENDING => 'warning',
            self::STATUS_SELLER_DISPUTED,
            self::STATUS_REJECTED                => 'danger',
            self::STATUS_APPROVED,
            self::STATUS_SELLER_ACCEPTED,
            self::STATUS_RETURN_INITIATED,
            self::STATUS_IN_TRANSIT,
            self::STATUS_RECEIVED,
            self::STATUS_INSPECTION_PENDING,
            self::STATUS_INSPECTION_COMPLETED,
            self::STATUS_REFUND_PENDING,
            self::STATUS_REPLACEMENT_PENDING     => 'info',
            self::STATUS_REFUND_PROCESSED,
            self::STATUS_REPLACED                => 'success',
            default                              => 'secondary',
        };
    }

    public static function statusLabel(string $status): string
    {
        return ucwords(strtolower(str_replace('_', ' ', $status)));
    }
}
