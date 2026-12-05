<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReturnShipment extends Model
{
    use HasFactory;

    protected $table = 'return_shipments';

    protected $guarded = [];

    protected $casts = [
        'freight_amount'      => 'decimal:2',
        'pickup_scheduled_at' => 'datetime',
        'dispatched_at'       => 'datetime',
        'received_at'         => 'datetime',
    ];

    public function returnRequest()
    {
        return $this->belongsTo(ReturnRequest::class, 'return_request_id');
    }
}
