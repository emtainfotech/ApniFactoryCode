<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $table = 'orders';

    protected $guarded = [];

    protected $casts = [
        'grandtotal'         => 'decimal:2',
        'netamount'          => 'decimal:2',
        'taxamount'          => 'decimal:2',
        'admincouponamount'  => 'decimal:2',
        'sellercouponamount' => 'decimal:2',
        'paid_at'            => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function transections()
    {
        return $this->hasMany(Transection::class, 'order_id')->orderBy('id', 'desc');
    }

    public function latestTransection()
    {
        return $this->hasOne(Transection::class, 'order_id')->latestOfMany();
    }

    public function parentOrder()
    {
        return $this->belongsTo(Order::class, 'parent_order_id');
    }

    public function childOrders()
    {
        return $this->hasMany(Order::class, 'parent_order_id');
    }

    public function fulfilment()
    {
        return $this->hasOne(SellerFulfilment::class, 'order_id');
    }

    public function sellerFulfilment()
    {
        return $this->hasOne(SellerFulfilment::class, 'order_id');
    }

    public function orderdetails()
    {
        return $this->hasMany(OrderDetail::class, 'order_id');
    }

    public function childFulfilments()
    {
        return $this->hasMany(SellerFulfilment::class, 'parent_order_id');
    }

    public function taxSnapshots()
    {
        return $this->hasMany(OrderTaxSnapshot::class, 'order_id');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class, 'order_id');
    }

    public function settlement()
    {
        return $this->hasOne(SellerSettlement::class, 'order_id');
    }

    public function claims()
    {
        return $this->hasMany(FulfilmentClaim::class, 'order_id');
    }

    public function ledgerEntries()
    {
        return $this->hasMany(FinancialLedger::class, 'order_id');
    }

    public function returnRequests()
    {
        return $this->hasMany(ReturnRequest::class, 'order_id')->orderBy('id', 'desc');
    }

    public function agentEligibleOrder()
    {
        return $this->hasOne(AgentEligibleOrder::class, 'parent_order_id');
    }

    public function agentIncentiveLedgers()
    {
        return $this->hasMany(AgentIncentiveLedger::class, 'parent_order_id');
    }

    public function isPaid(): bool
    {
        return in_array(strtolower((string)$this->payment_status), ['paid', 'success', 'completed'], true);
    }

    /**
     * Scope orders that have completed payment (shown in Seller Panel, Admin Orders & Buyer Order History).
     */
    public function scopePaidOrders($query)
    {
        return static::applyPaidFilter($query, 'orders');
    }

    /**
     * Scope unpaid/failed/cancelled/abandoned checkout attempts for Admin follow-up.
     */
    public function scopeUnpaidAttempts($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('orders.payment_status')
              ->orWhereRaw("LOWER(orders.payment_status) NOT IN ('paid', 'success', 'completed')");
        })->whereNotExists(function ($sub) {
            $sub->select(\Illuminate\Support\Facades\DB::raw(1))
                ->from('transections')
                ->whereColumn('transections.order_no', 'orders.orderno')
                ->whereRaw("LOWER(transections.status) = 'success'");
        });
    }

    /**
     * Reusable paid-order filter for both Eloquent and raw Query\Builder joins.
     */
    public static function applyPaidFilter($query, string $tableAlias = 'orders')
    {
        return $query->where(function ($q) use ($tableAlias) {
            $q->whereRaw("LOWER(COALESCE({$tableAlias}.payment_status, '')) IN ('paid', 'success', 'completed')")
              ->orWhereExists(function ($sub) use ($tableAlias) {
                  $sub->select(\Illuminate\Support\Facades\DB::raw(1))
                      ->from('transections')
                      ->whereColumn('transections.order_no', "{$tableAlias}.orderno")
                      ->whereRaw("LOWER(transections.status) = 'success'");
              });
        });
    }

    /**
     * Mark parent order and all child fulfilment orders as Paid.
     */
    public function markAsPaid(Transection $transaction): void
    {
        $this->update([
            'payment_status' => 'Paid',
            'paid_at'        => now(),
        ]);

        // Propagate payment status to child seller fulfilment orders
        $childOrders = $this->childOrders()->get();
        foreach ($childOrders as $child) {
            $child->update([
                'payment_status' => 'Paid',
                'paid_at'        => now(),
            ]);
        }
    }
}
