<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\RelationManagers;
use App\Models\Product;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\FileUpload;
use Filament\Tables\Columns\ImageColumn;
use App\Models\SubCatgory;
use App\Models\Category;
use App\Models\Company;
use App\Models\MainCategory;
use App\Models\BoxPacking;
use App\Models\Brand;
use App\Models\Size;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Str;
use Filament\Forms\Components\RichEditor;
use App\Models\ShadeCard;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters;
class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-collection';
    protected static ?string $navigationGroup = 'Catalogue Management';
    protected static ?int $navigationSort = 1;
    protected static ?string $navigationBadgeTooltip = 'Number of pending orders';

    public static function getNavigationBadge(): ?string
    {
        $count = \Illuminate\Support\Facades\Cache::remember('admin_active_products_badge', 60, function () {
            return static::getModel()::whereIn('status', ['Active', '1'])->count();
        });
        return 'Active : ' . (string) $count;
    }
    public static function getNavigationBadgeColor(): ?string
    {
        return 'success'; // Options: danger, gray, info, primary, success, warning
    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                 TextInput::make('product_id')->default(fn () => (Product::max('id') ?? 0) + 1),
                Select::make('user_id')
                    ->relationship("user","name")
                ->required()
                ->default(auth()->id()),  
                  Select::make('maincategory_id')
                    ->placeholder('Select a maincategory') 
                    ->relationship("maincategory","name")
                    //->options(MainCategory::all()->pluck('name', 'id'))
                    ->searchable()
                    ->reactive()
                    ->afterStateUpdated(fn (callable $set) => $set('category_id', null)),
                 Select::make('category_id')
                    ->placeholder('Select a category')
                    ->options(function (callable $get){     
                                                    $cityst = Category::where('maincategory_id', $get('maincategory_id'))->pluck('name','id');
                                                    if(!$cityst){
                                                        return Category::all()->pluck('name','id');
                                                    }
                                                     return $cityst;
                                                })
                    ->reactive()
                    ->afterStateUpdated(fn (callable $set) => $set('subcategory_id', null))
                    ->searchable(),
                 Select::make('subcategory_id')
                    ->label('Subcategory')
                    ->placeholder('Select a sub-category')
                    ->options(function (callable $get){
                        $catId = $get('category_id');
                        if (!$catId) {
                            return SubCatgory::pluck('name', 'id');
                        }
                        return SubCatgory::where('category_id', $catId)
                            ->orWhere('cid', $catId)
                            ->pluck('name', 'id');
                    })
                    ->searchable(),
                    Select::make('brand')
                    ->placeholder('Select a Brand')
                    ->relationship("brand","name")
                    ->searchable()
                    ->reactive(),
                TextInput::make('name')->required()->lazy()
                ->afterStateUpdated(fn (string $context, $state, callable $set) => $context === 'create' ? $set('slug', Str::slug($state)) : null),
                TextInput::make('title')->required(),
                Select::make('status')
                    ->placeholder('Select a status')
                    ->options([
                        '1' => 'Active',
                        '0' => 'Deactive',
                    ]),
                Select::make('tax')
                    ->placeholder('Select a Tax')
                    ->options([
                        '18' => '18%',
                        '20' => '20%',
                    ]),
                     TextInput::make('hsncode'),
                FileUpload::make('image')->label('Primary Image')
                                                ->directory('product'),
                FileUpload::make('multipleimages')
                    ->label('Gallery Images (Multiple Photos)')
                    ->directory('product')
                    ->multiple()
                    ->image()
                    ->afterStateHydrated(function ($component, $state) {
                        if (is_string($state)) {
                            $component->state(json_decode($state, true) ?: []);
                        }
                    })
                    ->dehydrateStateUsing(function ($state) {
                        return is_array($state) ? json_encode(array_values(array_filter($state))) : $state;
                    }),
                FileUpload::make('home_image')
                    ->label('Home Screen Display Image (Optional)')
                    ->directory('product')
                    ->image()
                    ->helperText('Specific image shown on the mobile app Home Screen card. Leave empty to use Primary Image.'),
                Forms\Components\Toggle::make('show_on_home')
                    ->label('Display Product on Home Screen')
                    ->default(true)
                    ->helperText('Whether this product is featured and visible on the customer home screen feed.'),
                RichEditor::make('description'),
                TextInput::make('slug')->disabled()
                                    ->required()
                                    ->unique(Product::class, 'slug', ignoreRecord: true),
                Forms\Components\Section::make('Category Process & Technical Specifications')
                    ->description('Adapts automatically from Main Category / Category (CPVC/SWR/Eco-Drain Pipes & Fittings, Tirpal, Solvent/Lubricant, or Paints).')
                    ->schema([
                        Select::make('catalogue_type')
                            ->label('Product Catalogue Template')
                            ->options(\App\Services\CategoryTemplateService::catalogueTypeOptions())
                            ->placeholder('Auto-resolved from Category / Main Category')
                            ->reactive()
                            ->dehydrated(function () {
                                \App\Services\CategoryTemplateService::ensureSchemaColumnsExist();
                                return \Illuminate\Support\Facades\Schema::hasColumn('products', 'catalogue_type');
                            }),
                        Forms\Components\KeyValue::make('category_specifications')
                            ->label('Category Technical Specifications (e.g. pipe_system, pressure_class, isi_standard, length_spec)')
                            ->keyLabel('Spec Key')
                            ->valueLabel('Spec Value')
                            ->addButtonLabel('Add Specification')
                            ->dehydrated(function () {
                                \App\Services\CategoryTemplateService::ensureSchemaColumnsExist();
                                return \Illuminate\Support\Facades\Schema::hasColumn('products', 'category_specifications');
                            }),
                    ])
                    ->columns(1),
                Forms\Components\Section::make('Shade Groups & Pricing Matrix')
                    ->description('Seller-style group-wise pricing matrix with shade assignment, GST calculation, and pack size controls.')
                    ->schema([
                        Forms\Components\ViewField::make('shade_groups_matrix')
                            ->view('filament.forms.components.product-shade-groups-matrix')
                            ->dehydrated(false)
                            ->visible(fn ($livewire) => $livewire instanceof Pages\EditProduct),
                        Forms\Components\Placeholder::make('shade_groups_create_notice')
                            ->label('Shade Groups & Pricing')
                            ->content('Save basic product details first to configure shade groups, pack sizes, and group-wise pricing.')
                            ->visible(fn ($livewire) => $livewire instanceof Pages\CreateProduct),
                    ])
                    ->columns(1),
               //   Forms\Components\Section::make('Product Shade Cards')
                            //             ->schema([
                            //                   Select::make('shadecard')
                            //                 ->placeholder('Select a Shades')
                            //                 ->options(function (callable $get){
                            //                                                 $cityst1 = ShadeCard::where('subcategoryid', $get('cid'))->pluck('name','id');
                            //                                                 if(!$cityst1){
                            //                                                     return ShadeCard::all()->pluck('name','id');
                            //                                                 }
                            //                                                  return $cityst1;
                            //                                             })
                            //                 ->searchable()
                            //                 ->multiple()
                                            
                            //             ])
                                       
                            // ->collapsible()
                            // ->columns(1),
                           
            ]);
    }
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['brand', 'category', 'user.company'])
            ->withCount(['variants', 'listings']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')->square()->getStateUsing(fn ($record) => !empty($record->home_image) ? $record->home_image : (!empty($record->image) ? $record->image : ($record->multipleimages[0] ?? null))),
                Tables\Columns\TextColumn::make('name')->sortable()->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('brand.name')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('category.name')->sortable()->searchable(),
                Tables\Columns\BadgeColumn::make('variants_count')
                    ->label('Variants')
                    ->colors(['primary']),
                Tables\Columns\BadgeColumn::make('listings_count')
                    ->label('Seller SKUs')
                    ->colors(['success']),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => fn ($state): bool => in_array(strtolower((string)$state), ['active', '1']),
                        'danger'  => fn ($state): bool => !in_array(strtolower((string)$state), ['active', '1']),
                    ]),
                Tables\Columns\TextColumn::make('user.company.name')->label('Owner Company')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('updated_at')->dateTime()->label('Updated'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Filters\SelectFilter::make('Company Name')
                ->options(fn () => \Illuminate\Support\Facades\Cache::remember('filament_companies_pluck', 300, fn () => Company::pluck('name', 'id')))
                ->query(function (Builder $query, array $data): Builder {
                    if (empty($data['value'])) { // Check if a value is selected
                        return $query;
                    }
                    return $query->whereHas('user.company', function (Builder $companyQuery) use ($data) {
                        $companyQuery->where('id', $data['value']); // Filter based on company id
                    });
                }),
                 Filters\SelectFilter::make('brand_id')
                ->label('Search By Brand')
                ->options(fn () => \Illuminate\Support\Facades\Cache::remember('filament_brands_pluck', 300, fn () => Brand::orderBy('name')->pluck('name', 'id')))
                ->searchable(),
                 Filters\SelectFilter::make('category_id')
                ->label('Search By Category')
                ->options(fn () => \Illuminate\Support\Facades\Cache::remember('filament_categories_pluck', 300, fn () => Category::orderBy('name')->pluck('name', 'id')))
                ->searchable(),
                 Filters\SelectFilter::make('status')
                ->label('Status')
                ->options([
                        'Active' => 'Active',
                        'Deactive' => 'Deactive',
                ])
                ->query(function (Builder $query, array $data): Builder {
                    if (empty($data['value'])) {
                        return $query;
                    }
                    if ($data['value'] === 'Active') {
                        return $query->whereIn('status', ['Active', '1']);
                    }
                    return $query->whereNotIn('status', ['Active', '1']);
                })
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
            RelationManagers\VariantsRelationManager::class,
            RelationManagers\SellerListingsRelationManager::class,
        ];
    }
   
    public static function canCreate(): bool
    {
        return true;
    }
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }    
}
