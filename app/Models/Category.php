<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;
     protected $fillable = [
        'title',
        'name',
        'image',
        'commission_rate',
        'status',
        'maincategory_id',
        'catalogue_type',
        'category_schema_config',
        'addby',
        'adminmsg',
        'adminstatus','sequence'
    ];

    protected $casts = [
        'category_schema_config' => 'array',
    ];
    
    public function maincategory(){
        return $this->belongsTo(MainCategory::class);
    }

    public function subcategories(){
        return $this->hasMany(SubCatgory::class, 'cid');
    }

    public function categoryAttributes(){
        return $this->hasMany(CategoryAttribute::class, 'category_id');
    }

    public function attributes(){
        return $this->belongsToMany(Attribute::class, 'category_attributes', 'category_id', 'attribute_id')
            ->withPivot(['is_required', 'is_filterable', 'is_searchable', 'is_variant_generating', 'sort_order', 'validation_rules', 'status']);
    }

    public function getStatusAttribute($value)
    {
        $isActive = empty($value) || in_array(strtolower((string)$value), ['active', '1', 'approved']);
        if (request() && request()->is('api/*')) {
            return $isActive ? 1 : 0;
        }
        return $isActive ? 'Active' : 'Deactive';
    }
  
}
