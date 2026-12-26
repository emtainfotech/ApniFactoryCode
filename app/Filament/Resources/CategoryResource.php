<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Filament\Resources\CategoryResource\RelationManagers;
use App\Models\Category;
use App\Models\MainCategory;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\FileUpload;
use Filament\Tables\Columns\ImageColumn;
use Filament\Resources\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Helper\Helper;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Filters;
class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static ?string $navigationIcon = 'heroicon-o-collection';
    protected static ?string $navigationGroup = 'Catalogue Management';
    protected static ?int $navigationSort = 0;
    protected static ?string $navigationBadgeTooltip = 'Number of pending orders';

    public static function getNavigationBadge(): ?string
    {
        $count = \Illuminate\Support\Facades\Cache::remember('admin_pending_categories_badge', 60, function () {
            return static::getModel()::where('adminstatus', 'pending')->count();
        });
        return 'Pending : ' . $count;
    }
    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning'; // Options: danger, gray, info, primary, success, warning
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')->required(),
                TextInput::make('title')->required(),
                Select::make('maincategory_id')
                    ->placeholder('Select a maincategory')
                    // ->options(MainCategory::all()->pluck('name', 'id'))
                    ->relationship("maincategory","name")->searchable(),
                Select::make('catalogue_type')
                    ->label('Product Process / Catalogue Template')
                    ->placeholder('Inherit from Main Category / Auto-detect')
                    ->options(\App\Services\CategoryTemplateService::catalogueTypeOptions())
                    ->helperText('Overrides Main Category template when set (e.g. Pipes & Fittings, Water Tanks, Paints).')
                    ->dehydrated(function () {
                        \App\Services\CategoryTemplateService::ensureSchemaColumnsExist();
                        return \Illuminate\Support\Facades\Schema::hasColumn('categories', 'catalogue_type');
                    }),
                FileUpload::make('image')
                                                ->label('Image')
                                                ->image()
                                                ->directory('category'),
                Select::make('status')
                    ->options([
                        'Active' => 'Active',
                        'Deactive' => 'Deactive',
                    ])
                    ->default('Active')
                    ->required(),
                Select::make('adminstatus')
                    ->options([
                        'approved' => 'approved',
                        'reject' => 'reject',
                        'pending' => 'pending'
                    ]),
                TextInput::make('adminmsg'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')->square(),
                Tables\Columns\TextColumn::make('name')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('maincategory.name'),
                Tables\Columns\BadgeColumn::make('resolved_catalogue_type')
                    ->label('Template')
                    ->getStateUsing(fn (Category $record): string => \App\Services\CategoryTemplateService::resolveCatalogueType((int) ($record->maincategory_id ?? 0), (int) $record->id, $record->maincategory?->name, $record->name))
                    ->enum([
                        'paints'              => 'Paints',
                        'pipes_fittings'      => 'Pipes & Fittings',
                        'water_tanks'         => 'Water Tanks',
                        'bath_fittings'       => 'Bath Fittings',
                        'adhesives_chemicals' => 'Adhesives',
                        'general'             => 'General',
                    ])
                    ->colors([
                        'primary'   => 'paints',
                        'success'   => 'pipes_fittings',
                        'info'      => 'water_tanks',
                        'warning'   => 'bath_fittings',
                        'secondary' => 'adhesives_chemicals',
                    ]),
                TextInputColumn::make('commission_rate')
                    ->label('Commission %')
                    ->type('number')
                    ->rules(['numeric', 'min:0', 'max:100'])
                    ->extraAttributes(['style' => 'max-width: 90px;'])
                    ->updateStateUsing(function (Category $record, $state) {
                        $record->commission_rate = ($state !== null && $state !== '') ? (float)$state : null;
                        $record->save();
                        app(\App\Services\PaintPricingService::class)->syncDisplayPricesForCommissionChange('category', $record->id, $record->commission_rate, true);
                        return $state;
                    }),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => fn ($state): bool => in_array(strtolower((string)$state), ['active', '1']),
                        'danger'  => fn ($state): bool => !in_array(strtolower((string)$state), ['active', '1']),
                    ]),
                TextInputColumn::make('sequence')
                ->type('number')
                ->extraAttributes([
                    'style' => 'max-width: 70px; white-space: normal;',
                ])
                ->rules(['numeric', 'min:0'])  // validation rules
                ->updateStateUsing(function (Category $record, $state) {
                    $record->sequence = $state;
                    $record->save();
                    return $state;
                }),
                Tables\Columns\TextColumn::make('adminstatus')->sortable(),
                Tables\Columns\TextColumn::make('created_at')->date(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                 Filters\SelectFilter::make('maincategory_id')   
                ->label('Main Category')
                 ->relationship("maincategory","name")
                 ->searchable(),
                Filters\SelectFilter::make('status')
                ->label('Status')
                    ->options([
                        '1' => 'Active',
                        '0' => 'Deactive',
                    ]),
                Filters\SelectFilter::make('adminstatus')
                    ->placeholder('Select a Admin Status')
                    ->options([
                        'approved' => 'approved',
                        'reject' => 'reject',
                        'pending' => 'pending'
                    ]),
            ])
            ->actions([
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
            RelationManagers\SubcategoriesRelationManager::class,
        ];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }    
}
