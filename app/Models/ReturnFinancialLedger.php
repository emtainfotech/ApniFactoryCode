<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReturnFinancialLedger extends Model
{
    use HasFactory;

    protected $table = 'return_financial_ledger';

    protected $guarded = [];

    public const TYPE_BUYER_REFUND             = 'buyer_refund';
    public const TYPE_SELLER_DEBIT_ADJUSTMENT  = 'seller_debit_adjustment';
    public const TYPE_COMMISSION_REVERSAL      = 'commission_reversal';
    public const TYPE_GST_CREDIT_NOTE          = 'gst_credit_note';
    public const TYPE_FREIGHT_RECOVERY         = 'freight_recovery';

    protected $casts = [
        'amount'     => 'decimal:2',
        'gst_amount' => 'decimal:2',
    ];

    public function returnRequest()
    {
        return $this->belongsTo(ReturnRequest::class, 'return_request_id');
    }

    public function settlement()
    {
        return $this->belongsTo(SellerSettlement::class, 'settlement_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_user_id');
    }
}
