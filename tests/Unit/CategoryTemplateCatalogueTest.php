<?php

namespace Tests\Unit;

use App\Services\CategoryTemplateService;
use Tests\TestCase;

class CategoryTemplateCatalogueTest extends TestCase
{
    public function test_category_template_resolution_follows_pipes_and_tirpal_standards(): void
    {
        $options = CategoryTemplateService::catalogueTypeOptions();
        $this->assertArrayHasKey(CategoryTemplateService::TYPE_PAINTS, $options);
        $this->assertArrayHasKey(CategoryTemplateService::TYPE_PIPES_FITTINGS, $options);
        $this->assertArrayHasKey(CategoryTemplateService::TYPE_TIRPAL, $options);
        $this->assertArrayHasKey(CategoryTemplateService::TYPE_ADHESIVES_CHEMICALS, $options);
        $this->assertArrayHasKey(CategoryTemplateService::TYPE_GENERAL, $options);
        $this->assertArrayNotHasKey('water_tanks', $options);
        $this->assertArrayNotHasKey('bath_fittings', $options);
        $this->assertSame('Pipes & Fittings (CPVC, SWR & Eco-Drain)', $options[CategoryTemplateService::TYPE_PIPES_FITTINGS]);

        $this->assertSame(
            CategoryTemplateService::TYPE_PIPES_FITTINGS,
            CategoryTemplateService::resolveCatalogueType(null, null, 'Pipes & Plumbing Fittings', 'CPVC Pipes & Fittings')
        );
        $this->assertSame(
            CategoryTemplateService::TYPE_PIPES_FITTINGS,
            CategoryTemplateService::resolveCatalogueType(null, null, 'Pipes & Plumbing Fittings', 'SWR Drainage Pipes & Fittings')
        );
        $this->assertSame(
            CategoryTemplateService::TYPE_PIPES_FITTINGS,
            CategoryTemplateService::resolveCatalogueType(null, null, 'Pipes & Plumbing Fittings', 'Eco-Drain Underground Pipes')
        );
        $this->assertSame(
            CategoryTemplateService::TYPE_TIRPAL,
            CategoryTemplateService::resolveCatalogueType(null, null, 'Tirpal / Tarpaulin', 'HDPE & LDPE Tirpal (Tarpaulin)')
        );
        $this->assertSame(
            CategoryTemplateService::TYPE_TIRPAL,
            CategoryTemplateService::resolveCatalogueType(null, null, 'Industrial Covers', 'Silpaulin Cross-Laminated Sheet')
        );
        $this->assertSame(
            CategoryTemplateService::TYPE_ADHESIVES_CHEMICALS,
            CategoryTemplateService::resolveCatalogueType(null, null, 'Pipes & Plumbing Fittings', 'CPVC Solvent Cement')
        );
        $this->assertSame(
            CategoryTemplateService::TYPE_ADHESIVES_CHEMICALS,
            CategoryTemplateService::resolveCatalogueType(null, null, 'SWR Accessories', 'Rubber Lubricant & PTFE Tape')
        );
        $this->assertSame(
            CategoryTemplateService::TYPE_PAINTS,
            CategoryTemplateService::resolveCatalogueType(null, null, 'Decorative Paints', 'Interior Emulsion')
        );

        // Explicit override takes precedence
        $this->assertSame(
            CategoryTemplateService::TYPE_PIPES_FITTINGS,
            CategoryTemplateService::resolveCatalogueType(null, null, 'General Hardware', 'Custom', 'pipes_fittings')
        );
    }

