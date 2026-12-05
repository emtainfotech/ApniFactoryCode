<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReturnReplacement extends Model
{
    use HasFactory;

    protected $table = 'return_replacements';

    protected $guarded = [];

    protected $casts = [
        'dispatched_at' => 'datetime',
        'delivered_at'  => 'datetime',
    ];

    public function returnRequest()
    {
        return $this->belongsTo(ReturnRequest::class, 'return_request_id');
    }
}
