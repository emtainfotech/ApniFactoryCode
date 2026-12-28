<?php

namespace App\Services;

use App\Models\BoxPacking;
use App\Models\Category;
use App\Models\MainCategory;
use Illuminate\Support\Facades\Schema;

class CategoryTemplateService
{
    public const TYPE_PAINTS = 'paints';
    public const TYPE_PIPES_FITTINGS = 'pipes_fittings';
    public const TYPE_TIRPAL = 'tirpal_tarpaulin';
    public const TYPE_ADHESIVES_CHEMICALS = 'adhesives_chemicals';
    public const TYPE_GENERAL = 'general';

    protected static bool $schemaEnsured = false;

    /**
     * Self-healing schema check so category template and structured variant columns
     * exist in production even before manual `php artisan migrate`.
     */
    public static function ensureSchemaColumnsExist(): void
    {
        if (self::$schemaEnsured) {
            return;
        }
        self::$schemaEnsured = true;

        try {
            if (!Schema::hasTable('categories')) {
                return;
            }
            if (!Schema::hasColumn('main_categories', 'catalogue_type') ||
                !Schema::hasColumn('categories', 'catalogue_type') ||
                !Schema::hasColumn('products', 'category_specifications') ||
                !Schema::hasColumn('product_attributes', 'variant_label')) {
                $migration = include base_path('database/migrations/2026_12_26_100001_add_category_template_and_variant_fields.php');
                if (is_object($migration) && method_exists($migration, 'up')) {
                    $migration->up();
                }
            }
        } catch (\Throwable $e) {
        }
    }

    /**
     * Resolve compatible status value for tables that are int(11) (1/0) in production MySQL
     * and enum('Active','Deactive') in fresh migration schemas / SQLite tests.
     *
     * @return int|string
     */
    public static function resolveTableStatusValue(string $table, bool $active = true)
    {
        try {
            $driver = \Illuminate\Support\Facades\DB::getDriverName();
            if ($driver === 'mysql') {
                $col = \Illuminate\Support\Facades\DB::selectOne("SHOW COLUMNS FROM `{$table}` LIKE 'status'");
                $type = strtolower((string) ($col->Type ?? ''));
                if ($type !== '' && str_contains($type, 'enum(')) {
                    return $active ? 'Active' : 'Deactive';
                }
                if ($type !== '' && preg_match('/int|bit|bool/', $type)) {
                    return $active ? 1 : 0;
                }
            }

            if ($driver === 'sqlite') {
                $cols = \Illuminate\Support\Facades\DB::select("PRAGMA table_info('{$table}')");
                foreach ($cols as $c) {
                    if (strtolower((string) ($c->name ?? '')) === 'status') {
                        $type = strtolower((string) ($c->type ?? ''));
                        if (preg_match('/int|bool/', $type)) {
                            return $active ? 1 : 0;
                        }
                        return $active ? 'Active' : 'Deactive';
                    }
                }
            }

            $schemaType = strtolower((string) Schema::getColumnType($table, 'status'));
            if (in_array($schemaType, ['integer', 'int', 'bigint', 'smallint', 'tinyint', 'boolean'], true)) {
                return $active ? 1 : 0;
            }
        } catch (\Throwable $e) {
        }

        return $active ? 'Active' : 'Deactive';
    }

    /**
     * Human-readable labels for Admin Filament & Seller UI selectors.
     *
     * @return array<string, string>
     */
    public static function catalogueTypeOptions(): array
    {
        return [
            self::TYPE_PAINTS              => 'Paints & Coatings (Shade Cards & Pack Litres)',
            self::TYPE_PIPES_FITTINGS      => 'Pipes & Fittings (CPVC, SWR & Eco-Drain)',
            self::TYPE_TIRPAL              => 'Tirpal / Tarpaulin (Cut Sizes Ft × Ft, Area Sq.Ft & GSM)',
            self::TYPE_ADHESIVES_CHEMICALS => 'CPVC Solvent Cement, PTFE Tape & Rubber Lubricant',
            self::TYPE_GENERAL             => 'General Hardware & Industrial',
        ];
    }

