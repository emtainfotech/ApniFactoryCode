<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Slider extends Model
{
    use HasFactory;

    public const PLACEMENT_TOP_HERO = 'top_hero';
    public const PLACEMENT_BELOW_TOP_PRODUCTS = 'below_top_products';

    public const SIZE_TOP_HERO = '1200 × 500 px';
    public const SIZE_BELOW_TOP_PRODUCTS = '1200 × 360 px';

    protected $fillable = [
        'title',
        'image',
        'status',
        'screen',
        'placement',
        'recommended_size',
        'target_type',
        'target_id',
        'target_label',
        'cta_link',
        'cta_text',
        'startdate',
        'starts_at',
        'enddate',
        'ends_at',
        'company_id',
        'sequence',
    ];

    protected $casts = [
        'sequence' => 'integer',
        'target_id' => 'integer',
        'company_id' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $slider) {
            if (empty($slider->placement)) {
                $slider->placement = self::PLACEMENT_TOP_HERO;
            }
            if (!in_array($slider->placement, [self::PLACEMENT_TOP_HERO, self::PLACEMENT_BELOW_TOP_PRODUCTS], true)) {
                $slider->placement = self::PLACEMENT_TOP_HERO;
            }

            $slider->recommended_size = self::recommendedSizeForPlacement($slider->placement);
            $slider->screen = 'HomeScreen';

            if ($slider->status === null || $slider->status === '') {
                $slider->status = 'Active';
            } elseif (in_array((string) $slider->status, ['1', 'true', 'active', 'Active'], true)) {
                $slider->status = 'Active';
            } else {
                $slider->status = 'Deactive';
            }

            if ($slider->sequence === null) {
                $slider->sequence = 1;
            }

            if ($slider->starts_at && empty($slider->startdate)) {
                $slider->startdate = Carbon::parse($slider->starts_at)->toDateString();
            }
            if ($slider->ends_at && empty($slider->enddate)) {
                $slider->enddate = Carbon::parse($slider->ends_at)->toDateString();
            }

            if (!empty($slider->target_type) && $slider->target_type !== 'none' && $slider->target_type !== 'custom_url') {
                if (!empty($slider->target_id)) {
                    if (empty($slider->cta_link)) {
                        $slider->cta_link = self::generateCtaLink($slider->target_type, $slider->target_id);
                    }
                    if (empty($slider->target_label)) {
                        $slider->target_label = self::resolveTargetLabel($slider->target_type, $slider->target_id);
                    }
                    if ($slider->target_type === 'company' && empty($slider->company_id)) {
                        $slider->company_id = (int) $slider->target_id;
                    }
                }
            } elseif ($slider->target_type === 'none') {
                $slider->target_id = null;
                $slider->target_label = null;
            }
        });

        static::saved(static fn () => \Illuminate\Support\Facades\Cache::forget('admin_active_sliders_badge'));
        static::deleted(static fn () => \Illuminate\Support\Facades\Cache::forget('admin_active_sliders_badge'));
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public static function placementOptions(): array
    {
        return [
            self::PLACEMENT_TOP_HERO => 'Slot 1: Starting Hero Slider (Home Top — ' . self::SIZE_TOP_HERO . ')',
            self::PLACEMENT_BELOW_TOP_PRODUCTS => 'Slot 2: Advertisement Banner (Below Top Products — ' . self::SIZE_BELOW_TOP_PRODUCTS . ')',
        ];
    }

    public static function targetTypeOptions(): array
    {
        return [
            'none' => 'No Click Redirect (Display Only)',
            'company' => 'Factory / Seller Storefront (Company)',
            'main_category' => 'Main Category Page',
            'category' => 'Product Category Catalogue',
            'brand' => 'Brand Storefront Page',
            'product' => 'Specific Product Detail Page',
            'custom_url' => 'Custom Web / Deep Link URL',
        ];
    }

    public static function recommendedSizeForPlacement(?string $placement): string
    {
        return $placement === self::PLACEMENT_BELOW_TOP_PRODUCTS
            ? self::SIZE_BELOW_TOP_PRODUCTS
            : self::SIZE_TOP_HERO;
    }

    public static function generateCtaLink(?string $targetType, $targetId = null, ?string $customUrl = null): string
    {
        $type = trim((string) ($targetType ?? ''));
        if ($type === '' || $type === 'none') {
            return '';
        }
        if ($type === 'custom_url') {
            return trim((string) ($customUrl ?? ''));
        }
        $id = (int) ($targetId ?? 0);
        if ($id <= 0) {
            return '';
        }

        switch ($type) {
            case 'company':
                return "apnifactory://company/{$id}";
            case 'main_category':
                return "apnifactory://main-category/{$id}";
            case 'category':
                return "apnifactory://category/{$id}";
            case 'brand':
                return "apnifactory://brand/{$id}";
            case 'product':
                return "apnifactory://product/{$id}";
            default:
                return '';
        }
    }

    public static function resolveTargetLabel(?string $targetType, $targetId): ?string
    {
        $id = (int) ($targetId ?? 0);
        if ($id <= 0) {
            return null;
        }

        switch ($targetType) {
            case 'company':
                return Company::whereKey($id)->value('name');
            case 'main_category':
                return MainCategory::whereKey($id)->value('name');
            case 'category':
                return Category::whereKey($id)->value('name');
            case 'brand':
                return Brand::whereKey($id)->value('name');
            case 'product':
                return Product::whereKey($id)->value('name');
            default:
                return null;
        }
    }

    public static function targetEntityOptions(?string $targetType): array
    {
        switch ($targetType) {
            case 'company':
                return Company::orderBy('name')->pluck('name', 'id')->toArray();
            case 'main_category':
                return MainCategory::orderBy('name')->pluck('name', 'id')->toArray();
            case 'category':
                return Category::orderBy('name')->pluck('name', 'id')->toArray();
            case 'brand':
                return Brand::orderBy('name')->pluck('name', 'id')->toArray();
            case 'product':
                return Product::orderBy('name')->limit(500)->pluck('name', 'id')->toArray();
            default:
                return [];
        }
    }

    public function scopeActiveWithinTimeframe(Builder $query, ?Carbon $now = null): Builder
    {
        $now = $now ?: Carbon::now();
        $today = $now->toDateString();

        return $query
            ->whereIn('status', ['Active', 'active', '1'])
            ->where(function (Builder $q) use ($now, $today) {
                $q->where(function (Builder $inner) use ($now) {
                    $inner->whereNull('starts_at')->whereNull('startdate');
                })->orWhere(function (Builder $inner) use ($now) {
                    $inner->whereNotNull('starts_at')->where('starts_at', '<=', $now);
                })->orWhere(function (Builder $inner) use ($today) {
                    $inner->whereNull('starts_at')->whereNotNull('startdate')->where('startdate', '<=', $today);
                });
            })
            ->where(function (Builder $q) use ($now, $today) {
                $q->where(function (Builder $inner) {
                    $inner->whereNull('ends_at')->whereNull('enddate');
                })->orWhere(function (Builder $inner) use ($now) {
                    $inner->whereNotNull('ends_at')->where('ends_at', '>=', $now);
                })->orWhere(function (Builder $inner) use ($today) {
                    $inner->whereNull('ends_at')->whereNotNull('enddate')->where('enddate', '>=', $today);
                });
            });
    }

    public function isActiveStatus(): bool
    {
        return in_array((string) $this->status, ['Active', 'active', '1', 'true'], true);
    }
}
