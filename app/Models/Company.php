<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'status', 'user_id', 'email', 'mobile', 'maincategory_id',
        'gst', 'gst_legal_name', 'gst_trade_name', 'gst_status', 'gst_taxpayer_type',
        'gst_registration_date', 'gst_constitution', 'gst_nature_of_business',
        'gst_state_jurisdiction', 'gst_central_jurisdiction', 'gst_einvoice_status',
        'gst_cancellation_date', 'gst_last_updated_date', 'gst_verified_at', 'gst_provider',
        'crn', 'minordervalue', 'photo', 'logo', 'city', 'state', 'pincode',
        'address', 'gst_address_details', 'gst_raw_payload', 'comission', 'allow_purchase'
    ];

    protected $casts = [
        'gst_address_details' => 'array',
        'gst_verified_at'     => 'datetime',
        'allow_purchase'      => 'boolean',
    ];

    protected $attributes = [
        'status' => '0',
    ];

    public function user(){
        return $this->belongsTo(User::class);
    }

    public function staff(){
        return $this->hasMany(SellerStaff::class);
    }

    public function permissionAuditLogs(){
        return $this->hasMany(SellerPermissionAuditLog::class)->orderBy('id', 'desc');
    }

    public function catalogueExports(){
        return $this->hasMany(SellerCatalogueExport::class)->orderBy('id', 'desc');
    }

    public function catalogueImports(){
        return $this->hasMany(SellerCatalogueImport::class)->orderBy('id', 'desc');
    }

    public function bulkOperations(){
        return $this->hasMany(SellerCatalogueBulkOperation::class)->orderBy('id', 'desc');
    }

    public function validationResults(){
        return $this->hasMany(ProductValidationResult::class)->orderBy('id', 'desc');
    }

    public function reviewHistories(){
        return $this->hasMany(ProductReviewHistory::class)->orderBy('id', 'desc');
    }

    public function bank(){
         return $this->hasMany(BankDetails::class);
    }
    
    public function maincategory(){
        return $this->belongsTo(MainCategory::class);
    }

    public function auditLogs(){
        return $this->hasMany(CompanyAuditLog::class, 'company_id')->orderBy('id', 'desc');
    }

    public function priceAdjustments(){
        return $this->hasMany(PaintPriceAdjustment::class, 'user_id', 'user_id')->orderBy('id', 'desc');
    }

    public function getStatusAttribute($value)
    {
        if (request() && request()->is('api/*')) {
            return in_array(strtolower($value ?? ''), ['active', '1']) ? 1 : 0;
        }
        return $value;
    }

    public function getMinordervalueAttribute($value)
    {
        if (request() && request()->is('api/*')) {
            return (int) round((float) ($value ?? 0));
        }
        return $value;
    }

    public function getPincodeAttribute($value)
    {
        if (request() && request()->is('api/*')) {
            return (int) ($value ?? 0);
        }
        return $value;
    }

    public function getComissionAttribute($value)
    {
        if (request() && request()->is('api/*')) {
            return (int) round((float) ($value ?? 0));
        }
        return $value;
    }

    /**
     * Get raw numeric Minimum Order Value (MOV)
     */
    public function getRawMinOrderValue(): float
    {
        return (float) ($this->getRawOriginal('minordervalue') ?? $this->attributes['minordervalue'] ?? 0.0);
    }

    /**
     * Resolve best visual image path for the factory/company:
     * prefers the dedicated 500x500 Company Logo, then owner's profilephoto
     * (matching Admin CompanyResource Logo column), falling back to Banner photo.
     */
    public function preferredLogoOrPhotoPath(): string
    {
        $placeholders = ['default.png', 'default.jpg', 'default.jpeg', 'apni-factory-3.png', 'placeholder.png', 'null'];

        $candidates = [
            $this->logo ?? '',
            $this->relationLoaded('user') || !empty($this->user_id) ? ($this->user?->profilephoto ?? '') : '',
            $this->photo ?? '',
        ];

        foreach ($candidates as $raw) {
            $val = trim((string) $raw);
            if ($val !== '' && !in_array(strtolower(basename($val)), $placeholders, true)) {
                return $val;
            }
        }

        return '';
    }

    /**
     * Check if a given seller subtotal satisfies this seller's configured MOV
     */
    public function isMovSatisfied(float $amount): bool
    {
        $mov = $this->getRawMinOrderValue();
        return $mov <= 0 || $amount >= $mov;
    }

    /**
     * Calculate shortfall to reach MOV
     */
    public function getMovShortfall(float $amount): float
    {
        $mov = $this->getRawMinOrderValue();
        return max(0.0, round($mov - $amount, 2));
    }

    /**
     * Calculate progress percentage toward MOV (0.0 to 100.0)
     */
    public function getMovProgress(float $amount): float
    {
        $mov = $this->getRawMinOrderValue();
        if ($mov <= 0) {
            return 100.0;
        }
        return min(100.0, round(($amount / $mov) * 100, 1));
    }

    /**
     * Status column values considered active across Filament/legacy data.
     */
    public static function activeStatusValues(): array
    {
        return ['Active', 'active', '1', 1];
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', self::activeStatusValues());
    }

    public function isActiveStatus(): bool
    {
        $raw = strtolower(trim((string) ($this->attributes['status'] ?? $this->getRawOriginal('status') ?? '')));
        return in_array($raw, ['active', '1', 'true'], true);
    }

    /**
     * Whether customers can purchase products from this company (false = Demo / Currently Unavailable).
     */
    public function isPurchaseAllowed(): bool
    {
        $raw = array_key_exists('allow_purchase', $this->attributes)
            ? $this->attributes['allow_purchase']
            : ($this->getRawOriginal('allow_purchase') ?? true);
        if ($raw === null || $raw === '') {
            return true;
        }
        if (is_bool($raw)) {
            return $raw;
        }
        return in_array(strtolower(trim((string) $raw)), ['1', 'true', 'yes', 'active'], true);
    }

    public function isPurchasable(): bool
    {
        return $this->isActiveStatus() && $this->isPurchaseAllowed();
    }

    /**
     * IDs of all active companies.
     */
    public static function activeCompanyIds(): array
    {
        return self::whereIn('status', self::activeStatusValues())
            ->pluck('id')
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Seller user IDs of all active companies.
     */
    public static function activeUserIds(): array
    {
        return self::whereIn('status', self::activeStatusValues())
            ->pluck('user_id')
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }
}
