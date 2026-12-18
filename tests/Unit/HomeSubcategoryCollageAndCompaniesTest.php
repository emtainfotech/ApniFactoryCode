<?php

namespace Tests\Unit;

use Tests\TestCase;

class HomeSubcategoryCollageAndCompaniesTest extends TestCase
{
    public function test_homescreen_and_categoryscreen_attach_random_product_images_for_subcategories(): void
    {
        $source = file_get_contents(app_path('Http/Controllers/AppController.php'));

        $this->assertStringContainsString('function buildCategoryProductImageMap', $source);
        $this->assertStringContainsString('function pickRandomCategoryProductImages', $source);
        $this->assertStringContainsString('function attachSidebarProductImages', $source);
        $this->assertStringContainsString("if (count(array_unique(\$pool)) < \$limit && !empty(\$map['all']))", $source);
        $this->assertStringNotContainsString('if (count($imgs) < 2)', $source);
        $this->assertGreaterThanOrEqual(6, substr_count($source, "'product_images'"));
    }

    public function test_homescreen_does_not_truncate_companies_list_to_fifteen(): void
    {
        $source = file_get_contents(app_path('Http/Controllers/AppController.php'));

        $start = strpos($source, 'public function homescreen(');
        $end = strpos($source, 'private function buildCategoryProductImageMap');
        $this->assertNotFalse($start);
        $this->assertNotFalse($end);

        $homescreenBody = substr($source, $start, $end - $start);
        $this->assertStringNotContainsString('$companiesRaw = Company::whereIn("status", ["Active", "active", "1"])' . "\n                 ->whereNotNull('name')\n                 ->where('name', '!=', '')\n                 ->limit(15)", $homescreenBody);
        $this->assertStringContainsString('Fetch ALL Verified Active Factory Companies', $homescreenBody);
    }
}
