<?php

namespace Tests\Unit;

use Tests\TestCase;

class AdminCompanyStaffVisibilityTest extends TestCase
{
    public function test_user_resource_excludes_non_owner_seller_staff_accounts(): void
    {
        $userResource = file_get_contents(app_path('Filament/Resources/UserResource.php'));
        $this->assertNotFalse($userResource);

        $this->assertStringContainsString('public static function getEloquentQuery(): Builder', $userResource);
        $this->assertStringContainsString("orWhereDoesntHave('sellerStaff')", $userResource);
        $this->assertStringContainsString("whereHas('company')", $userResource);
        $this->assertStringContainsString('static::getEloquentQuery()->count()', $userResource);
    }

    public function test_company_resource_mounts_staff_relation_manager_and_staff_overview(): void
    {
        $companyResource = file_get_contents(app_path('Filament/Resources/CompanyResource.php'));
        $this->assertNotFalse($companyResource);

        $this->assertStringContainsString('RelationManagers\StaffRelationManager::class', $companyResource);
        $this->assertStringContainsString("Section::make('Company Staff Members')", $companyResource);
        $this->assertStringContainsString("counts('staff')", $companyResource);

        $relationPath = app_path('Filament/Resources/CompanyResource/RelationManagers/StaffRelationManager.php');
        $this->assertFileExists($relationPath);
        $relationCode = file_get_contents($relationPath);
        $this->assertNotFalse($relationCode);

        $this->assertStringContainsString("protected static string \$relationship = 'staff';", $relationCode);
        $this->assertStringContainsString("BadgeColumn::make('user_id')", $relationCode);
        $this->assertStringContainsString("TextColumn::make('user.name')", $relationCode);
        $this->assertStringContainsString("BadgeColumn::make('role.label')", $relationCode);
        $this->assertStringContainsString("ToggleColumn::make('is_active')", $relationCode);
    }
}