    public function test_pipes_template_config_matches_cpvc_swr_and_ecodrain_standards(): void
    {
        $cfg = CategoryTemplateService::getTemplateConfig(CategoryTemplateService::TYPE_PIPES_FITTINGS);

        $this->assertSame('Pipes & Fittings (CPVC, SWR & Eco-Drain)', $cfg['label']);
        $this->assertSame('PIPES & FITTINGS', $cfg['badge_text']);
        $this->assertFalse($cfg['supports_shades']);
        $this->assertSame('Size (Inch)', $cfg['ui_labels']['size_label']);
        $this->assertSame('Size (mm)', $cfg['ui_labels']['size_mm_label']);
        $this->assertSame('Std. Pkg. (Pcs)', $cfg['ui_labels']['pcs_label']);

        $specKeys = array_column($cfg['spec_fields'], 'key');
        foreach (['pipe_system', 'pressure_class', 'joint_type', 'length_spec', 'isi_standard', 'door_jali_option', 'hsn_code', 'finish_color'] as $key) {
            $this->assertContains($key, $specKeys);
        }

        // Verify exact Plumbing/Drainage systems & no Plasto-only tank/agri/conduit clutter
        $pipeSystems = $cfg['spec_fields'][0]['options'];
        $this->assertContains('CPVC Plumbing System (Hot & Cold Water)', $pipeSystems);
        $this->assertContains("SWR Superfit ('O' Ring) Drainage System", $pipeSystems);
        $this->assertContains('Eco-Drain Underground Drainage System', $pipeSystems);
        $this->assertNotContains('HDPE ISI Pipe (PE-63 / PE-80 / PE-100)', $pipeSystems);
        $this->assertNotContains('Submersible Column Pipe', $pipeSystems);

        $this->assertArrayHasKey('cpvc_sdr_pipes', $cfg['preset_groups']);
        $this->assertArrayHasKey('cpvc_sch_pipes', $cfg['preset_groups']);
        $this->assertArrayHasKey('cpvc_fittings_all', $cfg['preset_groups']);
        $this->assertArrayHasKey('swr_standard', $cfg['preset_groups']);
        $this->assertArrayHasKey('ecodrain_standard', $cfg['preset_groups']);
        $this->assertArrayHasKey('reducers_traps', $cfg['preset_groups']);

        $paintCfg = CategoryTemplateService::getTemplateConfig(CategoryTemplateService::TYPE_PAINTS);
        $this->assertTrue($paintCfg['supports_shades']);
    }

    public function test_spec_items_and_variant_label_formatting(): void
    {
        $specItems = CategoryTemplateService::formatSpecItemsForDisplay(CategoryTemplateService::TYPE_PIPES_FITTINGS, [
            'pipe_system'    => 'CPVC Plumbing System (Hot & Cold Water)',
            'pressure_class' => 'SDR-11',
            'length_spec'    => 'N/A',
            'empty_field'    => '',
        ]);

        $this->assertCount(2, $specItems);
        $this->assertSame('Pipe System', $specItems[0]['label']);
        $this->assertSame('CPVC Plumbing System (Hot & Cold Water)', $specItems[0]['value']);
        $this->assertSame('Class / SDR / Schedule', $specItems[1]['label']);
        $this->assertSame('SDR-11', $specItems[1]['value']);

        $this->assertSame(
            '1/2 inch / 15 mm • SDR-11 (3m / 5m)',
            CategoryTemplateService::buildVariantLabel('1/2"', '15 mm', 'SDR-11 (3m / 5m)')
        );

        $this->assertSame('8 inch / 200 mm', \App\Helper\Helper::formatSizeInchMm('8 (200)'));
        $this->assertSame('6 inch / 160 mm', \App\Helper\Helper::formatSizeInchMm('6 (160)'));
        $this->assertSame('4 inch / 110 mm', \App\Helper\Helper::formatSizeInchMm('4 (110)'));
        $this->assertSame('1/2 inch / 15 mm', \App\Helper\Helper::formatSizeInchMm('1/2" (15 mm)'));
        $this->assertSame('8 inch / 200 mm (4 pcs/ box)', \App\Helper\Helper::formatBoxPackingWithPcs('8 (200)', 4));
        $this->assertSame('1 Ltr', \App\Helper\Helper::formatSizeInchMm('1 Ltr'));
        $this->assertSame(-1, \App\Helper\Helper::comparePackSize('1/2 inch / 15 mm', 50, '8 inch / 200 mm', 4, false));
        $this->assertSame(-1, \App\Helper\Helper::comparePackSize('8 inch / 200 mm', 4, '4 inch / 110 mm', 32, true));

        // Tirpal template assertions (42 cut sizes, Sq.Ft rate presets, and ft / sq.ft labels)
        $tirpalCfg = CategoryTemplateService::getTemplateConfig(CategoryTemplateService::TYPE_TIRPAL);
        $this->assertFalse($tirpalCfg['supports_shades']);
        $this->assertTrue($tirpalCfg['supports_sqft_pricing']);
        $this->assertSame('Cut Size (Ft)', $tirpalCfg['ui_labels']['size_label']);
        $this->assertSame('Area (Sq. Ft.)', $tirpalCfg['ui_labels']['size_mm_label']);
        $this->assertCount(13, $tirpalCfg['preset_groups']['tirpal_ready_stock']['items']);
        $this->assertCount(13, $tirpalCfg['preset_groups']['tirpal_small']['items']);
        $this->assertCount(17, $tirpalCfg['preset_groups']['tirpal_medium']['items']);
        $this->assertCount(12, $tirpalCfg['preset_groups']['tirpal_large']['items']);
        $this->assertSame(
            '12 x 9 ft / 108 sq.ft • 140 GSM',
            CategoryTemplateService::buildVariantLabel('12 x 9 ft', '108 sq.ft', '140 GSM')
        );
        $this->assertSame(-1, \App\Helper\Helper::comparePackSize('9 x 6 ft / 54 sq.ft', 1, '80 x 30 ft / 2400 sq.ft', 1, false));
    }

