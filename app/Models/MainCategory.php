<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MainCategory extends Model
{
    use HasFactory;
     protected $fillable = [
        'title',
        'name',
        'image',
        'commission_rate',
        'status',
        'sequence',
        'catalogue_type',
        'category_schema_config',
    ];

    protected $casts = [
        'category_schema_config' => 'array',
    ];

    public function categories()
    {
        return $this->hasMany(Category::class, 'maincategory_id', 'id');
    }

    public function getStatusAttribute($value)
    {
        if (request() && request()->is('api/*')) {
            return in_array(strtolower($value ?? ''), ['active', '1']) ? 1 : 0;
        }
        return $value;
    }
}