    /**
     * Resolve effective catalogue_type from explicit category setting, parent main category setting,
     * or keyword fallback on Category / MainCategory names.
     */
    public static function resolveCatalogueType(
        ?int $mainCategoryId = null,
        ?int $categoryId = null,
        ?string $mainCatName = null,
        ?string $catName = null,
        ?string $explicitType = null
    ): string {
        $valid = array_keys(self::catalogueTypeOptions());
        if ($explicitType !== null && trim($explicitType) !== '' && in_array(trim($explicitType), $valid, true)) {
            return trim($explicitType);
        }

        if ($categoryId && $categoryId > 0) {
            try {
                $cat = Category::find($categoryId);
                if ($cat) {
                    if (Schema::hasColumn('categories', 'catalogue_type') && !empty($cat->catalogue_type) && in_array($cat->catalogue_type, $valid, true)) {
                        return $cat->catalogue_type;
                    }
                    $catName = $catName ?: $cat->name;
                    $mainCategoryId = $mainCategoryId ?: (int) ($cat->maincategory_id ?? 0);
                }
            } catch (\Throwable $e) {
            }
        }

        if ($mainCategoryId && $mainCategoryId > 0) {
            try {
                $mainCat = MainCategory::find($mainCategoryId);
                if ($mainCat) {
                    if (Schema::hasColumn('main_categories', 'catalogue_type') && !empty($mainCat->catalogue_type) && in_array($mainCat->catalogue_type, $valid, true)) {
                        return $mainCat->catalogue_type;
                    }
                    $mainCatName = $mainCatName ?: $mainCat->name;
                }
            } catch (\Throwable $e) {
            }
        }

        $haystack = strtolower(trim(($catName ?? '') . ' ' . ($mainCatName ?? '')));
        if ($haystack !== '') {
            if (preg_match('/\b(tirpal|tarpaulin|silpaulin|pond\s*liner|biofloc|shade\s*net|canvas\s*sheet|uv\s*film)\b/i', $haystack)) {
                return self::TYPE_TIRPAL;
            }
            if (preg_match('/\b(solvent\s*cement|rubber\s*lubricant|sealant|ptfe|thread\s*sealant)\b/i', $haystack)) {
                return self::TYPE_ADHESIVES_CHEMICALS;
            }
            if (preg_match('/\b(pipe|pipes|fitting|fittings|cpvc|swr|eco[\s\-]*drain|ecodrain|underground\s*drainage|plumbing|drainage|superfit|selfit|ringfit|aqua\s*fitting|ball\s*valve|concealed\s*cock|non\s*return|elbow|tee|coupler|reducer|mta|fta|nahani|floor\s*trap|gully\s*trap|pan\s*connector|vent\s*cowl|pipe\s*clip|drainage\s*cover|screen\s*filter)\b/i', $haystack)) {
                return self::TYPE_PIPES_FITTINGS;
            }
        }

        return self::TYPE_PAINTS;
    }

    /**
     * Resolve template config payload for Seller Panel / Admin Panel / API.
     */
    public static function resolveConfigForCategory(
        ?int $mainCategoryId = null,
        ?int $categoryId = null,
        ?string $mainCatName = null,
        ?string $catName = null,
        ?string $explicitType = null
    ): array {
        $type = self::resolveCatalogueType($mainCategoryId, $categoryId, $mainCatName, $catName, $explicitType);
        return self::getTemplateConfig($type);
    }

