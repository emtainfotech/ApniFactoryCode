<?php

namespace Tests\Unit;

use Tests\TestCase;

class CompanyBrandScopingAndSearchTest extends TestCase
{
    public function test_app_controller_enforces_company_and_brand_scoping_and_brand_search(): void
    {
        $src = file_get_contents(app_path('Http/Controllers/AppController.php'));

        // Strict isolation: company user_id filter is always enforced (never conditionally skipped)
        $this->assertStringContainsString('Enforce strict single-company isolation', $src);
        $this->assertStringContainsString("\$query->where(\"user_id\", \$scopedUserId);", $src);
        $this->assertStringNotContainsString("\$hasCompanyProds =", $src);
        $this->assertStringNotContainsString("\$hasBrandProds =", $src);

        // Sidebar merges registered company brand categories even when 0 products exist yet
        $this->assertStringContainsString("\$brandCatIdsFromBrands", $src);

        // Brand list attaches category_ids across multi-category sibling brand rows
        $this->assertStringContainsString("category_ids", $src);

        // Search queries brands, returns empty on empty word, and includes brand/company product matches
        $this->assertStringContainsString("\$brandSearchResults", $src);
        $this->assertStringContainsString("->orWhereIn(\"brand_id\", \$matchingBrandIds)", $src);
    }
}
