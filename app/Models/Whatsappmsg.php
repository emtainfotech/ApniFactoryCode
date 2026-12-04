<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Whatsappmsg extends Model
{
    use HasFactory;

    protected $table = 'whatsappmsgs';

    protected $fillable = [
        'template',
        'templateid',
        'actionon',
        'variables',
    ];
}
