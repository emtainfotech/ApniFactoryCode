<?php
namespace App\Filament\Resources;

use App\Filament\Resources\BrandResource\Pages;
use App\Filament\Resources\BrandResource\RelationManagers;
use App\Models\Brand;
use App\Traits\WhatsappTraits;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;
use Filament\Tables\Actions\BulkAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Cache;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\FileUpload;
use App\Models\Company;
use App\Models\Category;
use DB;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Notifications\Notification;
use Filament\Tables\Filters;
use Filament\Forms\Get; // For reactive state state inspection
use Filament\Forms\Components\CheckboxList;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Forms\Components\ViewField; 
use Filament\Forms\Components\Toggle; 
class BrandResource extends Resource
{
    use WhatsappTraits;

    protected static ?string $model = Brand::class;

    public static function normalizeBrandType(string $type): string
    {
        $trimmed = trim($type);
        if (strcasecmp($trimmed, 'Unregistered') === 0 || strcasecmp($trimmed, 'Unregistred') === 0) {
            return 'Unregistred';
        }
        if (strcasecmp($trimmed, 'Registered') === 0) {
            return 'Registered';
        }
        if (strcasecmp($trimmed, 'Processing') === 0) {
            return 'Processing';
        }
        return $trimmed !== '' ? $trimmed : 'Processing';
    }

