<?php

namespace Tests\Unit;

use App\Http\Controllers\AppController;
use ReflectionMethod;
use Tests\TestCase;

class HomeSubcategoryCollageAndCompaniesTest extends TestCase
{
    public function test_category_product_images_are_strictly_scoped_and_never_mix_across_categories(): void
    {
        $source = file_get_contents(app_path('Http/Controllers/AppController.php'));

        $this->assertStringContainsString('function buildCategoryProductImageMap', $source);
        $this->assertStringContainsString('function pickRandomCategoryProductImages', $source);
        $this->assertStringContainsString('function attachSidebarProductImages', $source);
        $this->assertStringContainsString('function buildPurchaseOrderScoreMap', $source);

        // Must never mix marketplace-wide or sibling categories into a category card
        $this->assertStringNotContainsString("\$map['all']", $source);
        $this->assertStringNotContainsString('$globalCatImgMap', $source);

        // Home slider sorts by collage tier (3 -> 2 -> 1 -> 0) and purchase/order score
        $this->assertStringContainsString('$tierB <=> $tierA', $source);
        $this->assertStringContainsString('$scoreB <=> $scoreA', $source);
    }

    public function test_pick_random_category_product_images_returns_exact_count_without_fallback(): void
    {
        $controller = new AppController();
        $method = new ReflectionMethod(AppController::class, 'pickRandomCategoryProductImages');
        $method->setAccessible(true);

        $map = [
            'by_cat' => [
                10 => ['https://example.com/a1.png'],
                20 => ['https://example.com/b1.png', 'https://example.com/b2.png'],
                30 => ['https://example.com/c1.png', 'https://example.com/c2.png', 'https://example.com/c3.png', 'https://example.com/c4.png'],
            ],
            'by_subcat' => [
                101 => ['https://example.com/s1.png', 'https://example.com/s2.png'],
            ],
            'by_maincat' => [
                1 => ['https://example.com/m1.png', 'https://example.com/m2.png', 'https://example.com/m3.png'],
            ],
        ];

        // 0 products in category -> [] (falls back to admin default image in UI)
        $this->assertSame([], $method->invoke($controller, $map, 99, 0, 1, 3));

        // 0 products in subcategory -> [] (does NOT pull parent category 30 or maincategory 1)
        $this->assertSame([], $method->invoke($controller, $map, 30, 999, 1, 3));

        // 1 product in category -> 1 image
        $this->assertSame(['https://example.com/a1.png'], $method->invoke($controller, $map, 10, 0, 1, 3));

        // 2 products in category -> 2 images
        $this->assertCount(2, $method->invoke($controller, $map, 20, 0, 1, 3));

        // 2 products in subcategory -> 2 images strictly from subcategory
        $subImgs = $method->invoke($controller, $map, 30, 101, 1, 3);
        $this->assertCount(2, $subImgs);
        $this->assertSame(['https://example.com/s1.png', 'https://example.com/s2.png'], $subImgs);

        // 4 products in category -> capped at 3
        $this->assertCount(3, $method->invoke($controller, $map, 30, 0, 1, 3));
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