    /**
     * Master template definition per catalogue type:
     *   1. CPVC Pipes & Fittings (IS 15778 / IS 17546 / ASTM F441 / ASTM D2846 / F439)
     *   2. SWR Drainage System (IS 13592 / IS 14735 Superfit 'O' Ring, Selfit & Aqua)
     *   3. ECO-DRAIN & uPVC Underground Drainage System
     */
    public static function getTemplateConfig(string $catalogueType): array
    {
        return match ($catalogueType) {
            self::TYPE_PIPES_FITTINGS => [
                'catalogue_type'  => self::TYPE_PIPES_FITTINGS,
                'label'           => 'Pipes & Fittings (CPVC, SWR & Eco-Drain)',
                'badge_text'      => 'PIPES & FITTINGS',
                'supports_shades' => false,
                'ui_labels'       => [
                    'variant_section_title' => 'Pipe / Fitting Sizes & Std. Pkg. Matrix',
                    'size_label'            => 'Size (Inch)',
                    'size_mm_label'         => 'Size (mm)',
                    'pcs_label'             => 'Std. Pkg. (Pcs)',
                    'spec_label'            => 'Class / SDR / Length',
                    'code_label'            => 'HSN / Item Code',
                    'color_finish_label'    => 'Color / System Finish',
                    'add_variant_btn'       => 'Add Size Row',
                ],
                'finish_options' => [
                    'Cream / Ivory (CPVC)',
                    'Grey (SWR Superfit / Selfit)',
                    'Aqua Grey / White (Aqua SWR)',
                    'Orange / Terracotta (Eco-Drain)',
                    'Brass Insert Threaded (CPVC Brass)',
                ],
                'spec_fields' => [
                    [
                        'key'     => 'pipe_system',
                        'label'   => 'Pipe System',
                        'type'    => 'select',
                        'options' => [
                            'CPVC Plumbing System (Hot & Cold Water)',
                            "SWR Superfit ('O' Ring) Drainage System",
                            'SWR Selfit Drainage System',
                            "Aqua SWR Fittings ('O' Ring / Selfit)",
                            'Common SWR Traps, Jalis & Floor Drains',
                            'Eco-Drain Underground Drainage System',
                            "uPVC Underground Drainage ('O' Ring / Selfit)",
                            'CPVC Valves, Concealed Cocks & Accessories',
                        ],
                    ],
                    [
                        'key'     => 'pressure_class',
                        'label'   => 'Class / SDR / Schedule',
                        'type'    => 'select',
                        'options' => [
                            'SDR-11',
                            'SDR-13.5',
                            'SCH-40',
                            'SCH-80',
                            'Type A (4 kg)',
                            'Type B (6 kg)',
                            'Standard (2.5 kg)',
                            'Special HI-TECH Compound (Eco-Drain)',
                        ],
                    ],
                    [
                        'key'     => 'joint_type',
                        'label'   => 'Socket / Joint Type',
                        'type'    => 'select',
                        'options' => [
                            'Single Socket',
                            'Double Socket',
                            'Selfit Socket',
                            "'O' Ring / Superfit (Rubber Ring)",
                            'Socket Type (Solvent Weld)',
                            'Plastic Threaded (MTA / FTA / THxTH / THxST / THxSPG)',
                            'Brass Insert Threaded',
                            'Fabricated / Cavity Hole / Plain End',
                            'Quarter Turn / Full Turn',
                        ],
                    ],
                    [
                        'key'     => 'length_spec',
                        'label'   => 'Standard Length / Height',
                        'type'    => 'select',
                        'options' => [
                            'N/A (Fitting / Valve / Trap)',
                            '3 Metre',
                            '5 Metre',
                            '6 Metre',
                            '10 ft',
                            '6 ft',
                            '4 ft',
                            '3 ft',
                            '2 ft',
                            '1 1/2 Feet (460mm) / 2 Feet (600mm) / 3 Feet (915mm)',
                            '4" Height / 6" Height / 7" Height',
                        ],
                    ],
                    [
                        'key'     => 'isi_standard',
                        'label'   => 'IS / ASTM Standard',
                        'type'    => 'select',
                        'options' => [
                            'IS 15778 (CPVC Pipes SDR-11 & SDR-13.5)',
                            'IS 17546 / ASTM D 2846 (CPVC SDR-11 Fittings)',
                            'ASTM F 441 / ASTM F 439 (CPVC SCH-40 & SCH-80)',
                            'IS 13592 (Superfit SWR Pipes)',
                            'IS 14735 (Superfit \'O\' Ring & Selfit SWR Fittings)',
                            'Special HI-TECH Compound (Eco-Drain)',
                        ],
                    ],
                    [
                        'key'     => 'door_jali_option',
                        'label'   => 'Door / Jali / Configuration',
                        'type'    => 'select',
                        'options' => [
                            'Plain / Standard',
                            'With Door',
                            'Without Door',
                            'With Jali',
                            'Without Jali',
                            'With 40mm Inlet',
                            'With Top Tile Set / Without Top Tile Set',
                            '18mm Offset / 40mm Offset / Straight',
                        ],
                    ],
                    [
                        'key'     => 'hsn_code',
                        'label'   => 'HSN Code',
                        'type'    => 'select',
                        'options' => [
                            '39172390 (CPVC / SWR / Eco-Drain Pipes & Waste Pipe)',
                            '39174000 (CPVC / SWR / Eco-Drain Fittings)',
                            '39172310 (Pan Connectors)',
                            '84818090 (Ball Valve / Concealed Cock)',
                            '84248100 (Y-Type Screen Filter)',
                            '39231090 (Drainage Cover)',
                        ],
                    ],
                    [
                        'key'     => 'finish_color',
                        'label'   => 'Pipe / Fitting Color',
                        'type'    => 'select',
                        'options' => [
                            'Cream / Ivory (CPVC)',
                            'Grey (SWR)',
                            'Aqua Grey / White (Aqua)',
                            'Orange / Terracotta (Eco-Drain)',
                            'White & Brass Insert',
                        ],
                    ],
                ],
                'preset_groups' => [
                    'cpvc_sdr_pipes' => [
                        'label' => '+ CPVC Pipes SDR-11 / SDR-13.5 (1/2" to 2")',
                        'items' => [
                            ['inch' => '1/2"', 'mm' => '15 mm', 'pcs' => 50, 'spec' => 'SDR-11 (3m / 5m)'],
                            ['inch' => '3/4"', 'mm' => '20 mm', 'pcs' => 50, 'spec' => 'SDR-11 (3m / 5m)'],
                            ['inch' => '1"', 'mm' => '25 mm', 'pcs' => 25, 'spec' => 'SDR-11 (3m / 5m)'],
                            ['inch' => '1 1/4"', 'mm' => '32 mm', 'pcs' => 20, 'spec' => 'SDR-11 (3m / 5m)'],
                            ['inch' => '1 1/2"', 'mm' => '40 mm', 'pcs' => 10, 'spec' => 'SDR-11 (3m / 5m)'],
                            ['inch' => '2"', 'mm' => '50 mm', 'pcs' => 10, 'spec' => 'SDR-11 (3m / 5m)'],
                        ],
                    ],
                    'cpvc_sch_pipes' => [
                        'label' => '+ CPVC Pipes SCH-40 / SCH-80 (2 1/2" to 4")',
                        'items' => [
                            ['inch' => '2 1/2"', 'mm' => '65 mm', 'pcs' => 5, 'spec' => 'SCH-40 / SCH-80 (3m / 5m)'],
                            ['inch' => '3"', 'mm' => '80 mm', 'pcs' => 3, 'spec' => 'SCH-40 / SCH-80 (3m / 5m)'],
                            ['inch' => '4"', 'mm' => '100 mm', 'pcs' => 2, 'spec' => 'SCH-40 / SCH-80 (3m / 5m)'],
                        ],
                    ],
                    'cpvc_fittings_all' => [
                        'label' => '+ CPVC Elbow 90° Fittings (1/2" to 4")',
                        'items' => [
                            ['inch' => '1/2"', 'mm' => '15 mm', 'pcs' => 300, 'spec' => 'SDR-11 Fitting'],
                            ['inch' => '3/4"', 'mm' => '20 mm', 'pcs' => 300, 'spec' => 'SDR-11 Fitting'],
                            ['inch' => '1"', 'mm' => '25 mm', 'pcs' => 125, 'spec' => 'SDR-11 Fitting'],
                            ['inch' => '1 1/4"', 'mm' => '32 mm', 'pcs' => 75, 'spec' => 'SDR-11 Fitting'],
                            ['inch' => '1 1/2"', 'mm' => '40 mm', 'pcs' => 40, 'spec' => 'SDR-11 Fitting'],
                            ['inch' => '2"', 'mm' => '50 mm', 'pcs' => 20, 'spec' => 'SDR-11 Fitting'],
                            ['inch' => '2 1/2"', 'mm' => '65 mm', 'pcs' => 10, 'spec' => 'SCH-80 Fitting'],
                            ['inch' => '3"', 'mm' => '80 mm', 'pcs' => 6, 'spec' => 'SCH-80 Fitting'],
                            ['inch' => '4"', 'mm' => '100 mm', 'pcs' => 4, 'spec' => 'SCH-80 Fitting'],
                        ],
                    ],
                    'swr_standard' => [
                        'label' => '+ SWR Pipes & Fittings (50mm to 160mm)',
                        'items' => [
                            ['inch' => '1 1/2"', 'mm' => '50 mm', 'pcs' => 120, 'spec' => 'Type A / Type B (IS 13592)'],
                            ['inch' => '2 1/2"', 'mm' => '75 mm', 'pcs' => 90, 'spec' => 'Type A / Type B (IS 13592)'],
                            ['inch' => '3"', 'mm' => '90 mm', 'pcs' => 62, 'spec' => 'Type A / Type B (IS 13592)'],
                            ['inch' => '4"', 'mm' => '110 mm', 'pcs' => 32, 'spec' => 'Type A / Type B (IS 13592)'],
                            ['inch' => '6"', 'mm' => '160 mm', 'pcs' => 10, 'spec' => 'Type A / Type B (IS 13592)'],
                        ],
                    ],
                    'ecodrain_standard' => [
                        'label' => '+ Eco-Drain Underground (4", 6", 8" / 3m & 6m)',
                        'items' => [
                            ['inch' => '4"', 'mm' => '110 mm', 'pcs' => 1, 'spec' => 'Eco-Drain (3m / 6m)'],
                            ['inch' => '6"', 'mm' => '160 mm', 'pcs' => 1, 'spec' => 'Eco-Drain (3m / 6m)'],
                            ['inch' => '8"', 'mm' => '200 mm', 'pcs' => 1, 'spec' => 'Eco-Drain (3m / 6m)'],
                        ],
                    ],
                    'reducers_traps' => [
                        'label' => '+ Reducing & Trap Sizes',
                        'items' => [
                            ['inch' => '3/4 x 1/2"', 'mm' => '20x15 mm', 'pcs' => 250, 'spec' => 'CPVC Reducer'],
                            ['inch' => '1 x 3/4"', 'mm' => '25x20 mm', 'pcs' => 300, 'spec' => 'CPVC Reducer'],
                            ['inch' => '4 x 2 1/2"', 'mm' => '110x75 mm', 'pcs' => 48, 'spec' => 'SWR Reducer'],
                            ['inch' => '6 x 4"', 'mm' => '160x110 mm', 'pcs' => 27, 'spec' => 'SWR / Eco-Drain Reducer'],
                            ['inch' => '4 x 4"', 'mm' => '110x110 mm', 'pcs' => 12, 'spec' => 'P/S/Q / Gully Trap'],
                            ['inch' => '4 x 4 1/2"', 'mm' => '110x125 mm', 'pcs' => 12, 'spec' => 'Trap / WC Bend'],
                        ],
                    ],
                ],
                'individual_sizes' => [
                    ['inch' => '1/2"', 'mm' => '15 mm', 'pcs' => 50],
                    ['inch' => '3/4"', 'mm' => '20 mm', 'pcs' => 50],
                    ['inch' => '1"', 'mm' => '25 mm', 'pcs' => 25],
                    ['inch' => '1 1/4"', 'mm' => '32 mm', 'pcs' => 20],
                    ['inch' => '1 1/2"', 'mm' => '40 mm', 'pcs' => 10],
                    ['inch' => '1 1/2" (SWR)', 'mm' => '50 mm', 'pcs' => 120],
                    ['inch' => '2"', 'mm' => '50 mm', 'pcs' => 10],
                    ['inch' => '2" (Trap)', 'mm' => '63 mm', 'pcs' => 58],
                    ['inch' => '2 1/2"', 'mm' => '65 mm', 'pcs' => 5],
                    ['inch' => '2 1/2" (SWR)', 'mm' => '75 mm', 'pcs' => 50],
                    ['inch' => '3"', 'mm' => '80 mm', 'pcs' => 3],
                    ['inch' => '3" (SWR)', 'mm' => '90 mm', 'pcs' => 44],
                    ['inch' => '4"', 'mm' => '100 mm', 'pcs' => 2],
                    ['inch' => '4" (SWR/Eco)', 'mm' => '110 mm', 'pcs' => 1],
                    ['inch' => '4 1/2"', 'mm' => '125 mm', 'pcs' => 31],
                    ['inch' => '5.9 x 5.9"', 'mm' => '150x150 mm', 'pcs' => 50],
                    ['inch' => '6" (SWR/Eco)', 'mm' => '160 mm', 'pcs' => 1],
                    ['inch' => '8" (Eco-Drain)', 'mm' => '200 mm', 'pcs' => 1],
                    ['inch' => '4 x 4"', 'mm' => '110x110 mm', 'pcs' => 12],
                    ['inch' => '4 x 4 1/2"', 'mm' => '110x125 mm', 'pcs' => 12],
                    ['inch' => '10 x 10" .. 24 x 24"', 'mm' => 'Drainage Cover', 'pcs' => 2],
                ],
            ],

            self::TYPE_TIRPAL => [
                'catalogue_type'       => self::TYPE_TIRPAL,
                'label'                => 'Tirpal / Tarpaulin',
                'badge_text'           => 'TIRPAL / TARPAULIN',
                'supports_shades'      => false,
                'supports_sqft_pricing'=> true,
                'ui_labels'            => [
                    'variant_section_title' => 'Tirpal Cut Sizes (Ft × Ft), GSM & Std. Pkg. Matrix',
                    'size_label'            => 'Cut Size (Ft)',
                    'size_mm_label'         => 'Area (Sq. Ft.)',
                    'pcs_label'             => 'Std. Pkg. (Pcs)',
                    'spec_label'            => 'GSM / Grade',
                    'code_label'            => 'Code',
                    'color_finish_label'    => 'Color / Quality',
                    'add_variant_btn'       => 'Add Cut Size Row',
                ],
                'finish_options' => [
                    'Yellow / Blue (HDPE)',
                    'Blue / Black (HDPE)',
                    'Silver / Black (Heavy Duty)',
                    'Orange / Green',
                    'Virgin Milky White',
                    'Olive Green (Cotton Canvas)',
                    'Black (Pond Liner / LDPE)',
                ],
                'gsm_presets' => ['90 GSM', '120 GSM', '140 GSM', '150 GSM', '170 GSM', '200 GSM', '250 GSM', '300 GSM', '400 GSM', '500 GSM'],
                'rate_sqft_presets' => [
                    ['label' => '₹2.50 / sq.ft (140 GSM)', 'rate' => 2.50, 'gsm' => '140 GSM'],
                    ['label' => '₹3.00 / sq.ft (170 GSM)', 'rate' => 3.00, 'gsm' => '170 GSM'],
                    ['label' => '₹4.00 / sq.ft (200 GSM)', 'rate' => 4.00, 'gsm' => '200 GSM'],
                    ['label' => '₹5.00 / sq.ft (250 GSM)', 'rate' => 5.00, 'gsm' => '250 GSM'],
                ],
                'spec_fields' => [],
                'preset_groups' => [
                    'tirpal_ready_stock' => [
                        'label' => '+ Popular Ready-Stock Sizes (13 Sizes)',
                        'items' => [
                            ['inch' => '12 x 12 ft', 'mm' => '144 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '24 x 18 ft', 'mm' => '432 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '27 x 21 ft', 'mm' => '567 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '27 x 24 ft', 'mm' => '648 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '30 x 18 ft', 'mm' => '540 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '30 x 21 ft', 'mm' => '630 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '30 x 24 ft', 'mm' => '720 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '30 x 27 ft', 'mm' => '810 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '36 x 24 ft', 'mm' => '864 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '36 x 27 ft', 'mm' => '972 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '36 x 30 ft', 'mm' => '1080 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '40 x 30 ft', 'mm' => '1200 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '40 x 36 ft', 'mm' => '1440 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                        ],
                    ],
                    'tirpal_small' => [
                        'label' => '+ Small & Utility Sizes (9x6 to 18x15 ft)',
                        'items' => [
                            ['inch' => '9 x 6 ft',   'mm' => '54 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '9 x 9 ft',   'mm' => '81 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '10 x 6 ft',  'mm' => '60 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '10 x 9 ft',  'mm' => '90 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '12 x 6 ft',  'mm' => '72 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '12 x 9 ft',  'mm' => '108 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '12 x 10 ft', 'mm' => '120 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '12 x 12 ft', 'mm' => '144 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '15 x 6 ft',  'mm' => '90 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '15 x 9 ft',  'mm' => '135 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '15 x 12 ft', 'mm' => '180 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '18 x 12 ft', 'mm' => '216 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '18 x 15 ft', 'mm' => '270 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                        ],
                    ],
                    'tirpal_medium' => [
                        'label' => '+ Commercial Sizes (21x12 to 30x30 ft)',
                        'items' => [
                            ['inch' => '21 x 12 ft', 'mm' => '252 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '21 x 15 ft', 'mm' => '315 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '21 x 18 ft', 'mm' => '378 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '24 x 12 ft', 'mm' => '288 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '24 x 15 ft', 'mm' => '360 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '24 x 18 ft', 'mm' => '432 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '27 x 21 ft', 'mm' => '567 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '27 x 12 ft', 'mm' => '324 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '27 x 15 ft', 'mm' => '405 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '27 x 18 ft', 'mm' => '486 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '27 x 24 ft', 'mm' => '648 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '30 x 12 ft', 'mm' => '360 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '30 x 18 ft', 'mm' => '540 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '30 x 21 ft', 'mm' => '630 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '30 x 24 ft', 'mm' => '720 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '30 x 27 ft', 'mm' => '810 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '30 x 30 ft', 'mm' => '900 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                        ],
                    ],
                    'tirpal_large' => [
                        'label' => '+ Industrial Sizes (36x12 to 80x30 ft)',
                        'items' => [
                            ['inch' => '36 x 12 ft', 'mm' => '432 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '36 x 15 ft', 'mm' => '540 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '36 x 18 ft', 'mm' => '648 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '36 x 24 ft', 'mm' => '864 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '36 x 27 ft', 'mm' => '972 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '36 x 30 ft', 'mm' => '1080 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '40 x 12 ft', 'mm' => '480 sq.ft',  'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '40 x 27 ft', 'mm' => '1080 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '40 x 30 ft', 'mm' => '1200 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '40 x 36 ft', 'mm' => '1440 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '50 x 30 ft', 'mm' => '1500 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                            ['inch' => '80 x 30 ft', 'mm' => '2400 sq.ft', 'pcs' => 1, 'spec' => '140 GSM'],
                        ],
                    ],
                ],
                'individual_sizes' => [
                    ['inch' => '9 x 6 ft',   'mm' => '54 sq.ft',   'pcs' => 1],
                    ['inch' => '9 x 9 ft',   'mm' => '81 sq.ft',   'pcs' => 1],
                    ['inch' => '12 x 9 ft',  'mm' => '108 sq.ft',  'pcs' => 1],
                    ['inch' => '12 x 12 ft', 'mm' => '144 sq.ft',  'pcs' => 1],
                    ['inch' => '15 x 12 ft', 'mm' => '180 sq.ft',  'pcs' => 1],
                    ['inch' => '18 x 12 ft', 'mm' => '216 sq.ft',  'pcs' => 1],
                    ['inch' => '21 x 15 ft', 'mm' => '315 sq.ft',  'pcs' => 1],
                    ['inch' => '24 x 18 ft', 'mm' => '432 sq.ft',  'pcs' => 1],
                    ['inch' => '27 x 21 ft', 'mm' => '567 sq.ft',  'pcs' => 1],
                    ['inch' => '30 x 18 ft', 'mm' => '540 sq.ft',  'pcs' => 1],
                    ['inch' => '30 x 24 ft', 'mm' => '720 sq.ft',  'pcs' => 1],
                    ['inch' => '30 x 30 ft', 'mm' => '900 sq.ft',  'pcs' => 1],
                    ['inch' => '36 x 24 ft', 'mm' => '864 sq.ft',  'pcs' => 1],
                    ['inch' => '36 x 30 ft', 'mm' => '1080 sq.ft', 'pcs' => 1],
                    ['inch' => '40 x 30 ft', 'mm' => '1200 sq.ft', 'pcs' => 1],
                    ['inch' => '40 x 36 ft', 'mm' => '1440 sq.ft', 'pcs' => 1],
                    ['inch' => '50 x 30 ft', 'mm' => '1500 sq.ft', 'pcs' => 1],
                    ['inch' => '80 x 30 ft', 'mm' => '2400 sq.ft', 'pcs' => 1],
                ],
            ],

            self::TYPE_ADHESIVES_CHEMICALS => [
                'catalogue_type'  => self::TYPE_ADHESIVES_CHEMICALS,
                'label'           => 'CPVC Solvent Cement, PTFE Tape & Rubber Lubricant',
                'badge_text'      => 'SOLVENT, TAPE & LUBRICANT',
                'supports_shades' => false,
                'ui_labels'       => [
                    'variant_section_title' => 'Pack Size & Std. Pkg. Matrix (Accessories)',
                    'size_label'            => 'Capacity / Weight / Size',
                    'size_mm_label'         => 'Pack Type',
                    'pcs_label'             => 'Std. Pkg.',
                    'spec_label'            => 'Grade / Duty',
                    'code_label'            => 'HSN Code',
                    'color_finish_label'    => 'Formulation',
                    'add_variant_btn'       => 'Add Pack Row',
                ],
                'finish_options' => [
                    'CPVC Solvent Cement (Standard)',
                    'CPVC Solvent Cement (Heavy Duty)',
                    'Rubber Lubricant (SWR Jointing)',
                    'P.T.F.E. Thread Sealant Tape',
                    'P.T.F.E. Thread Sealant Tape (High Density)',
                ],
                'spec_fields' => [
                    [
                        'key'     => 'chemical_system',
                        'label'   => 'Accessory Type',
                        'type'    => 'select',
                        'options' => [
                            'CPVC Solvent Cement (HSN 35061000)',
                            'CPVC Solvent Cement Heavy Duty (HSN 35061000)',
                            'SWR Rubber Lubricant (HSN 34031900)',
                            'P.T.F.E. Thread Sealant Tape (HSN 39209949)',
                        ],
                    ],
                    [
                        'key'     => 'isi_standard',
                        'label'   => 'Standard / Grade',
                        'type'    => 'select',
                        'options' => [
                            'CPVC Solvent Standard (20ml–240ml)',
                            'CPVC Solvent Heavy Duty (8oz / 16oz / 32oz)',
                            'SWR Rubber Lubricant Paste',
                            'High Density PTFE Thread Sealant',
                        ],
                    ],
                    [
                        'key'     => 'hsn_code',
                        'label'   => 'Container / Pack Form',
                        'type'    => 'select',
                        'options' => [
                            'Tube (20ml / 50ml)',
                            'Tin (59ml / 120ml / 240ml / 480ml / 960ml)',
                            'Jar / Tub (50gm / 100gm / 250gm / 500gm / 1 kg)',
                            'Roll (1/2" x 10m / 1/2" x 15m)',
                        ],
                    ],
                ],
                'preset_groups' => [
                    'cpvc_solvent' => [
                        'label' => '+ CPVC Solvent Cement (20ml to 960ml)',
                        'items' => [
                            ['inch' => '20 ml', 'mm' => 'Tube', 'pcs' => 100, 'spec' => 'Standard'],
                            ['inch' => '50 ml', 'mm' => 'Tube', 'pcs' => 50, 'spec' => 'Standard'],
                            ['inch' => '59 ml', 'mm' => 'Tin', 'pcs' => 30, 'spec' => 'Standard'],
                            ['inch' => '120 ml', 'mm' => 'Tin', 'pcs' => 24, 'spec' => 'Standard'],
                            ['inch' => '240 ml', 'mm' => 'Tin (8 oz)', 'pcs' => 24, 'spec' => 'Standard / Heavy Duty'],
                            ['inch' => '480 ml', 'mm' => 'Tin (16 oz)', 'pcs' => 12, 'spec' => 'Heavy Duty'],
                            ['inch' => '960 ml', 'mm' => 'Tin (32 oz)', 'pcs' => 6, 'spec' => 'Heavy Duty'],
                        ],
                    ],
                    'rubber_lubricant' => [
                        'label' => '+ SWR Rubber Lubricant (50gm to 1 kg)',
                        'items' => [
                            ['inch' => '50 gm', 'mm' => 'Jar', 'pcs' => 100, 'spec' => 'SWR Jointing'],
                            ['inch' => '100 gm', 'mm' => 'Jar', 'pcs' => 50, 'spec' => 'SWR Jointing'],
                            ['inch' => '250 gm', 'mm' => 'Jar', 'pcs' => 30, 'spec' => 'SWR Jointing'],
                            ['inch' => '500 gm', 'mm' => 'Jar', 'pcs' => 14, 'spec' => 'SWR Jointing'],
                            ['inch' => '1 kg.', 'mm' => 'Jar', 'pcs' => 8, 'spec' => 'SWR Jointing'],
                        ],
                    ],
                    'ptfe_tape' => [
                        'label' => '+ P.T.F.E. Thread Sealant Tape (10m / 15m)',
                        'items' => [
                            ['inch' => '1/2" x 10m', 'mm' => 'Roll', 'pcs' => 250, 'spec' => 'Standard / High Density'],
                            ['inch' => '1/2" x 15m', 'mm' => 'Roll', 'pcs' => 250, 'spec' => 'Standard'],
                        ],
                    ],
                ],
                'individual_sizes' => [
                    ['inch' => '20 ml', 'mm' => 'Tube', 'pcs' => 100],
                    ['inch' => '50 ml', 'mm' => 'Tube', 'pcs' => 50],
                    ['inch' => '59 ml', 'mm' => 'Tin', 'pcs' => 30],
                    ['inch' => '120 ml', 'mm' => 'Tin', 'pcs' => 24],
                    ['inch' => '240 ml', 'mm' => 'Tin (8 oz)', 'pcs' => 24],
                    ['inch' => '480 ml', 'mm' => 'Tin (16 oz)', 'pcs' => 12],
                    ['inch' => '960 ml', 'mm' => 'Tin (32 oz)', 'pcs' => 6],
                    ['inch' => '50 gm', 'mm' => 'Jar', 'pcs' => 100],
                    ['inch' => '100 gm', 'mm' => 'Jar', 'pcs' => 50],
                    ['inch' => '250 gm', 'mm' => 'Jar', 'pcs' => 30],
                    ['inch' => '500 gm', 'mm' => 'Jar', 'pcs' => 14],
                    ['inch' => '1 kg.', 'mm' => 'Jar', 'pcs' => 8],
                    ['inch' => '1/2" x 10m', 'mm' => 'Roll', 'pcs' => 250],
                    ['inch' => '1/2" x 15m', 'mm' => 'Roll', 'pcs' => 250],
                ],
            ],

            self::TYPE_GENERAL => [
                'catalogue_type'  => self::TYPE_GENERAL,
                'label'           => 'General Hardware & Industrial',
                'badge_text'      => 'FACTORY DIRECT',
                'supports_shades' => false,
                'ui_labels'       => [
                    'variant_section_title' => 'Product Sizes & Box Packing Matrix',
                    'size_label'            => 'Size / Variant',
                    'size_mm_label'         => 'Dimension',
                    'pcs_label'             => 'Std. Pkg. (Pcs/Box)',
                    'spec_label'            => 'Grade / Spec',
                    'code_label'            => 'Item Code',
                    'color_finish_label'    => 'Finish / Color',
                    'add_variant_btn'       => 'Add Size Row',
                ],
                'finish_options' => ['Standard', 'Black', 'White', 'Grey', 'Silver'],
                'spec_fields' => [
                    ['key' => 'material_grade', 'label' => 'Material / Grade', 'type' => 'text', 'options' => []],
                    ['key' => 'isi_standard', 'label' => 'Standard / Certification', 'type' => 'text', 'options' => []],
                    ['key' => 'finish_color', 'label' => 'Color / Finish', 'type' => 'text', 'options' => []],
                ],
                'preset_groups' => [],
                'individual_sizes' => [],
            ],

            default => [
                'catalogue_type'  => self::TYPE_PAINTS,
                'label'           => 'Paints & Coatings',
                'badge_text'      => 'GENUINE FACTORY FORMULATION',
                'supports_shades' => true,
                'ui_labels'       => [
                    'variant_section_title' => 'Shade Groups Pricing Matrix',
                    'size_label'            => 'Pack Size',
                    'size_mm_label'         => 'Volume / Weight',
                    'pcs_label'             => 'Pcs / Box',
                    'spec_label'            => 'Shade Group',
                    'code_label'            => 'SKU',
                    'color_finish_label'    => 'Shade',
                    'add_variant_btn'       => 'Add Pack Size',
                ],
                'finish_options'   => [],
                'spec_fields'      => [],
                'preset_groups'    => [],
                'individual_sizes' => [],
            ],
        };
    }

    /**
     * Format stored category_specifications associative array into label/value rows for display.
     *
     * @return array<int, array{key: string, label: string, value: string}>
     */
    public static function formatSpecItemsForDisplay(string $catalogueType, $specifications): array
    {
        if (is_string($specifications)) {
            $specifications = json_decode($specifications, true);
        }
        if (!is_array($specifications) || empty($specifications)) {
            return [];
        }

        $config = self::getTemplateConfig($catalogueType);
        $fieldLabels = [];
        foreach ($config['spec_fields'] ?? [] as $field) {
            if (!empty($field['key'])) {
                $fieldLabels[$field['key']] = $field['label'] ?? ucfirst(str_replace('_', ' ', $field['key']));
            }
        }

        $items = [];
        foreach ($specifications as $key => $val) {
            $strVal = is_scalar($val) ? trim((string) $val) : '';
            if ($strVal === '' || strcasecmp($strVal, 'N/A') === 0) {
                continue;
            }
            $label = $fieldLabels[$key] ?? ucwords(str_replace('_', ' ', (string) $key));
            $items[] = [
                'key'   => (string) $key,
                'label' => $label,
                'value' => $strVal,
            ];
        }

        return $items;
    }

    /**
     * Build a clean human-readable pack label from structured variant metadata + BoxPacking row.
     */
    public static function buildVariantLabel(
        ?string $sizeInch = null,
        ?string $sizeMm = null,
        ?string $variantSpec = null,
        ?BoxPacking $boxPacking = null
    ): string {
        $inch = trim((string) $sizeInch);
        $mm = trim((string) $sizeMm);
        $spec = trim((string) $variantSpec);

        $parts = [];
        if ($inch !== '' && $mm !== '') {
            if (preg_match('/\bft\b/i', $inch) || preg_match('/\bsq\.?\s*ft\b/i', $mm)) {
                $cleanInch = preg_match('/\bft\b/i', $inch) ? $inch : "{$inch} ft";
                $cleanMm = preg_match('/\bsq\.?\s*ft\b/i', $mm) ? $mm : "{$mm} sq.ft";
                $parts[] = "{$cleanInch} / {$cleanMm}";
            } else {
                $cleanInch = trim((string) preg_replace('/\s*(?:"|inch(?:es)?)$/i', '', $inch));
                if (preg_match('/^[0-9]+(?:\s+[0-9]+\/[0-9]+|\/[0-9]+|\.[0-9]+)?(?:\s*x\s*[0-9]+(?:\s+[0-9]+\/[0-9]+|\/[0-9]+|\.[0-9]+)?)?$/i', $cleanInch)) {
                    $cleanInch .= ' inch';
                } else {
                    $cleanInch = $inch;
                }
                $cleanMm = preg_match('/^[0-9]+(?:\.[0-9]+)?(?:\s*x\s*[0-9]+(?:\.[0-9]+)?)?$/i', $mm)
                    ? (preg_replace('/\s*x\s*/i', 'x', $mm) . ' mm')
                    : $mm;
                $parts[] = \App\Helper\Helper::formatSizeInchMm("{$cleanInch} / {$cleanMm}");
            }
        } elseif ($inch !== '') {
            $parts[] = \App\Helper\Helper::formatSizeInchMm($inch);
        } elseif ($mm !== '') {
            $parts[] = $mm;
        }

        if ($spec !== '' && !in_array(strtolower($spec), ['standard', 'n/a'], true)) {
            $parts[] = $spec;
        }

        if (!empty($parts)) {
            return implode(' • ', $parts);
        }

        return $boxPacking ? \App\Helper\Helper::formatSizeInchMm(trim((string) $boxPacking->name)) : 'Standard Pack';
    }

    /**
     * Resolve or create a BoxPacking row matching a structured size entry (used for legacy attribute_id/cart compatibility).
     */
    public static function resolveOrCreateBoxPacking(
        string $label,
        int $pcs = 1,
        ?int $mainCategoryId = null
    ): ?BoxPacking {
        $cleanName = trim($label);
        if ($cleanName === '') {
            return null;
        }
        $cleanPcs = max(1, $pcs);

        $existing = BoxPacking::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($cleanName)])
            ->where(function ($q) use ($cleanPcs) {
                $q->where('pcs', $cleanPcs)->orWhereNull('pcs');
            })
            ->first();

        if ($existing) {
            if ((int) ($existing->pcs ?? 0) <= 0) {
                $existing->pcs = $cleanPcs;
                $existing->save();
            }
            return $existing;
        }

        return BoxPacking::create([
            'name'            => $cleanName,
            'pcs'             => $cleanPcs,
            'status'          => 'Active',
            'maincategory_id' => $mainCategoryId ?: 0,
        ]);
    }
}