    /**
     * Apply an approval/status update to one or more Brand rows (optionally
     * including all category siblings sharing the same company + brand name),
     * bust the sidebar Processing badge cache, and notify sellers when approved.
     */
    public static function applyBrandDecision(
        iterable $brandRecords,
        string $type,
        ?int $status = null,
        ?string $adminResponse = null,
        bool $includeCompanySiblings = false
    ): array {
        $normalizedType = static::normalizeBrandType($type);
        $updatedRows = 0;
        $notifiedKeys = [];

        foreach ($brandRecords as $record) {
            if (!$record instanceof Brand) {
                continue;
            }

            $payload = ['type' => $normalizedType];
            if ($status !== null) {
                $payload['status'] = $status;
            }
            if ($adminResponse !== null && trim($adminResponse) !== '') {
                $payload['adminresponse'] = trim($adminResponse);
            }

            if ($includeCompanySiblings && !empty($record->company_id) && trim((string) $record->name) !== '') {
                $affected = Brand::where('company_id', $record->company_id)
                    ->where('name', $record->name)
                    ->update($payload);
                $updatedRows += max((int) $affected, 0);
            } else {
                $record->update($payload);
                $updatedRows++;
            }

            $dedupeKey = ($record->company_id ?: '0') . '|' . strtolower(trim((string) $record->name));
            if ($normalizedType === 'Registered' && !isset($notifiedKeys[$dedupeKey])) {
                $notifiedKeys[$dedupeKey] = true;
                $notificationService = app(\App\Services\NotificationService::class);
                $company = Company::find($record->company_id);
                $brandLogo = $notificationService->resolveBrandLogoPath($record, $company);

                try {
                    // 1. Customer Broadcast: New Brand Registered with Brand Logo & Target URL
                    $notificationService->sendBrandRegisteredNotification($record);
                } catch (\Throwable $e) {
                }

                try {
                    // 2. Targeted Seller In-App + Email/WhatsApp Notification
                    $sellerUserId = (int) ($record->user_id ?: ($company?->user_id ?? 0));
                    if ($sellerUserId > 0) {
                        $notificationService->send(
                            'seller',
                            $sellerUserId,
                            "Brand Approved & Registered: {$record->name}",
                            "Congratulations! Your brand '{$record->name}' has been approved by Admin and is now live on Apni Factory.",
                            [
                                'image'     => $brandLogo,
                                'screen'    => 'seller_brand',
                                'screenid'  => (string) $record->id,
                                'deep_link' => url('/seller/brand'),
                            ]
                        );
                    }
                } catch (\Throwable $e) {
                }

                try {
                    if ($company && !empty($company->mobile)) {
                        static::sendBrandApprovalWhatsappToSeller(
                            (string) $company->mobile,
                            (string) ($company->name ?? 'Seller'),
                            (string) ($record->name ?? 'Brand'),
                            'Registered / Approved'
                        );
                    }
                } catch (\Throwable $e) {
                }
            } elseif ($normalizedType !== 'Registered' && !isset($notifiedKeys[$dedupeKey])) {
                $notifiedKeys[$dedupeKey] = true;
                try {
                    $company = Company::find($record->company_id);
                    $sellerUserId = (int) ($record->user_id ?: ($company?->user_id ?? 0));
                    if ($sellerUserId > 0) {
                        $reasonNote = ($adminResponse !== null && trim($adminResponse) !== '')
                            ? " Remark: " . trim($adminResponse)
                            : '';
                        app(\App\Services\NotificationService::class)->send(
                            'seller',
                            $sellerUserId,
                            "Brand Status Updated ({$normalizedType}): {$record->name}",
                            "Your brand '{$record->name}' status was updated to {$normalizedType}.{$reasonNote}",
                            [
                                'screen'    => 'seller_brand',
                                'screenid'  => (string) $record->id,
                                'deep_link' => url('/seller/brand'),
                            ]
                        );
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        Cache::forget('admin_processing_brands_badge');

        return [
            'updated_rows' => $updatedRows,
            'distinct_brands' => count($notifiedKeys),
        ];
    }

    protected static ?string $navigationIcon = 'heroicon-o-collection';
    protected static ?string $navigationGroup = 'Catalogue Management';
    protected static ?int $navigationSort = 2;
    protected static ?string $navigationBadgeTooltip = 'Number of pending orders';

    public static function getNavigationBadge(): ?string
    {
        $count = \Illuminate\Support\Facades\Cache::remember('admin_processing_brands_badge', 60, function () {
            return static::getModel()::where('type', 'Processing')->count();
        });
        return 'Processing : ' . $count;
    }
    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning'; // Options: danger, gray, info, primary, success, warning
    }
    public static function form(Form $form): Form
{ 
     return $form
        ->schema([
            Forms\Components\Card::make()
                ->schema([
                    Select::make('company_id')
                        ->label('Company')
                        ->relationship('company_ineditpage', 'name') // Pulls Company Name, stores company_id
                        ->searchable()
                        ->preload()
                        ->required()->disabled(),
                ]),

            // SEPARATE SECTION: Custom view table placed right before the save buttons
            ViewField::make('company_brands_comparison')
                ->label('All Company Brands Comparison')
                ->view('filament.forms.components.company-brands-table') // Points to the blade view
                ->columnSpanFull(), // Forces the table to expand to full width
        ]);
}

public static function getEloquentQuery(): Builder
{
    return parent::getEloquentQuery()
        ->select('brands.*')
        ->groupBy('name');
}
public static function table(Table $table): Table
{
     return $table
        // ->modifyQueryUsing() has been removed from here completely
        ->columns([
            Tables\Columns\TextColumn::make('name')
                ->label('Brand Name')
                ->searchable()
                ->sortable(),
            // Company ID Column
            Tables\Columns\TextColumn::make('company.name')
                ->label('Company ID')
                ->sortable(),

            // Trademark Column
            Tables\Columns\TextColumn::make('maincategory.name')
                ->label('MainCategory')
                ->searchable(),
            BadgeColumn::make('type')
                ->label('Type')
                ->searchable()
                ->colors([
                    'warning' => 'Processing',   // Amber color
                    'success' => 'Registered',   // Green color
                    'danger'  => 'Unregistred',  // Red color
                ]),
            // Status Column (Renders a visual icon based on 1 or 0)
            Tables\Columns\IconColumn::make('status')
                ->label('Status')
                ->options([
                    'heroicon-o-check-circle' => fn ($state): bool => $state === 1,
                    'heroicon-o-x-circle' => fn ($state): bool => $state !== 1,
                ])
                ->colors([
                    'success' => fn ($state): bool => $state === 1,
                    'danger' => fn ($state): bool => $state !== 1,
                ]),
        ])
        ->filters([
            Filters\SelectFilter::make('company_id')   
                ->label('Company')
                 ->relationship("company","name")
                 ->searchable(),
            Filters\SelectFilter::make('category_id')
                ->label('Category')
                 ->relationship("category","name")
                 ->searchable(),  
            Filters\SelectFilter::make('type')
                ->placeholder('Select a type')
                ->options([
                    'Registered' => 'Registered',
                    'Processing' => 'Processing',
                    'Unregistred' => 'Unregistered',
                ])
                ->query(function (Builder $query, array $data): Builder {
                    $value = $data['value'] ?? null;
                    if (empty($value)) {
                        return $query;
                    }
                    if (in_array($value, ['Unregistred', 'Unregistered'], true)) {
                        return $query->whereIn('type', ['Unregistred', 'Unregistered']);
                    }
                    return $query->where('type', $value);
                }),
        ])
        ->actions([
            Tables\Actions\EditAction::make(),

        ])
        ->bulkActions([
            BulkAction::make('approveAndRegister')
                ->label('Approve & Register Selected')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Approve & Register Selected Brands')
                ->modalSubheading('All selected brands (including all their categories for each company) will be marked as Registered and Active.')
                ->modalButton('Approve & Register')
                ->form([
                    TextInput::make('adminresponse')
                        ->label('Admin Remark (Optional)')
                        ->placeholder('e.g. Approved & Verified'),
                ])
                ->action(function (Collection $records, array $data): void {
                    $result = static::applyBrandDecision(
                        $records,
                        'Registered',
                        1,
                        $data['adminresponse'] ?? null,
                        true
                    );

                    Notification::make()
                        ->title('Brands Approved & Registered!')
                        ->body("{$result['updated_rows']} brand entry/entries marked as Registered and Active.")
                        ->success()
                        ->send();
                })
                ->deselectRecordsAfterCompletion(),

            BulkAction::make('bulkUpdateBrandStatus')
                ->label('Update Brand Approval Status')
                ->icon('heroicon-o-adjustments')
                ->color('primary')
                ->form([
                    Select::make('type')
                        ->label('Approval Type')
                        ->options([
                            'Registered' => 'Registered (Approved)',
                            'Processing' => 'Processing (Pending Review)',
                            'Unregistred' => 'Unregistered / Rejected',
                        ])
                        ->required(),
                    Select::make('status')
                        ->label('Visibility Status')
                        ->options([
                            1 => 'Active (1)',
                            0 => 'Inactive (0)',
                        ])
                        ->default(1)
                        ->required(),
                    TextInput::make('adminresponse')
                        ->label('Admin Remark (Optional)')
                        ->placeholder('Optional note visible to seller'),
                ])
                ->action(function (Collection $records, array $data): void {
                    $result = static::applyBrandDecision(
                        $records,
                        (string) $data['type'],
                        (int) $data['status'],
                        $data['adminresponse'] ?? null,
                        true
                    );

                    Notification::make()
                        ->title('Brand Approval Status Updated')
                        ->body("{$result['updated_rows']} brand entry/entries updated to {$data['type']}.")
                        ->success()
                        ->send();
                })
                ->deselectRecordsAfterCompletion(),

            Tables\Actions\DeleteBulkAction::make(),
        ]);
}

    public static function getRelations(): array
    {
        return [
            //
        ];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBrands::route('/'),
            'create' => Pages\CreateBrand::route('/create'),
            'edit' => Pages\EditBrand::route('/{record}/edit'),
        ];
    }    
public function getCachedTabs(): array
{
    return $this->getTabs();
}
}
