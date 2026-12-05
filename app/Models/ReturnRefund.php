<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReturnRefund extends Model
{
    use HasFactory;

    protected $table = 'return_refunds';

    protected $guarded = [];

    protected $casts = [
        'refund_amount'   => 'decimal:2',
        'initiated_at'    => 'datetime',
        'processed_at'    => 'datetime',
        'gateway_payload' => 'array',
    ];

    public function returnRequest()
    {
        return $this->belongsTo(ReturnRequest::class, 'return_request_id');
    }

    public function transection()
    {
        return $this->belongsTo(Transection::class, 'transection_id');
    }
}
