<?php

namespace Tests\Unit;

use App\Services\CategoryTemplateService;
use Tests\TestCase;

class CategoryTemplateCatalogueTest extends TestCase
{
    public function test_category_template_resolution_handles_pipes_tanks_bath_adhesives_and_paints(): void
    {
        $this->assertSame(
            CategoryTemplateService::TYPE_PIPES_FITTINGS,
            CategoryTemplateService::resolveCatalogueType(null, null, 'Pipes & Fittings', 'PARAS CPVC Pipes & Fittings')
        );
        $this->assertSame(
            CategoryTemplateService::TYPE_PIPES_FITTINGS,
            CategoryTemplateService::resolveCatalogueType(null, null, 'Plumbing', 'SWR Drainage System')
        );
        $this->assertSame(
            CategoryTemplateService::TYPE_PIPES_FITTINGS,
            CategoryTemplateService::resolveCatalogueType(null, null, 'Plumbing', 'Eco-Drain Underground Pipe')
        );
        $this->assertSame(
            CategoryTemplateService::TYPE_WATER_TANKS,
            CategoryTemplateService::resolveCatalogueType(null, null, 'Water Storage', 'Plasto 6 Layer Water Tank')
        );
        $this->assertSame(
            CategoryTemplateService::TYPE_BATH_FITTINGS,
            CategoryTemplateService::resolveCatalogueType(null, null, 'Sanitaryware', 'PTMT Taps & Faucets')
        );
        $this->assertSame(
            CategoryTemplateService::TYPE_ADHESIVES_CHEMICALS,
            CategoryTemplateService::resolveCatalogueType(null, null, 'Plumbing Accessories', 'CPVC Solvent Cement')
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

    public function test_pipes_template_config_matches_catalogue_dimensions(): void
    {
        $cfg = CategoryTemplateService::getTemplateConfig(CategoryTemplateService::TYPE_PIPES_FITTINGS);

        $this->assertFalse($cfg['supports_shades']);
        $this->assertSame('Size (Inch)', $cfg['ui_labels']['size_label']);
        $this->assertSame('Size (mm)', $cfg['ui_labels']['size_mm_label']);
        $this->assertSame('Std. Pkg. (Pcs/Box)', $cfg['ui_labels']['pcs_label']);

        $specKeys = array_column($cfg['spec_fields'], 'key');
        foreach (['pipe_system', 'pressure_class', 'joint_type', 'length_spec', 'isi_standard', 'door_jali_option', 'finish_color'] as $key) {
            $this->assertContains($key, $specKeys);
        }

        $this->assertArrayHasKey('cpvc_standard', $cfg['preset_groups']);
        $this->assertArrayHasKey('swr_ecodrain', $cfg['preset_groups']);
        $this->assertArrayHasKey('reducers', $cfg['preset_groups']);

        $paintCfg = CategoryTemplateService::getTemplateConfig(CategoryTemplateService::TYPE_PAINTS);
        $this->assertTrue($paintCfg['supports_shades']);
    }

    public function test_spec_items_and_variant_label_formatting(): void
    {
        $specItems = CategoryTemplateService::formatSpecItemsForDisplay(CategoryTemplateService::TYPE_PIPES_FITTINGS, [
            'pipe_system'    => 'CPVC Hot & Cold Water System',
            'pressure_class' => 'SDR-11',
            'length_spec'    => 'N/A',
            'empty_field'    => '',
        ]);

        $this->assertCount(2, $specItems);
        $this->assertSame('Pipe / Fitting System', $specItems[0]['label']);
        $this->assertSame('CPVC Hot & Cold Water System', $specItems[0]['value']);
        $this->assertSame('Class / SDR / Schedule', $specItems[1]['label']);
        $this->assertSame('SDR-11', $specItems[1]['value']);

        $this->assertSame(
            '1/2" (15 mm) • SDR-11 (3m)',
            CategoryTemplateService::buildVariantLabel('1/2"', '15 mm', 'SDR-11 (3m)')
        );
    }

    public function test_admin_seller_and_api_files_integrate_category_templates_with_valid_syntax(): void
    {
        $mainCatRes = file_get_contents(app_path('Filament/Resources/MainCategoryResource.php'));
        $catRes = file_get_contents(app_path('Filament/Resources/CategoryResource.php'));
        $prodRes = file_get_contents(app_path('Filament/Resources/ProductResource.php'));

        $this->assertStringContainsString('catalogue_type', $mainCatRes);
        $this->assertStringContainsString('catalogue_type', $catRes);
        $this->assertStringContainsString('category_specifications', $prodRes);

        $helperCode = file_get_contents(app_path('Helper/helper.php'));
        $this->assertStringContainsString('CategoryTemplateService', $helperCode);

        $ctrlCode = file_get_contents(app_path('Http/Controllers/ProductController.php'));
        $this->assertStringContainsString('category_specifications', $ctrlCode);
        $this->assertStringContainsString('size_inch', $ctrlCode);

        $appCtrl = file_get_contents(app_path('Http/Controllers/AppController.php'));
        $this->assertStringContainsString('supports_shades', $appCtrl);
        $this->assertStringContainsString('catalogue_type', $appCtrl);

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
        $this->assertStringContainsString('uPVC Plumbing Pipes & Fittings', $seederCode);
        $this->assertStringContainsString('SWR Drainage Pipes & Fittings', $seederCode);
        $this->assertStringContainsString('Eco-Drain Underground Pipes', $seederCode);
    }
}
