<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReturnInspection extends Model
{
    use HasFactory;

    protected $table = 'return_inspections';

    protected $guarded = [];

    protected $casts = [
        'inspected_at' => 'datetime',
    ];

    public function returnRequest()
    {
        return $this->belongsTo(ReturnRequest::class, 'return_request_id');
    }

    public function inspector()
    {
        return $this->belongsTo(User::class, 'inspector_user_id');
    }
}