    public function test_admin_seller_api_and_seeder_exclude_brand_names_and_plasto(): void
    {
        $mainCatRes = file_get_contents(app_path('Filament/Resources/MainCategoryResource.php'));
        $catRes = file_get_contents(app_path('Filament/Resources/CategoryResource.php'));
        $prodRes = file_get_contents(app_path('Filament/Resources/ProductResource.php'));

        $this->assertStringContainsString('catalogue_type', $mainCatRes);
        $this->assertStringNotContainsString('water_tanks', $mainCatRes);
        $this->assertStringContainsString('catalogue_type', $catRes);
        $this->assertStringNotContainsString('bath_fittings', $catRes);
        $this->assertStringContainsString('category_specifications', $prodRes);

        $compiler = app('blade.compiler');
        foreach (['product/add.blade.php', 'product/addnext.blade.php', 'product/edit.blade.php'] as $relPath) {
            $compiledPhp = $compiler->compileString(file_get_contents(resource_path('views/' . $relPath)));
            $tmpFile = tempnam(sys_get_temp_dir(), 'blade_lint_cat_');
            file_put_contents($tmpFile, $compiledPhp);
            $output = [];
            $exitCode = 0;
            exec('php -l ' . escapeshellarg($tmpFile) . ' 2>&1', $output, $exitCode);
            @unlink($tmpFile);
            $this->assertSame(0, $exitCode, "Syntax error in compiled {$relPath}: " . implode("\n", $output));
        }

        $seederCode = file_get_contents(database_path('seeders/PipesCategorySeeder.php'));
        $this->assertStringContainsString('Pipes & Plumbing Fittings', $seederCode);
        $this->assertStringContainsString('CPVC Pipes & Fittings', $seederCode);
        $this->assertStringContainsString('SWR Drainage Pipes & Fittings', $seederCode);
        $this->assertStringContainsString('Eco-Drain Underground Pipes', $seederCode);
        $this->assertStringContainsString("update(['status' => \$catDeactiveStatus", $seederCode);
        $this->assertStringNotContainsString("'status'     => 'Active'", $seederCode);
        $this->assertStringNotContainsString('PLASTO', $seederCode);
        $this->assertStringNotContainsString('PARAS', strtoupper($seederCode));

        $templateServiceCode = file_get_contents(app_path('Services/CategoryTemplateService.php'));
        $this->assertStringNotContainsString('PARAS', strtoupper($templateServiceCode));

        $tirpalSeederCode = file_get_contents(database_path('seeders/TirpalCategorySeeder.php'));
        $this->assertStringContainsString('Tirpal / Tarpaulin', $tirpalSeederCode);
        $this->assertStringContainsString('HDPE & LDPE Tirpal (Tarpaulin)', $tirpalSeederCode);
        $this->assertStringContainsString('Silpaulin Cross-Laminated Tirpal', $tirpalSeederCode);
        $this->assertStringContainsString('PVC Coated Nylon Tirpal', $tirpalSeederCode);
        $this->assertStringContainsString('Cotton Canvas Waterproof Tirpal', $tirpalSeederCode);
        $this->assertStringContainsString('Agri Pond Liner, Shade Net & UV Film', $tirpalSeederCode);
        $this->assertStringNotContainsString("'status'     => 'Active'", $tirpalSeederCode);
        $this->assertStringContainsString('resolveTableStatusValue', $tirpalSeederCode);

        $brandCtrl = file_get_contents(app_path('Http/Controllers/BrandController.php'));
        $this->assertStringNotContainsString("Category::where('status', 1)", $brandCtrl);
        $this->assertStringContainsString("Category::whereIn('status', [1, '1', 'Active', 'active'])", $brandCtrl);
    }

