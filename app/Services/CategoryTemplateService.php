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
    public const TYPE_WATER_TANKS = 'water_tanks';
    public const TYPE_BATH_FITTINGS = 'bath_fittings';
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
     * Human-readable labels for Admin Filament & Seller UI selectors.
     *
     * @return array<string, string>
     */
    public static function catalogueTypeOptions(): array
    {
        return [
            self::TYPE_PAINTS              => 'Paints & Coatings (Shade Cards & Pack Litres)',
            self::TYPE_PIPES_FITTINGS      => 'Pipes & Plumbing Fittings (Inch/mm Size, Class/SDR, Std. Pkg.)',
            self::TYPE_WATER_TANKS         => 'Water Storage Tanks (Capacity Ltrs, Layers, Dimensions)',
            self::TYPE_BATH_FITTINGS       => 'Bath Fittings & Sanitaryware (PTMT/Faucets, Series, Finish)',
            self::TYPE_ADHESIVES_CHEMICALS => 'Adhesives, Solvent Cement & Sealants (ml/gm, Box Qty)',
            self::TYPE_GENERAL             => 'General Hardware & Industrial',
        ];
    }

    /**
     * Resolve effective catalogue_type from explicit category setting, parent main category setting,
     * or smart keyword fallback on Category / MainCategory names.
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
            if (preg_match('/\b(solvent\s*cement|rubber\s*lubricant|adhesive|sealant|ptfe\s*tape)\b/i', $haystack)) {
                return self::TYPE_ADHESIVES_CHEMICALS;
            }
            if (preg_match('/\b(water\s*tank|storage\s*tank|bio[\s\-]*septic|loft\s*tank|underground\s*tank|tank\s*lid)\b/i', $haystack)) {
                return self::TYPE_WATER_TANKS;
            }
            if (preg_match('/\b(ptmt|faucet|bath\s*fitting|sanitary|cistern|seat\s*cover|bib\s*cock|angle\s*cock|pillar\s*cock|wall\s*mixer|sink\s*mixer|health\s*faucet)\b/i', $haystack)) {
                return self::TYPE_BATH_FITTINGS;
            }
            if (preg_match('/\b(pipe|pipes|fitting|fittings|cpvc|upvc|swr|hdpe|eco[\s\-]*drain|plumbing|drainage|conduit|agri|sprinkler|irrigation|column\s*pipe|garden\s*pipe|ball\s*valve|nrv|elbow|tee|coupler|reducer|nahani|gully|manhole)\b/i', $haystack)) {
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
     * Master template definition per catalogue type, modelled on PARAS (CPVC, SWR, ECO-DRAIN)
     * & PLASTO (uPVC, HDPE, Agri, Tanks, Bath Fittings) industry catalogues.
     */
    public static function getTemplateConfig(string $catalogueType): array
    {
        return match ($catalogueType) {
            self::TYPE_PIPES_FITTINGS => [
                'catalogue_type'  => self::TYPE_PIPES_FITTINGS,
                'label'           => 'Pipes & Plumbing Fittings',
                'badge_text'      => 'PIPES & FITTINGS',
                'supports_shades' => false,
                'ui_labels'       => [
                    'variant_section_title' => 'Pipe / Fitting Sizes & Std. Pkg. Matrix',
                    'size_label'            => 'Size (Inch)',
                    'size_mm_label'         => 'Size (mm)',
                    'pcs_label'             => 'Std. Pkg. (Pcs/Box)',
                    'spec_label'            => 'Series / Length / Class',
                    'code_label'            => 'Catalog Code',
                    'color_finish_label'    => 'Finish / Color',
                    'add_variant_btn'       => 'Add Size Row',
                ],
                'finish_options' => [
                    'Cream / Ivory (CPVC)',
                    'Grey (uPVC / SWR)',
                    'White (ASTM / Plumbing)',
                    'Orange / Terracotta (Eco-Drain)',
                    'Black (HDPE / Sprinkler)',
                    'Blue (Agri / Casing)',
                    'Yellow / Green (Garden / Conduit)',
                    'Brass Threaded Finish',
                ],
                'spec_fields' => [
                    [
                        'key'     => 'pipe_system',
                        'label'   => 'Pipe / Fitting System',
                        'type'    => 'select',
                        'options' => [
                            'CPVC Hot & Cold Water System',
                            'uPVC ASTM Plumbing System',
                            'SWR Drainage System',
                            'Eco-Drain Underground Drainage',
                            'Agriculture / Pressure uPVC Pipe',
                            'HDPE ISI Pipe (PE-63 / PE-80 / PE-100)',
                            'Submersible Column Pipe',
                            'Electric Conduit Pipe & Boxes',
                            'Garden / Lapeta / Sprinkler System',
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
                            '2.5 kg',
                            'SN-2 (2 kN/m²)',
                            'SN-4 (4 kN/m²)',
                            'Class-1 (2.5 kg)',
                            'Class-2 (4 kg)',
                            'Class-3 (6 kg)',
                            'Class-4 (8 kg)',
                            'Class-5 (10 kg)',
                            'Eco-v4 / Medium / Standard / Heavy',
                            'MMS / HMS / LMS (Conduit)',
                        ],
                    ],
                    [
                        'key'     => 'joint_type',
                        'label'   => 'Joint / Socket Type',
                        'type'    => 'select',
                        'options' => [
                            'Selfit / Solvent Weld',
                            "'O' Ring / Superfit (Rubber Ring)",
                            'Single Socket',
                            'Double Socket',
                            'Plain End',
                            'Threaded (MTA / FTA)',
                            'Brass Insert Threaded',
                            'Collapsible / Ringfit',
                        ],
                    ],
                    [
                        'key'     => 'length_spec',
                        'label'   => 'Standard Length / Roll',
                        'type'    => 'select',
                        'options' => [
                            'N/A (Fitting / Valve)',
                            '3 Metre',
                            '5 Metre',
                            '6 Metre',
                            '2 ft / 3 ft / 4 ft / 6 ft',
                            '10 ft',
                            '15 Metre Coil',
                            '30 Metre Coil',
                            '61 / 91 Metre Roll',
                            '100m / 200m / 500m / 1000m Roll',
                        ],
                    ],
                    [
                        'key'     => 'isi_standard',
                        'label'   => 'IS / ASTM Standard',
                        'type'    => 'select',
                        'options' => [
                            'IS 15778 (CPVC Pipes)',
                            'IS 17546 / ASTM D2846 / F441',
                            'IS 13592 (SWR Pipes)',
                            'IS 14735 (SWR Fittings)',
                            'IS 4985 (Agriculture uPVC)',
                            'IS 4984 (HDPE Pipes)',
                            'IS 7834 (Agri Fittings)',
                            'IS 9537 / IS 3419 (Conduit)',
                            'IS 17425 (Sprinkler Pipe)',
                        ],
                    ],
                    [
                        'key'     => 'door_jali_option',
                        'label'   => 'Door / Jali / Configuration',
                        'type'    => 'select',
                        'options' => [
                            'Standard / Plain',
                            'With Door',
                            'Without Door',
                            'With Jali',
                            'Without Jali',
                            'Quarter Turn',
                            'Full Turn',
                            'Heavy Duty',
                        ],
                    ],
                    [
                        'key'     => 'finish_color',
                        'label'   => 'Pipe / Fitting Color',
                        'type'    => 'select',
                        'options' => [
                            'Cream / Ivory',
                            'Grey',
                            'White',
                            'Orange / Terracotta',
                            'Black',
                            'Blue',
                            'Green',
                            'Yellow',
                        ],
                    ],
                ],
                'preset_groups' => [
                    'cpvc_standard' => [
                        'label' => '+ CPVC Standard Sizes (1/2" to 2")',
                        'items' => [
                            ['inch' => '1/2"', 'mm' => '15 mm', 'pcs' => 50, 'spec' => 'SDR-11 (3m)'],
                            ['inch' => '3/4"', 'mm' => '20 mm', 'pcs' => 50, 'spec' => 'SDR-11 (3m)'],
                            ['inch' => '1"', 'mm' => '25 mm', 'pcs' => 25, 'spec' => 'SDR-11 (3m)'],
                            ['inch' => '1 1/4"', 'mm' => '32 mm', 'pcs' => 20, 'spec' => 'SDR-11 (3m)'],
                            ['inch' => '1 1/2"', 'mm' => '40 mm', 'pcs' => 10, 'spec' => 'SDR-11 (3m)'],
                            ['inch' => '2"', 'mm' => '50 mm', 'pcs' => 10, 'spec' => 'SDR-11 (3m)'],
                        ],
                    ],
                    'sch_heavy' => [
                        'label' => '+ SCH-40 / SCH-80 Heavy (2 1/2" to 4")',
                        'items' => [
                            ['inch' => '2 1/2"', 'mm' => '65 mm', 'pcs' => 5, 'spec' => 'SCH-40 (3m)'],
                            ['inch' => '3"', 'mm' => '80 mm', 'pcs' => 3, 'spec' => 'SCH-40 (3m)'],
                            ['inch' => '4"', 'mm' => '100 mm', 'pcs' => 2, 'spec' => 'SCH-40 (3m)'],
                        ],
                    ],
                    'swr_ecodrain' => [
                        'label' => '+ SWR / Eco-Drain Sizes (50mm to 200mm)',
                        'items' => [
                            ['inch' => '1 1/2"', 'mm' => '50 mm', 'pcs' => 20, 'spec' => 'Type B (6 kg)'],
                            ['inch' => '2 1/2"', 'mm' => '75 mm', 'pcs' => 10, 'spec' => 'Type B (6 kg)'],
                            ['inch' => '3"', 'mm' => '90 mm', 'pcs' => 10, 'spec' => 'Type B (6 kg)'],
                            ['inch' => '4"', 'mm' => '110 mm', 'pcs' => 1, 'spec' => 'Type A (4 kg)'],
                            ['inch' => '6"', 'mm' => '160 mm', 'pcs' => 1, 'spec' => 'Type A (4 kg)'],
                            ['inch' => '8"', 'mm' => '200 mm', 'pcs' => 1, 'spec' => 'SN-4 (6m)'],
                        ],
                    ],
                    'reducers' => [
                        'label' => '+ Common Reducing Sizes',
                        'items' => [
                            ['inch' => '3/4 x 1/2"', 'mm' => '20x15 mm', 'pcs' => 250, 'spec' => 'Reducer'],
                            ['inch' => '1 x 1/2"', 'mm' => '25x15 mm', 'pcs' => 250, 'spec' => 'Reducer'],
                            ['inch' => '1 x 3/4"', 'mm' => '25x20 mm', 'pcs' => 200, 'spec' => 'Reducer'],
                            ['inch' => '4 x 2 1/2"', 'mm' => '110x75 mm', 'pcs' => 24, 'spec' => 'SWR Reducer'],
                            ['inch' => '6 x 4"', 'mm' => '160x110 mm', 'pcs' => 7, 'spec' => 'Drain Reducer'],
                        ],
                    ],
                ],
                'individual_sizes' => [
                    ['inch' => '1/2"', 'mm' => '15 mm', 'pcs' => 50],
                    ['inch' => '3/4"', 'mm' => '20 mm', 'pcs' => 50],
                    ['inch' => '1"', 'mm' => '25 mm', 'pcs' => 25],
                    ['inch' => '1 1/4"', 'mm' => '32 mm', 'pcs' => 20],
                    ['inch' => '1 1/2"', 'mm' => '40 mm', 'pcs' => 10],
                    ['inch' => '1 1/2" (SWR)', 'mm' => '50 mm', 'pcs' => 20],
                    ['inch' => '2"', 'mm' => '50 mm', 'pcs' => 10],
                    ['inch' => '2 1/2"', 'mm' => '65 mm', 'pcs' => 5],
                    ['inch' => '2 1/2" (SWR)', 'mm' => '75 mm', 'pcs' => 10],
                    ['inch' => '3"', 'mm' => '80 mm', 'pcs' => 3],
                    ['inch' => '3" (SWR)', 'mm' => '90 mm', 'pcs' => 10],
                    ['inch' => '4"', 'mm' => '100 mm', 'pcs' => 2],
                    ['inch' => '4" (SWR)', 'mm' => '110 mm', 'pcs' => 1],
                    ['inch' => '4 1/2"', 'mm' => '125 mm', 'pcs' => 1],
                    ['inch' => '6"', 'mm' => '160 mm', 'pcs' => 1],
                    ['inch' => '8"', 'mm' => '200 mm', 'pcs' => 1],
                    ['inch' => '10"', 'mm' => '250 mm', 'pcs' => 1],
                ],
            ],

            self::TYPE_WATER_TANKS => [
                'catalogue_type'  => self::TYPE_WATER_TANKS,
                'label'           => 'Water Storage Tanks',
                'badge_text'      => 'WATER STORAGE TANK',
                'supports_shades' => false,
                'ui_labels'       => [
                    'variant_section_title' => 'Tank Capacity, Layers & Dimensions Matrix',
                    'size_label'            => 'Capacity (Litres)',
                    'size_mm_label'         => 'Dia × Height (mm / in)',
                    'pcs_label'             => 'Std. Pkg. (Units)',
                    'spec_label'            => 'Layers / Mould Type',
                    'code_label'            => 'Tank Model Code',
                    'color_finish_label'    => 'Tank Color',
                    'add_variant_btn'       => 'Add Capacity Row',
                ],
                'finish_options' => ['Yellow / Gold', 'Black', 'White', 'Blue', 'Orange'],
                'spec_fields' => [
                    [
                        'key'     => 'tank_layers',
                        'label'   => 'Layer Construction',
                        'type'    => 'select',
                        'options' => ['2 Layer', '3 Layer', '4 Layer', '6 Layer', '8 Layer', '10 Layer', 'Double Foam 6 Layer'],
                    ],
                    [
                        'key'     => 'tank_style',
                        'label'   => 'Mould & Tank Type',
                        'type'    => 'select',
                        'options' => ['Blow Moulded Vertical', 'Roto Moulded Foam', 'Easy-Clean Horizontal', 'Loft Rectangular Tank', 'Underground Sump Tank', 'Bio-Septic Tank'],
                    ],
                    [
                        'key'     => 'isi_standard',
                        'label'   => 'IS Certification & Food Grade',
                        'type'    => 'select',
                        'options' => ['IS:12701 ISI Certified', '100% Virgin Food Grade (Non-ISI)', 'UV Stabilized FDA Grade'],
                    ],
                    [
                        'key'     => 'warranty_years',
                        'label'   => 'Warranty Period',
                        'type'    => 'select',
                        'options' => ['10 Years Guarantee', '5 Years Guarantee', '3 Years Guarantee', '2 Years Guarantee'],
                    ],
                    [
                        'key'     => 'finish_color',
                        'label'   => 'Primary Tank Color',
                        'type'    => 'select',
                        'options' => ['Yellow / Gold', 'Black', 'White', 'Blue', 'Orange'],
                    ],
                ],
                'preset_groups' => [
                    'standard_tanks' => [
                        'label' => '+ Standard Capacities (300L to 5000L)',
                        'items' => [
                            ['inch' => '300 Ltr', 'mm' => '728×856 mm', 'pcs' => 1, 'spec' => 'Standard Vertical'],
                            ['inch' => '500 Ltr', 'mm' => '839×1065 mm', 'pcs' => 1, 'spec' => 'Standard Vertical'],
                            ['inch' => '750 Ltr', 'mm' => '951×1217 mm', 'pcs' => 1, 'spec' => 'Standard Vertical'],
                            ['inch' => '1000 Ltr', 'mm' => '1078×1230 mm', 'pcs' => 1, 'spec' => 'Standard Vertical'],
                            ['inch' => '1500 Ltr', 'mm' => '1220×1500 mm', 'pcs' => 1, 'spec' => 'Standard Vertical'],
                            ['inch' => '2000 Ltr', 'mm' => '1321×1600 mm', 'pcs' => 1, 'spec' => 'Standard Vertical'],
                            ['inch' => '3000 Ltr', 'mm' => '1563×1728 mm', 'pcs' => 1, 'spec' => 'Heavy Vertical'],
                            ['inch' => '5000 Ltr', 'mm' => '1830×2045 mm', 'pcs' => 1, 'spec' => 'Heavy Vertical'],
                        ],
                    ],
                ],
                'individual_sizes' => [
                    ['inch' => '100 Ltr', 'mm' => 'Loft / Compact', 'pcs' => 1],
                    ['inch' => '200 Ltr', 'mm' => '536×979 mm', 'pcs' => 1],
                    ['inch' => '300 Ltr', 'mm' => '728×856 mm', 'pcs' => 1],
                    ['inch' => '500 Ltr', 'mm' => '839×1065 mm', 'pcs' => 1],
                    ['inch' => '750 Ltr', 'mm' => '951×1217 mm', 'pcs' => 1],
                    ['inch' => '1000 Ltr', 'mm' => '1078×1230 mm', 'pcs' => 1],
                    ['inch' => '1500 Ltr', 'mm' => '1220×1500 mm', 'pcs' => 1],
                    ['inch' => '2000 Ltr', 'mm' => '1321×1600 mm', 'pcs' => 1],
                    ['inch' => '3000 Ltr', 'mm' => '1563×1728 mm', 'pcs' => 1],
                    ['inch' => '5000 Ltr', 'mm' => '1830×2045 mm', 'pcs' => 1],
                    ['inch' => '10000 Ltr', 'mm' => '2210×2890 mm', 'pcs' => 1],
                ],
            ],

            self::TYPE_BATH_FITTINGS => [
                'catalogue_type'  => self::TYPE_BATH_FITTINGS,
                'label'           => 'Bath Fittings & Sanitaryware',
                'badge_text'      => 'BATH & SANITARYWARE',
                'supports_shades' => false,
                'ui_labels'       => [
                    'variant_section_title' => 'Tap / Fitting Size, Series & Box Qty Matrix',
                    'size_label'            => 'Connection Size',
                    'size_mm_label'         => 'Size (mm)',
                    'pcs_label'             => 'Std. Pkg. (Nos/Box)',
                    'spec_label'            => 'Series / Variant',
                    'code_label'            => 'Item Code',
                    'color_finish_label'    => 'Finish / Color',
                    'add_variant_btn'       => 'Add Option Row',
                ],
                'finish_options' => ['White', 'Ivory', 'Chrome Plated', 'Blue & White', 'Dual Color'],
                'spec_fields' => [
                    [
                        'key'     => 'series_name',
                        'label'   => 'Design Series',
                        'type'    => 'select',
                        'options' => ['Comfort Series', 'Classic Series', 'Crystal Series', 'Square Series', 'Vishal Economy', 'Chrome Brass Faucets', 'Flushing Cistern / Seat Cover'],
                    ],
                    [
                        'key'     => 'body_material',
                        'label'   => 'Body Material',
                        'type'    => 'select',
                        'options' => ['PTMT (IS:9763)', 'Polypropylene (PPT)', 'ABS Virgin Plastic', 'Brass Chrome Plated', 'Stainless Steel (SS)'],
                    ],
                    [
                        'key'     => 'isi_standard',
                        'label'   => 'Standard / Turn Mechanism',
                        'type'    => 'select',
                        'options' => ['Quarter Turn (IS:9763)', 'Full Turn', 'Ceramic Disc', 'Push / Dual Flush'],
                    ],
                    [
                        'key'     => 'warranty_months',
                        'label'   => 'Warranty',
                        'type'    => 'select',
                        'options' => ['36 Months Warranty', '24 Months Warranty', '12 Months Warranty'],
                    ],
                    [
                        'key'     => 'finish_color',
                        'label'   => 'Color / Finish',
                        'type'    => 'select',
                        'options' => ['White', 'Ivory', 'Chrome Plated', 'Blue & White'],
                    ],
                ],
                'preset_groups' => [
                    'bath_common' => [
                        'label' => '+ Standard 15mm / 20mm & Connection Lengths',
                        'items' => [
                            ['inch' => '1/2"', 'mm' => '15 mm', 'pcs' => 24, 'spec' => 'Standard Thread'],
                            ['inch' => '3/4"', 'mm' => '20 mm', 'pcs' => 12, 'spec' => 'Square Series 20mm'],
                            ['inch' => '18" (450mm)', 'mm' => '450 mm', 'pcs' => 60, 'spec' => 'Braided Connection Pipe'],
                            ['inch' => '24" (600mm)', 'mm' => '600 mm', 'pcs' => 40, 'spec' => 'Braided Connection Pipe'],
                        ],
                    ],
                ],
                'individual_sizes' => [
                    ['inch' => '1/2"', 'mm' => '15 mm', 'pcs' => 24],
                    ['inch' => '3/4"', 'mm' => '20 mm', 'pcs' => 12],
                    ['inch' => '12" (300mm)', 'mm' => '300 mm', 'pcs' => 90],
                    ['inch' => '18" (450mm)', 'mm' => '450 mm', 'pcs' => 60],
                    ['inch' => '24" (600mm)', 'mm' => '600 mm', 'pcs' => 40],
                    ['inch' => '30" (750mm)', 'mm' => '750 mm', 'pcs' => 25],
                    ['inch' => '36" (900mm)', 'mm' => '900 mm', 'pcs' => 20],
                    ['inch' => '8 Ltr / 10 Ltr', 'mm' => 'Cistern Tank', 'pcs' => 8],
                ],
            ],

            self::TYPE_ADHESIVES_CHEMICALS => [
                'catalogue_type'  => self::TYPE_ADHESIVES_CHEMICALS,
                'label'           => 'Adhesives, Solvent Cement & Sealants',
                'badge_text'      => 'SOLVENT CEMENT & SEALANTS',
                'supports_shades' => false,
                'ui_labels'       => [
                    'variant_section_title' => 'Pack Capacity & Tin / Tube Box Qty Matrix',
                    'size_label'            => 'Capacity / Weight',
                    'size_mm_label'         => 'Container Type',
                    'pcs_label'             => 'Std. Pkg. (Units/Case)',
                    'spec_label'            => 'Duty / Grade',
                    'code_label'            => 'Item Code',
                    'color_finish_label'    => 'Type / Formulation',
                    'add_variant_btn'       => 'Add Pack Row',
                ],
                'finish_options' => ['CPVC Solvent (Yellow)', 'uPVC Solvent (Clear)', 'PVC Agri Solvent', 'Rubber Lubricant'],
                'spec_fields' => [
                    [
                        'key'     => 'chemical_system',
                        'label'   => 'Formulation For',
                        'type'    => 'select',
                        'options' => ['CPVC Pipes & Fittings (Heavy Duty)', 'uPVC Plumbing System', 'PVC Agriculture Pipes', 'SWR Rubber Ring Lubricant', 'P.T.F.E Thread Sealant Tape'],
                    ],
                    [
                        'key'     => 'isi_standard',
                        'label'   => 'Standard / Viscosity',
                        'type'    => 'select',
                        'options' => ['Regular Bodied (ASTM D2846 / F493)', 'Medium Bodied', 'Heavy Bodied', 'High Density PTFE'],
                    ],
                    [
                        'key'     => 'hsn_note',
                        'label'   => 'Container Form',
                        'type'    => 'select',
                        'options' => ['Tin / Can (With Dauber Brush)', 'Squeeze Tube', 'Plastic Jar', 'Roll Pack'],
                    ],
                ],
                'preset_groups' => [
                    'solvent_packs' => [
                        'label' => '+ Standard Solvent / Lubricant Packs',
                        'items' => [
                            ['inch' => '20 ml', 'mm' => 'Tube', 'pcs' => 100, 'spec' => 'Pocket Tube'],
                            ['inch' => '50 ml', 'mm' => 'Tube / Tin', 'pcs' => 50, 'spec' => 'Standard Pack'],
                            ['inch' => '118 ml', 'mm' => 'Tin Can', 'pcs' => 24, 'spec' => 'With Brush'],
                            ['inch' => '237 ml', 'mm' => 'Tin Can', 'pcs' => 24, 'spec' => 'With Brush'],
                            ['inch' => '473 ml', 'mm' => 'Tin Can', 'pcs' => 12, 'spec' => 'With Brush'],
                            ['inch' => '946 ml', 'mm' => 'Tin Can', 'pcs' => 12, 'spec' => 'Heavy Duty'],
                        ],
                    ],
                ],
                'individual_sizes' => [
                    ['inch' => '20 ml', 'mm' => 'Tube', 'pcs' => 100],
                    ['inch' => '50 ml', 'mm' => 'Tube / Tin', 'pcs' => 50],
                    ['inch' => '100 ml', 'mm' => 'Tin', 'pcs' => 30],
                    ['inch' => '118 ml', 'mm' => 'Tin', 'pcs' => 24],
                    ['inch' => '237 ml', 'mm' => 'Tin', 'pcs' => 24],
                    ['inch' => '250 ml', 'mm' => 'Tin', 'pcs' => 15],
                    ['inch' => '473 ml', 'mm' => 'Tin', 'pcs' => 12],
                    ['inch' => '500 ml', 'mm' => 'Tin', 'pcs' => 12],
                    ['inch' => '960 ml', 'mm' => 'Tin', 'pcs' => 6],
                    ['inch' => '1 Ltr', 'mm' => 'Can', 'pcs' => 6],
                    ['inch' => '5 Ltr', 'mm' => 'Can', 'pcs' => 1],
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
            $parts[] = "{$inch} ({$mm})";
        } elseif ($inch !== '') {
            $parts[] = $inch;
        } elseif ($mm !== '') {
            $parts[] = $mm;
        }

        if ($spec !== '' && !in_array(strtolower($spec), ['standard', 'n/a'], true)) {
            $parts[] = $spec;
        }

        if (!empty($parts)) {
            return implode(' • ', $parts);
        }

        return $boxPacking ? trim((string) $boxPacking->name) : 'Standard Pack';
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
