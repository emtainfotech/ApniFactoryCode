<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable;

    protected static bool $profileSchemaEnsured = false;

    /**
     * Self-healing check so mobile, role, status, and address columns exist on `users`.
     */
    public static function ensureProfileColumnsExist(): void
    {
        if (self::$profileSchemaEnsured) {
            return;
        }
        self::$profileSchemaEnsured = true;

        try {
            if (!Schema::hasTable('users')) {
                return;
            }
            if (!Schema::hasColumn('users', 'mobile') ||
                !Schema::hasColumn('users', 'role') ||
                !Schema::hasColumn('users', 'status') ||
                !Schema::hasColumn('users', 'pincode')) {
                $migration = include base_path('database/migrations/2026_12_26_120001_add_profile_and_role_fields_to_users_table.php');
                if (is_object($migration) && method_exists($migration, 'up')) {
                    $migration->up();
                }
            }
        } catch (\Throwable $e) {
        }
    }

    /**
     * Filter attributes to existing `users` columns so pre-migration deploys never fail.
     */
    public static function filterPersistedAttributes(array $attrs): array
    {
        self::ensureProfileColumnsExist();
        try {
            $cols = array_flip(Schema::getColumnListing('users'));
            return array_intersect_key($attrs, $cols);
        } catch (\Throwable $e) {
            return array_intersect_key($attrs, array_flip(['name', 'email', 'password']));
        }
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'mobile',
        'whatsappno',
        'role',
        'status',
        'address',
        'city',
        'state',
        'pincode',
        'notes',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];
    
    public function company()
    {
        return $this->hasOne(Company::class); 
    }

    /**
     * Staff record if this user is a staff member of a seller company.
     */
    public function sellerStaff()
    {
        return $this->hasOne(SellerStaff::class);
    }

    /**
     * Field sales agent profile if this user is an onboarded field agent.
     */
    public function fieldAgent()
    {
        return $this->hasOne(FieldAgent::class, 'user_id');
    }

    public function isFieldAgent(): bool
    {
        return $this->fieldAgent()->exists();
    }

    public function isAdmin(): bool
    {
        if ((int) $this->id === 1) {
            return true;
        }

        // Seller company owners, seller staff, and field agents must never gain Admin privileges
        if ($this->company()->exists() || $this->sellerStaff()->exists() || $this->isFieldAgent()) {
            return false;
        }

        $explicitRole = strtolower(trim((string) ($this->role ?? '')));
        if ($explicitRole === 'admin') {
            return true;
        }
        if (in_array($explicitRole, ['seller', 'buyer', 'seller_staff', 'field_agent', 'user'], true)) {
            return false;
        }

        return str_contains(strtolower($this->email ?? ''), 'admin');
    }

    public function resolveAccountRole(): string
    {
        $hasCompany = $this->relationLoaded('company') ? (bool) $this->getRelation('company') : $this->company()->exists();
        $hasStaff = $this->relationLoaded('sellerStaff') ? (bool) $this->getRelation('sellerStaff') : $this->sellerStaff()->exists();
        $hasAgent = $this->relationLoaded('fieldAgent') ? (bool) $this->getRelation('fieldAgent') : $this->isFieldAgent();

        if ((int) $this->id === 1 && !$hasCompany && !$hasStaff && !$hasAgent) {
            return 'admin';
        }
        if ($hasCompany) {
            return 'seller';
        }
        if ($hasStaff) {
            return 'seller_staff';
        }
        if ($hasAgent) {
            return 'field_agent';
        }

        $explicitRole = strtolower(trim((string) ($this->role ?? '')));
        if ($explicitRole === 'admin' || str_contains(strtolower($this->email ?? ''), 'admin')) {
            return 'admin';
        }
        if (in_array($explicitRole, ['seller', 'buyer', 'admin', 'seller_staff', 'field_agent'], true)) {
            return $explicitRole;
        }

        return 'buyer';
    }

    public function isSellerStaff(): bool
    {
        return !$this->company()->exists()
            && $this->sellerStaff()->where('is_active', true)->exists();
    }

    public function isSeller(): bool
    {
        if ($this->isFieldAgent() && !$this->company()->exists() && !$this->sellerStaff()->where('is_active', true)->exists() && !str_contains(strtolower($this->email ?? ''), 'seller')) {
            return false;
        }

        return $this->company()->exists() 
            || $this->sellerStaff()->where('is_active', true)->exists()
            || str_contains(strtolower($this->email ?? ''), 'seller') 
            || !$this->isAdmin();
    }

    /**
     * Check if the user is a seller owner (owns a company).
     */
    public function isSellerOwner(): bool
    {
        return $this->company()->exists();
    }

    /**
     * Get the company this user belongs to (either as owner or active staff).
     */
    public function resolveSellerCompany(): ?Company
    {
        if ($this->company) {
            return $this->company;
        }

        $staff = $this->sellerStaff()
            ->where('is_active', true)
            ->with('company')
            ->first();

        return $staff?->company;
    }

    /**
     * Resolve the parent seller owner's user ID for both owners and active staff.
     */
    public function resolveSellerUserId(): int
    {
        $company = $this->resolveSellerCompany();
        if ($company && !empty($company->user_id)) {
            return (int) $company->user_id;
        }

        return (int) $this->id;
    }

    /**
     * Check if user has a seller permission (works for owner, staff, and admin).
     */
    public function hasSellerPermission(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        // Seller owners have all permissions
        if ($this->isSellerOwner()) {
            return true;
        }

        $staff = $this->sellerStaff()
            ->where('is_active', true)
            ->with(['role.permissions', 'overridePermissions.permission'])
            ->first();

        return $staff ? $staff->hasPermission($permission) : false;
    }

    public function canAccessFilament(): bool
    {
        return $this->isAdmin();
    }
}