    public function test_resolve_table_status_value_handles_mysql_integer_and_enum_columns(): void
    {
        \Illuminate\Support\Facades\DB::shouldReceive('getDriverName')
            ->times(4)
            ->andReturn('mysql');
        \Illuminate\Support\Facades\DB::shouldReceive('selectOne')
            ->with("SHOW COLUMNS FROM `main_categories` LIKE 'status'")
            ->twice()
            ->andReturn((object) ['Type' => 'int(11)']);
        \Illuminate\Support\Facades\DB::shouldReceive('selectOne')
            ->with("SHOW COLUMNS FROM `categories` LIKE 'status'")
            ->twice()
            ->andReturn((object) ['Type' => "enum('Active','Deactive')"]);

        $this->assertSame(1, CategoryTemplateService::resolveTableStatusValue('main_categories', true));
        $this->assertSame(0, CategoryTemplateService::resolveTableStatusValue('main_categories', false));
        $this->assertSame('Active', CategoryTemplateService::resolveTableStatusValue('categories', true));
        $this->assertSame('Deactive', CategoryTemplateService::resolveTableStatusValue('categories', false));
    }

    public function test_dynamically_included_migrations_return_object_instances(): void
    {
        $migrationPaths = [
            'database/migrations/2026_12_26_100001_add_category_template_and_variant_fields.php',
            'database/migrations/2026_12_26_100002_seed_pipes_test_categories.php',
            'database/migrations/2026_12_26_100003_backfill_null_product_timestamps.php',
            'database/migrations/2026_12_26_150001_seed_tirpal_categories.php',
        ];

        foreach ($migrationPaths as $relPath) {
            $instance = include base_path($relPath);
            $this->assertTrue(is_object($instance), "{$relPath} must return an anonymous migration object when included.");
            $this->assertTrue(method_exists($instance, 'up'), "{$relPath} migration instance must define up().");
        }

        $expectedImages = [
            'category/tirpal-main-tarpaulin.png',
            'category/tirpal-hdpe-ldpe.png',
            'category/tirpal-silpaulin-cross-laminated.png',
            'category/tirpal-pvc-coated-nylon.png',
            'category/tirpal-cotton-canvas.png',
            'category/tirpal-agri-pond-liner-shade-net.png',
            'category/pipes-main-plumbing-fittings.png',
            'category/pipes-cpvc-system.png',
            'category/pipes-swr-drainage.png',
            'category/pipes-ecodrain-underground.png',
        ];
        foreach ($expectedImages as $relImg) {
            $this->assertFileExists(storage_path('app/public/' . $relImg));
        }

        $addNextCode = file_get_contents(resource_path('views/product/addnext.blade.php'));
        $this->assertStringContainsString('id="tirpalQuickRateBar"', $addNextCode);
        $this->assertStringContainsString('renderTirpalQuickRateBar()', $addNextCode);
        $this->assertStringContainsString('applyTirpalRateForGsm(', $addNextCode);

        $productCtrlCode = file_get_contents(app_path('Http/Controllers/ProductController.php'));
        $this->assertStringContainsString('array_unique(array_filter(array_map([Helper::class, \'imageUrl\'], $images)))', $productCtrlCode);
    }

    public function test_company_preferred_logo_or_photo_prefers_logo_then_banner(): void
    {
        $c1 = new \App\Models\Company(['logo' => 'company-logos/emta.png', 'photo' => '']);
        $this->assertSame('company-logos/emta.png', $c1->preferredLogoOrPhotoPath());

        $cUserLogo = new \App\Models\Company(['user_id' => 108, 'logo' => null, 'photo' => null]);
        $ownerUser = new \App\Models\User(['id' => 108]);
        $ownerUser->profilephoto = 'product/tarun-emta-logo.png';
        $cUserLogo->setRelation('user', $ownerUser);
        $this->assertSame('product/tarun-emta-logo.png', $cUserLogo->preferredLogoOrPhotoPath());

        $c2 = new \App\Models\Company(['logo' => null, 'photo' => 'product/shriram-banner.png']);
        $c2->setRelation('user', new \App\Models\User(['profilephoto' => '']));
        $this->assertSame('product/shriram-banner.png', $c2->preferredLogoOrPhotoPath());

        $c3 = new \App\Models\Company(['logo' => 'default.png', 'photo' => 'img/Apni-Factory-3.png']);
        $c3->setRelation('user', new \App\Models\User(['profilephoto' => 'default.png']));
        $this->assertSame('', $c3->preferredLogoOrPhotoPath());

        $appCtrl = file_get_contents(app_path('Http/Controllers/AppController.php'));
        $this->assertStringContainsString('preferredLogoOrPhotoPath()', $appCtrl);
        $this->assertStringContainsString("with('user:id,profilephoto')", $appCtrl);
        $this->assertStringContainsString("'brand_name' => \$prodBrandName", $appCtrl);
        $this->assertStringContainsString("\$rmn['brands'] =", $appCtrl);
    }
}
