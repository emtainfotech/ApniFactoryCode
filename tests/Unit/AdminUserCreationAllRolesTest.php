<?php

namespace Tests\Unit;

use App\Models\Company;
use App\Models\Customer;
use App\Models\FieldAgent;
use App\Models\SellerStaff;
use App\Models\User;
use App\Services\UserProvisioningService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminUserCreationAllRolesTest extends TestCase
{
    public function test_user_resource_pages_and_migration_expose_all_roles_and_mobile_fields(): void
    {
        $resource = file_get_contents(app_path('Filament/Resources/UserResource.php'));
        $createPage = file_get_contents(app_path('Filament/Resources/UserResource/Pages/CreateUser.php'));
        $editPage = file_get_contents(app_path('Filament/Resources/UserResource/Pages/EditUser.php'));
        $migration = file_get_contents(base_path('database/migrations/2026_12_26_120001_add_profile_and_role_fields_to_users_table.php'));

        $this->assertNotFalse($resource);
        $this->assertNotFalse($createPage);
        $this->assertNotFalse($editPage);
        $this->assertNotFalse($migration);

        foreach ([
            "Select::make('role')",
            "Select::make('status')",
            "TextInput::make('name')",
            "TextInput::make('email')",
            "TextInput::make('mobile')",
            "TextInput::make('whatsappno')",
            "Textarea::make('address')",
            "TextInput::make('city')",
            "Select::make('state')",
            "TextInput::make('pincode')",
            "TextInput::make('seller_company_name')",
            "Select::make('seller_maincategory_id')",
            "TextInput::make('seller_gst')",
            "TextInput::make('buyer_gstorpan')",
            "Toggle::make('buyer_gst_verified')",
            "Select::make('staff_company_id')",
            "Select::make('staff_seller_role_id')",
            "TextInput::make('agent_code')",
            "TextInput::make('agent_territory')",
            "Textarea::make('notes')",
            "required(fn (string \$context): bool => \$context === 'create')",
        ] as $needle) {
            $this->assertStringContainsString($needle, $resource, "Missing {$needle} in UserResource");
        }

        $this->assertStringContainsString('createWithRole', $createPage);
        $this->assertStringContainsString('hydrateFormData', $editPage);
        $this->assertStringContainsString('updateWithRole', $editPage);

        foreach (['mobile', 'whatsappno', 'role', 'status', 'address', 'city', 'state', 'pincode', 'notes'] as $col) {
            $this->assertStringContainsString("'{$col}'", $migration);
        }

        $integrationBlade = file_get_contents(resource_path('views/filament/pages/integration-settings.blade.php'));
        $this->assertNotEmpty(Blade::compileString($integrationBlade));
        $this->assertStringContainsString('gstincheckKey', $integrationBlade);
    }

    public function test_provisioning_service_splits_and_hydrates_seller_buyer_admin_staff_and_agent_data(): void
    {
        $svc = new class extends UserProvisioningService {
            protected function ensureUsersProfileSchema(): void {}

            protected function getTableColumns(string $table): array
            {
                if ($table === 'users') {
                    return [
                        'id', 'name', 'email', 'mobile', 'whatsappno', 'role', 'status',
                        'address', 'city', 'state', 'pincode', 'notes', 'password',
                    ];
                }
                return [];
            }

            public function findCustomerForUser(User $user): ?Customer
            {
                return null;
            }
        };

        $sellerSplit = $svc->splitFormData([
            'role'                  => UserProvisioningService::ROLE_SELLER,
            'status'                => 'active',
            'name'                  => 'Gurjar Pipes Owner',
            'email'                 => 'gurjar@pipes.in',
            'mobile'                => '9988776655',
            'address'               => 'Plot 14, Industrial Area',
            'city'                  => 'Bhopal',
            'state'                 => 'Madhya Pradesh',
            'pincode'               => '462023',
            'password'              => 'hashed-pass',
            'seller_company_name'   => 'Gurjar Pipes Pvt Ltd',
            'seller_maincategory_id'=> 5,
            'seller_gst'            => '23AAHCH5310E1Z5',
        ]);
        $this->assertSame('seller', $sellerSplit['role']);
        $this->assertSame('9988776655', $sellerSplit['user_data']['mobile']);
        $this->assertSame('9988776655', $sellerSplit['user_data']['whatsappno']);
        $this->assertArrayNotHasKey('seller_company_name', $sellerSplit['user_data']);
        $this->assertSame('Gurjar Pipes Pvt Ltd', $sellerSplit['role_data']['seller_company_name']);

        // Editing without entering a new password omits password from user_data
        $editSplit = $svc->splitFormData([
            'role'     => UserProvisioningService::ROLE_BUYER,
            'name'     => 'Shree Buyer',
            'email'    => 'buyer@example.com',
            'mobile'   => '8899001122',
            'password' => '',
            'buyer_gstorpan' => '08AAACA3622K1ZV',
        ]);
        $this->assertSame('buyer', $editSplit['role']);
        $this->assertArrayNotHasKey('password', $editSplit['user_data']);
        $this->assertSame('08AAACA3622K1ZV', $editSplit['role_data']['buyer_gstorpan']);

        // Admin role access vs Seller/Buyer/Staff/Agent isolation
        $explicitAdmin = new class extends User {
            public function company() { return $this->newQuery()->whereRaw('1=0'); }
            public function sellerStaff() { return $this->newQuery()->whereRaw('1=0'); }
            public function isFieldAgent(): bool { return false; }
        };
        // Direct check with mock relation methods via subclass verifying role resolution & admin access
        $adminModel = new class(['role' => 'admin', 'email' => 'ops@apnifactory.co.in']) extends User {
            public function isFieldAgent(): bool { return false; }
            public function company() { return new class { public function exists() { return false; } }; }
            public function sellerStaff() { return new class { public function exists() { return false; } }; }
        };
        $this->assertTrue($adminModel->isAdmin());
        $this->assertSame('admin', $adminModel->resolveAccountRole());

        $sellerModel = new class(['role' => 'seller', 'email' => 'admin@factory.in']) extends User {
            public function isFieldAgent(): bool { return false; }
            public function company() { return new class { public function exists() { return true; } }; }
            public function sellerStaff() { return new class { public function exists() { return false; } }; }
        };
        $this->assertFalse($sellerModel->isAdmin());
        $this->assertSame('seller', $sellerModel->resolveAccountRole());

        // Hydrate legacy seller record missing users.mobile from linked Company
        $legacySeller = new User(['id' => 1108, 'name' => 'Gurjar Pipes', 'email' => 'emtainfotech@gmail.com', 'password' => 'secret-hash']);
        $legacyCompany = new Company([
            'user_id'         => 1108,
            'name'            => 'Gurjar Pipes Pvt Ltd',
            'mobile'          => '9826000000',
            'gst'             => '23BPYPV2986L1ZO',
            'city'            => 'Indore',
            'state'           => 'Madhya Pradesh',
            'pincode'         => '452001',
            'address'         => 'Sanwer Road, Indore',
            'maincategory_id' => 5,
            'status'          => '1',
            'allow_purchase'  => true,
        ]);
        $legacySeller->setRelation('company', $legacyCompany);
        $legacySeller->setRelation('sellerStaff', null);
        $legacySeller->setRelation('fieldAgent', null);

        $hydrated = $svc->hydrateFormData($legacySeller, $legacySeller->toArray());
        $this->assertSame('9826000000', $hydrated['mobile']);
        $this->assertSame('Gurjar Pipes Pvt Ltd', $hydrated['seller_company_name']);
        $this->assertSame('23BPYPV2986L1ZO', $hydrated['seller_gst']);
        $this->assertSame('Indore', $hydrated['city']);
        $this->assertArrayNotHasKey('password', $hydrated);
    }
}
