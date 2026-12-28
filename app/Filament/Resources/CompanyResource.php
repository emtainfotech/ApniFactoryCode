<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CompanyResource\Pages;
use App\Filament\Resources\CompanyResource\RelationManagers;
use App\Models\Company;
use App\Models\BankDetails;
use App\Models\India_pincode;
use App\Services\GstVerificationService;
use App\Services\ImageContactModerationService;
use Filament\Forms;
use Filament\Forms\Components\Actions\Action as FormAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Filters;
use App\Models\MainCategory;

use Filament\Tables\Columns\ToggleColumn;
class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static ?string $navigationIcon = 'heroicon-o-collection';

    public static function applyGstResultToComponent(array $res, \Filament\Forms\Components\Component $component, $livewire = null): void
    {
        $record = $component->getRecord();
        $service = app(GstVerificationService::class);
        $attrs = $service->extractCompanyAttributesFromGstResult($res, $record);

        if ($record && $record->exists) {
            $record->fill($attrs);
            $record->save();
            try {
                \App\Models\CompanyAuditLog::logChange(
                    $record->id,
                    'gst_verification_sync',
                    'GST Verified & Address Synced (Admin)',
                    "Admin verified GSTIN {$record->gst} and updated address ({$record->city}, {$record->state} - {$record->pincode}).",
                    [],
                    array_intersect_key($attrs, array_flip(['gst', 'address', 'city', 'state', 'pincode', 'gst_legal_name', 'gst_status', 'gst_taxpayer_type', 'gst_registration_date']))
                );
            } catch (\Throwable $e) {
            }
            if ($livewire && method_exists($livewire, 'fillForm')) {
                $record->refresh();
                $livewire->fillForm();
            }
            return;
        }

        if ($livewire && isset($livewire->data) && is_array($livewire->data)) {
            foreach ($attrs as $key => $val) {
                $livewire->data[$key] = $key === 'pincode' ? (string) $val : $val;
            }
        }
    }

    public static function formatGstVerificationSummary(array $res): string
    {
        $d = $res['data'] ?? [];
        $addr = $d['address'] ?? [];
        $parts = array_filter([
            !empty($d['legal_name']) ? ('Legal: ' . $d['legal_name']) : null,
            !empty($d['status']) ? ('Status: ' . $d['status']) : null,
            !empty($d['taxpayer_type']) ? ('Type: ' . $d['taxpayer_type']) : null,
            !empty($d['registration_date']) ? ('Reg: ' . $d['registration_date']) : null,
            !empty($addr['full']) ? ('Address: ' . $addr['full']) : null,
            trim(implode(', ', array_filter([$addr['city'] ?? '', $addr['state'] ?? '', $addr['pincode'] ?? '']))) ?: null,
        ]);
        return implode(' | ', $parts);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Company & Account Details')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->relationship("user", "name")
                            ->searchable(),
                        TextInput::make('name')->required(),
                        TextInput::make('email')->required(),
                        TextInput::make('mobile')->required()->numeric(),
                        TextInput::make('gst')
                            ->label('GSTIN / PAN')
                            ->required()
                            ->helperText(fn ($record) => $record && !empty($record->gst_verified_at)
                                ? ('Verified via ' . strtoupper((string)($record->gst_provider ?: 'API')) . ' on ' . $record->gst_verified_at->format('d M Y, h:i A') . '. Click shield icon to re-sync.')
                                : 'Click the green shield icon or top "Verify GST & Auto-Fill" button to fetch GST details & auto-update address.')
                            ->suffixAction(
                                FormAction::make('verify_gst_inline')
                                    ->icon('heroicon-o-shield-check')
                                    ->color('success')
                                    ->tooltip('Verify GST & Auto-Fill All Details')
                                    ->action(function (\Filament\Forms\Components\Component $component, $livewire) {
                                        $record = $component->getRecord();
                                        $gst = strtoupper(trim((string) ($component->getState() ?: ($record?->gst ?? ''))));
                                        if ($gst === '') {
                                            \Filament\Notifications\Notification::make()
                                                ->title('Enter GSTIN first')
                                                ->body('Please enter a valid 15-digit GSTIN before verifying.')
                                                ->warning()
                                                ->send();
                                            return;
                                        }

                                        $res = app(GstVerificationService::class)->verify($gst);
                                        if (empty($res['status'])) {
                                            \Filament\Notifications\Notification::make()
                                                ->title('GST Verification Failed')
                                                ->body($res['message'] ?? 'Unable to fetch GST details.')
                                                ->danger()
                                                ->send();
                                            return;
                                        }

                                        static::applyGstResultToComponent($res, $component, $livewire);

                                        \Filament\Notifications\Notification::make()
                                            ->title('GST Verified & Auto-Filled (' . strtoupper((string)($res['provider'] ?? 'API')) . ')')
                                            ->body(static::formatGstVerificationSummary($res))
                                            ->success()
                                            ->send();
                                    })
                            ),
                        TextInput::make('crn')->label('CRN (if crn is not available put it 0)')->default(0),
                        Select::make('maincategory_id')
                            ->placeholder('Select a maincategory')
                            ->relationship("maincategory", "name")->required(),
                        TextInput::make('minordervalue')->required()->numeric(),
                        Select::make('status')
                            ->placeholder('Select a status')
                            ->options([
                                '1' => 'Active',
                                '0' => 'Deactive',
                            ])
                            ->default('0')
                            ->formatStateUsing(fn ($state) => in_array(strtolower(trim((string)$state)), ['1', 'active', 'true'], true) ? '1' : ($state !== null && $state !== '' ? '0' : null)),
                        TextInput::make('comission')->numeric()->required(),
                        Toggle::make('allow_purchase')
                            ->label('Allow Customer Purchases')
                            ->helperText('Turn OFF for Seller Demo Mode: products still display on the app marked as "Currently Unavailable / Not Purchasable" and cannot be ordered.')
                            ->default(false)
                            ->onColor('success')
                            ->offColor('warning'),
                    ]),

                Section::make('Brand Media: Company Logo (500 × 500 px) & Store Banner (1000 × 500 px)')
                    ->description('Upload clean brand visuals without any phone number, email address, or physical address. Company Store Banner is managed from Admin Panel by default.')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('logo')
                            ->label('Company Logo (500 × 500 px)')
                            ->image()
                            ->directory('product')
                            ->maxSize(2048)
                            ->helperText('Note: Required size is strictly 500 × 500 px (1:1 Square, JPG/PNG/WEBP, max 2 MB). Upload without phone number, email, or address.')
                            ->rules([
                                function () {
                                    return function (string $attribute, $value, \Closure $fail) {
                                        if ($value instanceof \Illuminate\Http\UploadedFile) {
                                            $res = app(ImageContactModerationService::class)->inspectUploadedFile($value, 'logo');
                                            if (empty($res['allowed'])) {
                                                $fail($res['message'] ?? 'Invalid Company Logo.');
                                            }
                                        }
                                    };
                                },
                            ]),
                        FileUpload::make('photo')
                            ->label('Company Store Banner (1000 × 500 px)')
                            ->image()
                            ->directory('product')
                            ->maxSize(2048)
                            ->helperText('Note: Required size is strictly 1000 × 500 px (2:1 Landscape — matches Mobile & Web App Store Hero Banner, JPG/PNG/WEBP, max 2 MB). Upload without phone number, email, or address.')
                            ->rules([
                                function () {
                                    return function (string $attribute, $value, \Closure $fail) {
                                        if ($value instanceof \Illuminate\Http\UploadedFile) {
                                            $res = app(ImageContactModerationService::class)->inspectUploadedFile($value, 'banner');
                                            if (empty($res['allowed'])) {
                                                $fail($res['message'] ?? 'Invalid Company Banner.');
                                            }
                                        }
                                    };
                                },
                            ]),
                    ]),

                Section::make('Registered Address & Location (Auto-Synced from GST)')
                    ->columns(3)
                    ->schema([
                        Textarea::make('address')
                            ->label('Full Principal Address')
                            ->rows(2)
                            ->placeholder('Automatically populated from GST API (Principal Place of Business)...')
                            ->columnSpanFull(),
                        Select::make('state')
                            ->label('State')
                            ->placeholder('Select a state')
                            ->searchable()
                            ->options(function (callable $get, $record) {
                                $opts = India_pincode::select('state')
                                    ->whereNotNull('state')
                                    ->where('state', '!=', '')
                                    ->distinct()
                                    ->orderBy('state')
                                    ->pluck('state', 'state')
                                    ->toArray();
                                $cur = trim((string)($get('state') ?: ($record->state ?? '')));
                                if ($cur !== '' && strtoupper($cur) !== 'NA' && !isset($opts[$cur])) {
                                    $opts = [$cur => $cur] + $opts;
                                }
                                return $opts;
                            })
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(fn ($state, callable $set) => $set('city', null)),
                        Select::make('city')
                            ->label('City')
                            ->placeholder('Select an option')
                            ->searchable()
                            ->options(function (callable $get, $record) {
                                $stateVal = trim((string)($get('state') ?: ($record->state ?? '')));
                                $opts = $stateVal !== '' && strtoupper($stateVal) !== 'NA'
                                    ? India_pincode::whereRaw('LOWER(TRIM(state)) = ?', [strtolower($stateVal)])
                                        ->whereNotNull('city')
                                        ->where('city', '!=', '')
                                        ->distinct()
                                        ->orderBy('city')
                                        ->pluck('city', 'city')
                                        ->toArray()
                                    : [];
                                $cur = trim((string)($get('city') ?: ($record->city ?? '')));
                                if ($cur !== '' && !isset($opts[$cur])) {
                                    $opts = [$cur => $cur] + $opts;
                                }
                                return $opts;
                            })
                            ->reactive()
                            ->afterStateUpdated(fn (callable $set) => $set('pincode', null))
                            ->required(),
                        Select::make('pincode')
                            ->label('Pincode')
                            ->placeholder('Select a Pincode')
                            ->searchable()
                            ->options(function (callable $get, $record) {
                                $cityVal = trim((string)($get('city') ?: ($record->city ?? '')));
                                $stateVal = trim((string)($get('state') ?: ($record->state ?? '')));
                                $opts = [];
                                if ($cityVal !== '') {
                                    $opts = India_pincode::whereRaw('LOWER(TRIM(city)) = ?', [strtolower($cityVal)])
                                        ->whereNotNull('pincode')
                                        ->where('pincode', '!=', '')
                                        ->distinct()
                                        ->orderBy('pincode')
                                        ->pluck('pincode', 'pincode')
                                        ->toArray();
                                } elseif ($stateVal !== '' && strtoupper($stateVal) !== 'NA') {
                                    $opts = India_pincode::whereRaw('LOWER(TRIM(state)) = ?', [strtolower($stateVal)])
                                        ->whereNotNull('pincode')
                                        ->where('pincode', '!=', '')
                                        ->distinct()
                                        ->orderBy('pincode')
                                        ->pluck('pincode', 'pincode')
                                        ->toArray();
                                }
                                $cur = preg_replace('/\D+/', '', (string)($get('pincode') ?: ($record->pincode ?? '')));
                                if ($cur !== '' && $cur !== '0' && !isset($opts[$cur])) {
                                    $opts = [$cur => $cur] + $opts;
                                }
                                return $opts;
                            })
                            ->formatStateUsing(fn ($state) => ($state && (string)$state !== '0') ? (string)$state : null)
                            ->required(),
                    ]),

                Section::make('GSTIN Verification & Official Taxpayer Details')
                    ->columns(3)
                    ->schema([
                        Placeholder::make('gst_sync_summary')
                            ->label('GST Verification Status')
                            ->columnSpanFull()
                            ->content(function (callable $get, $record) {
                                $legal = trim((string)($get('gst_legal_name') ?: ($record->gst_legal_name ?? '')));
                                $status = trim((string)($get('gst_status') ?: ($record->gst_status ?? '')));
                                $provider = trim((string)($get('gst_provider') ?: ($record->gst_provider ?? '')));
                                $verifiedAt = $get('gst_verified_at') ?: ($record->gst_verified_at ?? '');
                                if ($legal === '' && $status === '' && empty($verifiedAt)) {
                                    return new HtmlString('<span style="color:#b45309;font-weight:600;">Not yet synced from GST API — click "Verify GST & Auto-Fill" button to fetch and save official GST details & address.</span>');
                                }
                                $badge = e($status ?: 'Verified');
                                $providerBadge = e(strtoupper($provider ?: 'API'));
                                return new HtmlString("<span style=\"color:#15803d;font-weight:700;\">✓ {$badge}</span> &bull; <strong>{$providerBadge}</strong>" . ($verifiedAt ? (' &bull; Synced: ' . e((string)$verifiedAt)) : ''));
                            }),
                        TextInput::make('gst_legal_name')
                            ->label('Legal Name (GST)')
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('gst_trade_name')
                            ->label('Trade / Business Name')
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('gst_status')
                            ->label('GSTIN Status')
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('gst_taxpayer_type')
                            ->label('Taxpayer Type')
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('gst_registration_date')
                            ->label('Date of Registration')
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('gst_constitution')
                            ->label('Constitution of Business')
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('gst_einvoice_status')
                            ->label('E-Invoice Status')
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('gst_cancellation_date')
                            ->label('Date of Cancellation')
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('gst_last_updated_date')
                            ->label('GSTN Last Updated')
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('gst_nature_of_business')
                            ->label('Nature of Business Activities')
                            ->disabled()
                            ->dehydrated()
                            ->columnSpan(3),
                        TextInput::make('gst_state_jurisdiction')
                            ->label('State Jurisdiction')
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('gst_central_jurisdiction')
                            ->label('Central Jurisdiction')
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('gst_provider')
                            ->label('Verification Provider')
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('gst_verified_at')
                            ->label('Last Verified At')
                            ->disabled()
                            ->dehydrated(),
                        KeyValue::make('gst_address_details')
                            ->label('GST Principal Address Breakdown')
                            ->keyLabel('Field')
                            ->valueLabel('Value from GST API')
                            ->disabled()
                            ->dehydrated()
                            ->columnSpanFull(),
                    ]),

                Section::make('Raw GST API Payload (JSON)')
                    ->collapsed()
                    ->schema([
                        Textarea::make('gst_raw_payload')
                            ->label('Raw API JSON Response')
                            ->rows(6)
                            ->disabled()
                            ->dehydrated()
                            ->columnSpanFull(),
                    ]),

                Section::make('Company Staff Members')
                    ->description('Staff accounts are shown inside their parent Company Profile (excluded from the top-level Users directory).')
                    ->schema([
                        Placeholder::make('staff_overview_html')
                            ->label('Staff Directory')
                            ->content(function ($record) {
                                if (!$record || !$record->exists) {
                                    return 'Save company first to view staff members.';
                                }
                                $staffList = $record->staff()->with(['user', 'role'])->orderByDesc('id')->get();
                                if ($staffList->isEmpty()) {
                                    return new HtmlString('<span class="text-sm text-gray-500">No staff members added for this company yet.</span>');
                                }
                                $rows = $staffList->map(function ($st) {
                                    $uId = e((string) $st->user_id);
                                    $uName = e((string) ($st->user?->name ?? 'Unknown'));
                                    $uEmail = e((string) ($st->user?->email ?? '-'));
                                    $roleLabel = e((string) ($st->role?->label ?? $st->role?->name ?? 'Staff'));
                                    $statusBadge = $st->is_active
                                        ? '<span style="background:#dcfce7;color:#166534;padding:2px 8px;border-radius:9999px;font-size:11px;font-weight:600;">Active</span>'
                                        : '<span style="background:#fee2e2;color:#991b1b;padding:2px 8px;border-radius:9999px;font-size:11px;font-weight:600;">Inactive</span>';
                                    return "<tr style='border-top:1px solid #e5e7eb;'>"
                                        . "<td style='padding:6px 8px;font-weight:600;'>#{$uId}</td>"
                                        . "<td style='padding:6px 8px;font-weight:600;'>{$uName}</td>"
                                        . "<td style='padding:6px 8px;'>{$uEmail}</td>"
                                        . "<td style='padding:6px 8px;'>{$roleLabel}</td>"
                                        . "<td style='padding:6px 8px;'>{$statusBadge}</td>"
                                        . "</tr>";
                                })->implode('');

                                return new HtmlString(
                                    "<div style='overflow-x:auto;border:1px solid #e5e7eb;border-radius:8px;'>"
                                    . "<table style='width:100%;font-size:13px;border-collapse:collapse;'>"
                                    . "<thead style='background:#f9fafb;text-align:left;'>"
                                    . "<tr><th style='padding:6px 8px;'>User ID</th><th style='padding:6px 8px;'>Staff Name</th><th style='padding:6px 8px;'>Email</th><th style='padding:6px 8px;'>Role</th><th style='padding:6px 8px;'>Status</th></tr>"
                                    . "</thead><tbody>{$rows}</tbody></table></div>"
                                );
                            })
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('logo')
                    ->label('Logo')
                    ->square()
                    ->getStateUsing(function ($record) {
                        $raw = trim((string) ($record->logo ?: ($record->user?->profilephoto ?? '')));
                        return $raw !== '' ? \App\Helper\Helper::imageUrl($raw) : null;
                    }),
                Tables\Columns\ImageColumn::make('photo')
                    ->label('Banner')
                    ->height(38)
                    ->width(76)
                    ->getStateUsing(function ($record) {
                        $raw = trim((string) ($record->photo ?? ''));
                        return $raw !== '' ? \App\Helper\Helper::imageUrl($raw) : null;
                    }),
                Tables\Columns\TextColumn::make('name')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('user.name')->label('Owner')->sortable()->searchable(),
                Tables\Columns\BadgeColumn::make('staff_count')
                    ->label('Staff')
                    ->counts('staff')
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextInputColumn::make('comission')
                    ->label('Commission %')
                    ->rules(['numeric', 'min:0', 'max:100'])
                    ->updateStateUsing(function ($record, $state) {
                        $record->comission = ($state !== null && $state !== '') ? (float)$state : 0;
                        $record->save();
                        app(\App\Services\PaintPricingService::class)->syncDisplayPricesForCommissionChange('company', $record->id, (float)$record->comission);
                        return $record->comission;
                    }),
                Tables\Columns\TextColumn::make('mobile')->searchable(),
                Tables\Columns\TextColumn::make('city')->searchable(),
                Tables\Columns\TextColumn::make('created_at')->date(),
                ToggleColumn::make('allow_purchase')
                    ->label('Allow Purchase')
                    ->onColor('success')
                    ->offColor('warning')
                    ->updateStateUsing(function ($record, $state) {
                        $allowed = (bool) $state;
                        $record->allow_purchase = $allowed;
                        $record->save();
                        \Illuminate\Support\Facades\Cache::forget('admin_active_products_badge');
                        try {
                            \App\Models\CompanyAuditLog::logChange(
                                $record->id,
                                'purchase_visibility_toggle',
                                $allowed ? 'Customer Purchases Enabled' : 'Set to Demo / Currently Unavailable',
                                $allowed
                                    ? "Admin enabled customer purchases for {$record->name}. Products now show ADD buttons normally."
                                    : "Admin paused customer purchases for {$record->name}. Products remain visible for seller demo marked 'Currently Unavailable'.",
                                ['allow_purchase' => !$allowed],
                                ['allow_purchase' => $allowed]
                            );
                        } catch (\Throwable $e) {
                        }
                        return $allowed;
                    }),
                ToggleColumn::make('status')
                    ->updateStateUsing(function ($record, $state) {
                        $record->status = $state ? '1' : '0';
                        $record->save();
                        \Illuminate\Support\Facades\Cache::forget('admin_active_products_badge');
                        \Illuminate\Support\Facades\Cache::forget('admin_processing_brands_badge');
                        try {
                            if (!empty($record->user_id)) {
                                $statusLabel = $state ? 'Activated' : 'Deactivated';
                                app(\App\Services\NotificationService::class)->send(
                                    'seller',
                                    (int) $record->user_id,
                                    "Company Store {$statusLabel}: {$record->name}",
                                    $state
                                        ? "Your company '{$record->name}' is now Active and visible to buyers on Apni Factory."
                                        : "Your company '{$record->name}' has been Deactivated by Admin. Your company, brands, and products are temporarily hidden from buyers.",
                                    ['deep_link' => url('/seller/dashboard')]
                                );
                            }
                            if (!empty($record->mobile)) {
                                \App\Traits\WhatsappTraits::sendCompanyStatusWhatsappToSeller(
                                    (string)$record->mobile,
                                    (string)($record->name ?? 'Seller'),
                                    (bool)$state
                                );
                            }
                        } catch (\Throwable $e) {
                        }
                        return (bool) $state;
                    })
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                 Filters\SelectFilter::make('user')   
                ->label('User')
                 ->relationship("user","name")
                 ->searchable(),
                Filters\SelectFilter::make('status')
                ->label('Status')
                    ->options([
                        '1' => 'Active',
                        '0' => 'Deactive',
                    ]),
                Filters\SelectFilter::make('allow_purchase')
                    ->label('Purchase Mode')
                    ->options([
                        '1' => 'Purchasable (Live)',
                        '0' => 'Demo / Currently Unavailable',
                    ]),
                Filters\Filter::make('city')
                ->form([
                    TextInput::make('city')
                        ->label('Search By city')
                        ->placeholder('Enter City...')
                ])
                ->query(function ($query, array $data) {
                    return $query
                        ->when($data['city'], 
                            fn ($query) => $query->where('city', 'like', '%' . $data['city'] . '%')
                        );
                }),
                Filters\Filter::make('mobile')
                ->form([
                    TextInput::make('mobile')
                        ->label('Search By mobile')
                        ->placeholder('Enter mobile...')
                ])
                ->query(function ($query, array $data) {
                    return $query
                        ->when($data['mobile'], 
                            fn ($query) => $query->where('mobile', 'like', '%' . $data['mobile'] . '%')
                        );
                }),
            ])
            ->actions([
                Tables\Actions\Action::make('verify_gst')
                    ->label('Verify & Sync GST')
                    ->icon('heroicon-o-shield-check')
                    ->color('success')
                    ->action(function ($record) {
                        $gst = trim((string)($record->gst ?? ''));
                        if ($gst === '') {
                            \Filament\Notifications\Notification::make()
                                ->title('No GSTIN recorded for this seller')
                                ->danger()
                                ->send();
                            return;
                        }
                        $res = app(GstVerificationService::class)->syncCompanyFromGst($record, $gst);
                        if (!empty($res['status'])) {
                            \Filament\Notifications\Notification::make()
                                ->title('GST Verified & Saved (' . strtoupper((string)($res['provider'] ?? 'API')) . ')')
                                ->body(static::formatGstVerificationSummary($res))
                                ->success()
                                ->send();
                        } else {
                            \Filament\Notifications\Notification::make()
                                ->title('GST Verification Failed')
                                ->body($res['message'] ?? 'Unable to verify GSTIN.')
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\Action::make('send_whatsapp')
                    ->label('WhatsApp')
                    ->icon('heroicon-o-chat-alt-2')
                    ->color('primary')
                    ->form([
                        Forms\Components\Textarea::make('message')
                            ->label('WhatsApp Message to Seller')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function ($record, array $data) {
                        if (empty($record->mobile)) {
                            \Filament\Notifications\Notification::make()->title('Seller mobile unavailable')->body('No mobile number is saved for this seller company.')->danger()->send();
                            return;
                        }
                        $res = \App\Traits\WhatsappTraits::sendWhatsappTextMessage((string)$record->mobile, (string)$data['message'], 'admin_company_message');
                        if (!empty($res['sent'])) {
                            \Filament\Notifications\Notification::make()->title('WhatsApp sent to ' . $record->name)->success()->send();
                        } else {
                            \Filament\Notifications\Notification::make()->title('WhatsApp delivery failed')->body($res['error'] ?? 'Unable to send WhatsApp message. Verify credentials in Integration Settings.')->danger()->send();
                        }
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }
    
    public static function getRelations(): array
    {
        return [
            RelationManagers\StaffRelationManager::class,
            RelationManagers\PriceAdjustmentsRelationManager::class,
            RelationManagers\AuditLogsRelationManager::class,
        ];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompanies::route('/'),
            // 'create' => Pages\CreateCompany::route('/create'),
            'edit' => Pages\EditCompany::route('/{record}/edit'),
        ];
    }    
}
