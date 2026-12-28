<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\Company;
use App\Models\India_pincode;
use App\Models\MainCategory;
use App\Models\SellerRole;
use App\Models\User;
use App\Services\GstVerificationService;
use App\Services\UserProvisioningService;
use Filament\Forms;
use Filament\Forms\Components\Actions\Action as FormAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;
use Filament\Tables\Filters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-collection';

    public static function getNavigationBadge(): ?string
    {
        $count = \Illuminate\Support\Facades\Cache::remember('admin_total_users_badge', 60, function () {
            return static::getEloquentQuery()->count();
        });
        return 'Total : ' . $count;
    }

    /**
     * Exclude seller staff accounts from the top-level Users list;
     * staff members are displayed inside their Company Profile.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where(function (Builder $query) {
            $query->whereHas('company')
                ->orWhereDoesntHave('sellerStaff');
        });
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    protected static function stateOptions(): array
    {
        try {
            if (Schema::hasTable('india_pincode')) {
                $opts = India_pincode::select('state')
                    ->whereNotNull('state')
                    ->where('state', '!=', '')
                    ->distinct()
                    ->orderBy('state')
                    ->pluck('state', 'state')
                    ->toArray();
                if (!empty($opts)) {
                    return $opts;
                }
            }
        } catch (\Throwable $e) {
        }

        $fallback = [
            'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh',
            'Delhi', 'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jammu and Kashmir',
            'Jharkhand', 'Karnataka', 'Kerala', 'Ladakh', 'Madhya Pradesh', 'Maharashtra',
            'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Puducherry', 'Punjab',
            'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh',
            'Uttarakhand', 'West Bengal',
        ];
        return array_combine($fallback, $fallback);
    }

    protected static function mainCategoryOptions(): array
    {
        try {
            if (Schema::hasTable('main_categories')) {
                return MainCategory::orderBy('name')->pluck('name', 'id')->toArray();
            }
        } catch (\Throwable $e) {
        }
        return [];
    }

    protected static function companyOptions(): array
    {
        try {
            if (Schema::hasTable('companies')) {
                return Company::orderBy('name')->pluck('name', 'id')->toArray();
            }
        } catch (\Throwable $e) {
        }
        return [];
    }

    protected static function sellerRoleOptions(): array
    {
        try {
            if (Schema::hasTable('seller_roles')) {
                return SellerRole::orderBy('label')->pluck('label', 'id')->toArray();
            }
        } catch (\Throwable $e) {
        }
        return [];
    }

    protected static function supervisorOptions(): array
    {
        try {
            if (Schema::hasTable('users')) {
                return User::orderBy('name')->pluck('name', 'id')->toArray();
            }
        } catch (\Throwable $e) {
        }
        return [];
    }

    public static function form(Form $form): Form
    {
        User::ensureProfileColumnsExist();

        return $form
            ->schema([
                Section::make('1. Account Type & Core Login Details')
                    ->description('Choose the account role (Seller, Buyer, Admin, Seller Staff, or Field Agent) and fill contact & login credentials.')
                    ->columns(2)
                    ->schema([
                        Select::make('role')
                            ->label('Account Role / Type')
                            ->options(UserProvisioningService::roleOptions())
                            ->default(UserProvisioningService::ROLE_SELLER)
                            ->required()
                            ->reactive(),
                        Select::make('status')
                            ->label('Account Status')
                            ->options([
                                'active'   => 'Active',
                                'inactive' => 'Inactive / Suspended',
                            ])
                            ->default('active')
                            ->required(),
                        TextInput::make('name')
                            ->label('Full Name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email Address')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('mobile')
                            ->label('Mobile Number')
                            ->tel()
                            ->required()
                            ->maxLength(20)
                            ->placeholder('10-digit mobile number'),
                        TextInput::make('whatsappno')
                            ->label('WhatsApp Number')
                            ->tel()
                            ->maxLength(20)
                            ->placeholder('Optional (defaults to Mobile Number)')
                            ->helperText('Leave blank to automatically use Mobile Number.'),
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->required(fn (string $context): bool => $context === 'create')
                            ->dehydrated(fn ($state): bool => filled($state))
                            ->dehydrateStateUsing(fn ($state) => bcrypt($state))
                            ->minLength(6)
                            ->helperText(fn (string $context): string => $context === 'edit'
                                ? 'Leave blank to keep the existing password.'
                                : 'Required when creating a new account (min 6 characters).'),
                    ]),

                Section::make('2. Address & Location Details')
                    ->columns(3)
                    ->schema([
                        Textarea::make('address')
                            ->label('Street / Principal Address')
                            ->rows(2)
                            ->columnSpanFull(),
                        TextInput::make('city')
                            ->label('City / District')
                            ->maxLength(100),
                        Select::make('state')
                            ->label('State')
                            ->searchable()
                            ->options(fn () => static::stateOptions()),
                        TextInput::make('pincode')
                            ->label('Pincode')
                            ->maxLength(15),
                    ]),

                Section::make('3. Seller / Factory Owner Details')
                    ->description('Automatically provisions or updates the linked Seller Company record.')
                    ->columns(2)
                    ->visible(fn (callable $get): bool => $get('role') === UserProvisioningService::ROLE_SELLER)
                    ->schema([
                        TextInput::make('seller_company_name')
                            ->label('Company / Factory Name')
                            ->required(fn (callable $get): bool => $get('role') === UserProvisioningService::ROLE_SELLER)
                            ->maxLength(100),
                        Select::make('seller_maincategory_id')
                            ->label('Main Category')
                            ->options(fn () => static::mainCategoryOptions())
                            ->searchable()
                            ->required(fn (callable $get): bool => $get('role') === UserProvisioningService::ROLE_SELLER),
                        TextInput::make('seller_gst')
                            ->label('Factory GSTIN (15-digit)')
                            ->maxLength(20)
                            ->placeholder('e.g. 23AAHCH5310E1Z5')
                            ->suffixAction(
                                FormAction::make('verify_seller_gst')
                                    ->icon('heroicon-o-shield-check')
                                    ->color('success')
                                    ->tooltip('Verify GSTIN & Auto-Fill Company Details')
                                    ->action(function (callable $get, callable $set) {
                                        $gst = strtoupper(trim((string) $get('seller_gst')));
                                        $svc = app(GstVerificationService::class);
                                        $res = $svc->verify($gst);
                                        if (empty($res['status'])) {
                                            if (!empty($res['inferred_state']) && empty($get('state'))) {
                                                $set('state', $res['inferred_state']);
                                            }
                                            Notification::make()
                                                ->title('GST Verification Unavailable')
                                                ->body($res['message'] ?? 'Unable to verify GSTIN live.')
                                                ->warning()
                                                ->send();
                                            return;
                                        }
                                        $d = $res['data'] ?? [];
                                        $addr = is_array($d['address'] ?? null) ? $d['address'] : [];
                                        $resolved = $svc->resolveIndianAddressFromGst($addr, $gst);
                                        if (empty($get('seller_company_name')) && !empty($d['business_name'] ?: $d['legal_name'])) {
                                            $set('seller_company_name', $d['business_name'] ?: $d['legal_name']);
                                        }
                                        $set('seller_gst_legal_name', $d['legal_name'] ?? '');
                                        $set('seller_gst_trade_name', $d['trade_name'] ?? '');
                                        $set('seller_gst_status', $d['status'] ?? 'Active');
                                        $set('seller_gst_taxpayer_type', $d['taxpayer_type'] ?? 'Regular');
                                        $set('seller_gst_registration_date', $d['registration_date'] ?? '');
                                        if (!empty($resolved['address'])) $set('address', $resolved['address']);
                                        if (!empty($resolved['city'])) $set('city', $resolved['city']);
                                        if (!empty($resolved['state']) && $resolved['state'] !== 'NA') $set('state', $resolved['state']);
                                        if (!empty($resolved['pincode'])) $set('pincode', (string) $resolved['pincode']);
                                        Notification::make()
                                            ->title('Seller GSTIN Verified & Auto-Filled')
                                            ->body($d['legal_name'] ?? $gst)
                                            ->success()
                                            ->send();
                                    })
                            ),
                        TextInput::make('seller_crn')
                            ->label('CRN Number')
                            ->default('0'),
                        TextInput::make('seller_minordervalue')
                            ->label('Minimum Order Value (₹)')
                            ->numeric()
                            ->default(9999),
                        TextInput::make('seller_comission')
                            ->label('Platform Commission (%)')
                            ->numeric()
                            ->default(0),
                        Select::make('seller_status')
                            ->label('Company Listing Status')
                            ->options([
                                '1' => 'Active',
                                '0' => 'Deactive',
                            ])
                            ->default('0'),
                        Toggle::make('seller_allow_purchase')
                            ->label('Allow Customer Purchases')
                            ->default(false),
                        TextInput::make('seller_gst_legal_name')->label('GST Legal Name'),
                        TextInput::make('seller_gst_trade_name')->label('GST Trade Name'),
                        TextInput::make('seller_gst_status')->label('GST Status'),
                        TextInput::make('seller_gst_taxpayer_type')->label('Taxpayer Type'),
                        TextInput::make('seller_gst_registration_date')->label('GST Registration Date'),
                    ]),

                Section::make('3. Buyer / Dealer Account Details')
                    ->description('Automatically provisions or updates the linked Customer account for Mobile & Web App login.')
                    ->columns(2)
                    ->visible(fn (callable $get): bool => $get('role') === UserProvisioningService::ROLE_BUYER)
                    ->schema([
                        TextInput::make('buyer_gstorpan')
                            ->label('Buyer GSTIN (15-digit)')
                            ->maxLength(30)
                            ->placeholder('e.g. 08AAACA3622K1ZV')
                            ->suffixAction(
                                FormAction::make('verify_buyer_gst')
                                    ->icon('heroicon-o-shield-check')
                                    ->color('success')
                                    ->tooltip('Verify Buyer GSTIN & Auto-Fill')
                                    ->action(function (callable $get, callable $set) {
                                        $gst = strtoupper(trim((string) $get('buyer_gstorpan')));
                                        $svc = app(GstVerificationService::class);
                                        $res = $svc->verify($gst);
                                        if (empty($res['status'])) {
                                            if (!empty($res['inferred_state']) && empty($get('state'))) {
                                                $set('state', $res['inferred_state']);
                                            }
                                            Notification::make()
                                                ->title('GST Verification Unavailable')
                                                ->body($res['message'] ?? 'Unable to verify GSTIN live.')
                                                ->warning()
                                                ->send();
                                            return;
                                        }
                                        $d = $res['data'] ?? [];
                                        $addr = is_array($d['address'] ?? null) ? $d['address'] : [];
                                        $resolved = $svc->resolveIndianAddressFromGst($addr, $gst);
                                        $set('buyer_gst_verified', true);
                                        $set('buyer_gst_legal_name', $d['legal_name'] ?? '');
                                        $set('buyer_gst_trade_name', $d['trade_name'] ?? ($d['business_name'] ?? ''));
                                        $set('buyer_gst_status', $d['status'] ?? 'Active');
                                        if (!empty($resolved['address'])) $set('address', $resolved['address']);
                                        if (!empty($resolved['city'])) $set('city', $resolved['city']);
                                        if (!empty($resolved['state']) && $resolved['state'] !== 'NA') $set('state', $resolved['state']);
                                        if (!empty($resolved['pincode'])) $set('pincode', (string) $resolved['pincode']);
                                        Notification::make()
                                            ->title('Buyer GSTIN Verified & Auto-Filled')
                                            ->body($d['legal_name'] ?? $gst)
                                            ->success()
                                            ->send();
                                    })
                            ),
                        Select::make('buyer_type')
                            ->label('Buyer Account Type')
                            ->options([
                                'user'   => 'Buyer / Dealer (user)',
                                'vendor' => 'Vendor (vendor)',
                            ])
                            ->default('user'),
                        Toggle::make('buyer_gst_verified')
                            ->label('GST Verified for Orders')
                            ->default(false),
                        TextInput::make('buyer_gst_status')->label('GST Status'),
                        TextInput::make('buyer_gst_legal_name')->label('Legal Business Name'),
                        TextInput::make('buyer_gst_trade_name')->label('Trade / Shop Name'),
                    ]),

                Section::make('3. Seller Staff Assignment')
                    ->description('Assigns this user as an isolated staff member under a Seller Company.')
                    ->columns(2)
                    ->visible(fn (callable $get): bool => $get('role') === UserProvisioningService::ROLE_SELLER_STAFF)
                    ->schema([
                        Select::make('staff_company_id')
                            ->label('Assigned Company / Factory')
                            ->options(fn () => static::companyOptions())
                            ->searchable()
                            ->required(fn (callable $get): bool => $get('role') === UserProvisioningService::ROLE_SELLER_STAFF),
                        Select::make('staff_seller_role_id')
                            ->label('Staff Role / Permission Group')
                            ->options(fn () => static::sellerRoleOptions())
                            ->searchable()
                            ->required(fn (callable $get): bool => $get('role') === UserProvisioningService::ROLE_SELLER_STAFF),
                        Toggle::make('staff_is_active')
                            ->label('Staff Access Active')
                            ->default(true),
                    ]),

                Section::make('3. Field Sales Agent Details')
                    ->description('Automatically provisions or updates the linked Field Sales Agent profile.')
                    ->columns(2)
                    ->visible(fn (callable $get): bool => $get('role') === UserProvisioningService::ROLE_FIELD_AGENT)
                    ->schema([
                        TextInput::make('agent_code')
                            ->label('Agent Code')
                            ->placeholder('Auto-generated if left blank (e.g. FSA-2026-0001)'),
                        TextInput::make('agent_alternate_mobile')
                            ->label('Alternate Mobile Number')
                            ->tel(),
                        TextInput::make('agent_territory')
                            ->label('Assigned Territory / Cluster')
                            ->required(fn (callable $get): bool => $get('role') === UserProvisioningService::ROLE_FIELD_AGENT),
                        DatePicker::make('agent_joining_date')
                            ->label('Joining Date')
                            ->default(now()),
                        Select::make('agent_supervisor_user_id')
                            ->label('Reporting Supervisor')
                            ->options(fn () => static::supervisorOptions())
                            ->searchable(),
                        Select::make('agent_kyc_status')
                            ->label('KYC Verification Status')
                            ->options([
                                'not_submitted'  => 'Not Submitted',
                                'pending_review' => 'Pending Review',
                                'verified'       => 'Verified',
                                'rejected'       => 'Rejected',
                            ])
                            ->default('not_submitted'),
                    ]),

                Section::make('4. Internal Notes & Role Summary')
                    ->schema([
                        Textarea::make('notes')
                            ->label('Admin Notes / Designation')
                            ->rows(2)
                            ->placeholder('Designation, onboarding notes, or department details...')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        User::ensureProfileColumnsExist();

        return $table
            ->columns([
                Tables\Columns\BadgeColumn::make('id')
                    ->label('User ID')
                    ->formatStateUsing(fn ($state) => '#' . $state)
                    ->color('secondary')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('display_mobile')
                    ->label('Mobile')
                    ->getStateUsing(function ($record) {
                        return $record->mobile
                            ?: ($record->company?->mobile
                            ?: ($record->fieldAgent?->mobile ?: '-'));
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search) {
                            $q->where('mobile', 'like', "%{$search}%")
                                ->orWhereHas('company', fn ($cq) => $cq->where('mobile', 'like', "%{$search}%"));
                        });
                    }),
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\TextColumn::make('company.name')->label('Company')->searchable()->placeholder('-'),
                Tables\Columns\BadgeColumn::make('account_role')
                    ->label('Role')
                    ->getStateUsing(function ($record) {
                        $role = $record->resolveAccountRole();
                        return match ($role) {
                            'admin'        => 'Admin',
                            'seller'       => 'Seller Owner',
                            'buyer'        => 'Buyer',
                            'field_agent'  => 'Field Agent',
                            'seller_staff' => 'Seller Staff',
                            default        => 'User',
                        };
                    })
                    ->colors([
                        'danger'    => 'Admin',
                        'success'   => 'Seller Owner',
                        'primary'   => 'Buyer',
                        'info'      => 'Field Agent',
                        'warning'   => 'Seller Staff',
                        'secondary' => 'User',
                    ]),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->getStateUsing(fn ($record) => ucfirst((string) ($record->status ?: 'active')))
                    ->colors([
                        'success' => 'Active',
                        'danger'  => 'Inactive',
                    ]),
                Tables\Columns\TextColumn::make('created_at')->dateTime('d M Y, h:i A')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Filters\SelectFilter::make('role')
                    ->label('Account Role')
                    ->options([
                        'admin'        => 'Admin',
                        'seller'       => 'Seller Owner',
                        'buyer'        => 'Buyer / Dealer',
                        'field_agent'  => 'Field Agent',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit'   => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
