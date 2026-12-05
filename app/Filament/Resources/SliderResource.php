<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SliderResource\Pages;
use App\Models\Slider;
use Carbon\Carbon;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;

class SliderResource extends Resource
{
    protected static ?string $model = Slider::class;

    protected static ?string $navigationIcon = 'heroicon-o-photograph';
    protected static ?string $navigationLabel = 'Banners & Sliders';
    protected static ?string $modelLabel = 'Home Banner / Slider';
    protected static ?string $pluralModelLabel = 'Home Banners & Sliders';
    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        try {
            return (string) Cache::remember('admin_active_sliders_badge', 60, function () {
                return static::getModel()::whereIn('status', ['Active', 'active', '1'])->count();
            });
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('1. Slider Slot, Image Size & Schedule')
                    ->description('Manage both Home Screen sliders from this single page: Starting Hero Slider (1200 × 500 px) and Advertisement Banner below Top Products (1200 × 360 px).')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('placement')
                                    ->label('Banner Slot / Placement')
                                    ->options(Slider::placementOptions())
                                    ->default(Slider::PLACEMENT_TOP_HERO)
                                    ->required()
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set) {
                                        $set('recommended_size', Slider::recommendedSizeForPlacement($state));
                                    }),

                                Placeholder::make('size_specification')
                                    ->label('Recommended Banner Image Size')
                                    ->content(function ($get) {
                                        $placement = $get('placement') ?: Slider::PLACEMENT_TOP_HERO;
                                        $size = Slider::recommendedSizeForPlacement($placement);
                                        $slotDesc = $placement === Slider::PLACEMENT_BELOW_TOP_PRODUCTS
                                            ? 'Displays below "Top Products to Explore" on Home Screen (Aspect 10:3)'
                                            : 'Displays at top Starting Hero section on Home Screen (Aspect 12:5)';

                                        return new HtmlString(
                                            '<div style="padding:8px 12px;border-radius:8px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-weight:600;">'
                                            . e($size) . ' &middot; ' . e($slotDesc)
                                            . '</div>'
                                        );
                                    }),
                            ]),

                        TextInput::make('recommended_size')
                            ->label('Saved Image Size Spec')
                            ->default(Slider::SIZE_TOP_HERO)
                            ->disabled()
                            ->dehydrated(true)
                            ->helperText('Automatically matched to the chosen placement slot.'),

                        Grid::make(3)
                            ->schema([
                                TextInput::make('title')
                                    ->label('Banner Title')
                                    ->required()
                                    ->maxLength(100)
                                    ->columnSpan(2),

                                TextInput::make('sequence')
                                    ->label('Display Sequence')
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(0)
                                    ->required()
                                    ->helperText('Lower numbers display first (1, 2, 3...)'),
                            ]),

                        FileUpload::make('image')
                            ->label('Banner / Advertisement Image')
                            ->image()
                            ->directory('silder')
                            ->required()
                            ->helperText(function ($get) {
                                $placement = $get('placement') ?: Slider::PLACEMENT_TOP_HERO;
                                return 'Upload crisp JPG/PNG/WebP in ' . Slider::recommendedSizeForPlacement($placement) . ' for zero cropping.';
                            }),

                        Grid::make(3)
                            ->schema([
                                Toggle::make('status')
                                    ->label('Active Status')
                                    ->default(true)
                                    ->formatStateUsing(fn ($state): bool => in_array((string) $state, ['Active', 'active', '1', 'true', ''], true))
                                    ->dehydrateStateUsing(fn ($state): string => $state ? 'Active' : 'Deactive')
                                    ->helperText('Toggle Active / Deactive visibility in app.'),

                                DateTimePicker::make('starts_at')
                                    ->label('Active From (Time Frame Start)')
                                    ->nullable()
                                    ->helperText('Leave empty for immediate start.'),

                                DateTimePicker::make('ends_at')
                                    ->label('Active Until (Time Frame End)')
                                    ->nullable()
                                    ->helperText('Leave empty for no expiry.'),
                            ]),
                    ]),

                Section::make('2. Clickable Target & CTA Link Generator')
                    ->description('Choose a destination type and entity to automatically generate a clickable CTA link, or enter a custom URL.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('target_type')
                                    ->label('Target Link Generator — Destination Type')
                                    ->options(Slider::targetTypeOptions())
                                    ->default('none')
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set) {
                                        $set('target_id', null);
                                        $set('target_label', null);
                                        if ($state === 'none' || empty($state)) {
                                            $set('cta_link', '');
                                        } elseif ($state !== 'custom_url') {
                                            $set('cta_link', '');
                                        }
                                    }),

                                Select::make('target_id')
                                    ->label('Target Entity (Auto-generates CTA Link)')
                                    ->searchable()
                                    ->reactive()
                                    ->options(fn ($get) => Slider::targetEntityOptions($get('target_type')))
                                    ->hidden(fn ($get) => in_array($get('target_type'), [null, '', 'none', 'custom_url'], true))
                                    ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                        $type = $get('target_type');
                                        $generated = Slider::generateCtaLink($type, $state);
                                        $label = Slider::resolveTargetLabel($type, $state);
                                        $set('cta_link', $generated);
                                        $set('target_label', $label);
                                        if ($type === 'company' && !empty($state)) {
                                            $set('company_id', (int) $state);
                                        }
                                    }),
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('cta_link')
                                    ->label('Generated CTA / Targeted Link')
                                    ->maxLength(500)
                                    ->reactive()
                                    ->placeholder('apnifactory://company/12 or https://...')
                                    ->helperText('Auto-generated when Target Type + Target Entity are picked, or type any https:// link.'),

                                TextInput::make('cta_text')
                                    ->label('CTA Button Label (Optional)')
                                    ->maxLength(80)
                                    ->placeholder('e.g. Explore Factory, Shop Now, Grab Deal')
                                    ->helperText('Optional pill label shown on clickable banner.'),
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('target_label')
                                    ->label('Resolved Target Name')
                                    ->maxLength(255)
                                    ->disabled()
                                    ->dehydrated(true),

                                Select::make('company_id')
                                    ->label('Associated Company (Optional)')
                                    ->relationship('company', 'name')
                                    ->searchable()
                                    ->nullable(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sequence', 'asc')
            ->columns([
                ImageColumn::make('image')
                    ->label('Banner')
                    ->width(96)
                    ->height(42),

                TextColumn::make('title')
                    ->label('Title & Size')
                    ->searchable()
                    ->limit(28)
                    ->description(fn (Slider $record): string => $record->recommended_size ?: Slider::recommendedSizeForPlacement($record->placement)),

                BadgeColumn::make('placement')
                    ->label('Slot Placement')
                    ->formatStateUsing(fn (?string $state): string => $state === Slider::PLACEMENT_BELOW_TOP_PRODUCTS
                        ? 'Below Top Products (1200×360)'
                        : 'Starting Hero (1200×500)')
                    ->colors([
                        'primary' => Slider::PLACEMENT_TOP_HERO,
                        'warning' => Slider::PLACEMENT_BELOW_TOP_PRODUCTS,
                    ]),

                TextInputColumn::make('sequence')
                    ->label('Seq')
                    ->type('number')
                    ->rules(['numeric', 'min:0'])
                    ->extraAttributes([
                        'style' => 'max-width: 72px;',
                    ])
                    ->updateStateUsing(function (Slider $record, $state) {
                        $record->sequence = (int) ($state ?? 0);
                        $record->save();
                        return $record->sequence;
                    }),

                ToggleColumn::make('status')
                    ->label('Active')
                    ->getStateUsing(fn (Slider $record): bool => $record->isActiveStatus())
                    ->updateStateUsing(function (Slider $record, bool $state) {
                        $record->status = $state ? 'Active' : 'Deactive';
                        $record->save();
                        return $state;
                    }),

                TextColumn::make('cta_link')
                    ->label('CTA / Target Link')
                    ->limit(32)
                    ->default('—')
                    ->description(fn (Slider $record): ?string => $record->target_label ?: $record->cta_text),

                TextColumn::make('ends_at')
                    ->label('Time Frame')
                    ->formatStateUsing(function (Slider $record): string {
                        $start = $record->starts_at ?: ($record->startdate ? Carbon::parse($record->startdate) : null);
                        $end = $record->ends_at ?: ($record->enddate ? Carbon::parse($record->enddate)->endOfDay() : null);
                        $startStr = $start ? $start->format('d M y') : 'Now';
                        $endStr = $end ? $end->format('d M y H:i') : 'No Expiry';
                        return $startStr . ' → ' . $endStr;
                    })
                    ->extraAttributes(function (Slider $record) {
                        $end = $record->ends_at ?: ($record->enddate ? Carbon::parse($record->enddate)->endOfDay() : null);
                        if ($end && $end->isPast()) {
                            return ['style' => 'background-color:#fee2e2;color:#991b1b;font-weight:600;'];
                        }
                        return [];
                    }),
            ])
            ->filters([
                Filters\SelectFilter::make('placement')
                    ->label('Banner Slot')
                    ->options([
                        Slider::PLACEMENT_TOP_HERO => 'Starting Hero Slider (1200×500)',
                        Slider::PLACEMENT_BELOW_TOP_PRODUCTS => 'Below Top Products (1200×360)',
                    ]),
                Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'Active' => 'Active',
                        'Deactive' => 'Deactive',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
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
            'index' => Pages\ListSliders::route('/'),
            'create' => Pages\CreateSlider::route('/create'),
            'edit' => Pages\EditSlider::route('/{record}/edit'),
        ];
    }
}
