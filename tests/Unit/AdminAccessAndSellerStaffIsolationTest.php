<?php

namespace Tests\Unit;

use App\Filament\Pages\Auth\Login as FilamentAdminLogin;
use App\Http\Middleware\EnsureFilamentAdmin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class AdminAccessAndSellerStaffIsolationTest extends TestCase
{
    public function test_filament_admin_access_is_restricted_strictly_to_admins(): void
    {
        $userCode = file_get_contents(app_path('Models/User.php'));
        $this->assertNotFalse($userCode);

        $this->assertStringContainsString('public function canAccessFilament(): bool', $userCode);
        $this->assertStringContainsString('return $this->isAdmin();', $userCode);
        $this->assertStringContainsString(
            'if ($this->company()->exists() || $this->sellerStaff()->exists() || $this->isFieldAgent()) {',
            $userCode
        );

        $filamentConfig = require config_path('filament.php');
        $this->assertSame(FilamentAdminLogin::class, $filamentConfig['auth']['pages']['login']);
        $this->assertContains(EnsureFilamentAdmin::class, $filamentConfig['middleware']['auth']);

        $loginCode = file_get_contents(app_path('Filament/Pages/Auth/Login.php'));
        $this->assertNotFalse($loginCode);
        $this->assertStringContainsString('Seller and staff accounts cannot sign in to the Admin Panel', $loginCode);
        $this->assertStringContainsString('Filament::auth()->logout()', $loginCode);
    }

    public function test_ensure_filament_admin_middleware_blocks_seller_and_allows_admin(): void
    {
        $middleware = new EnsureFilamentAdmin();

        $sellerMock = new class extends User {
            public function isAdmin(): bool { return false; }
            public function canAccessFilament(): bool { return false; }
            public function isFieldAgent(): bool { return false; }
            public function isSellerOwner(): bool { return true; }
            public function isSeller(): bool { return true; }
        };

        $req = Request::create('/admin', 'GET');
        $req->setUserResolver(fn () => $sellerMock);
        $res = $middleware->handle($req, fn () => response('ADMIN_OK'));
        $this->assertTrue($res->isRedirect(url('/seller/dashboard')));

        $jsonReq = Request::create('/admin', 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
        $jsonReq->setUserResolver(fn () => $sellerMock);
        $jsonRes = $middleware->handle($jsonReq, fn () => response('ADMIN_OK'));
        $this->assertSame(403, $jsonRes->getStatusCode());

        $adminMock = new class extends User {
            public function isAdmin(): bool { return true; }
            public function canAccessFilament(): bool { return true; }
        };

        $adminReq = Request::create('/admin', 'GET');
        $adminReq->setUserResolver(fn () => $adminMock);
        $adminRes = $middleware->handle($adminReq, fn () => response('ADMIN_OK'));
        $this->assertSame('ADMIN_OK', $adminRes->getContent());
    }

    public function test_web_admin_routes_are_protected_by_admin_catalogue_middleware(): void
    {
        $routes = file_get_contents(base_path('routes/web.php'));
        $this->assertNotFalse($routes);

        $this->assertStringContainsString("Route::group(['middleware' => ['admin.catalogue']], function () {", $routes);
        $this->assertStringContainsString("Route::get('/admin/creditnotes'", $routes);
        $this->assertStringContainsString("Route::get('/admin/finance/settlements'", $routes);
        $this->assertStringContainsString("Route::get('/admin/returns'", $routes);
    }

    public function test_seller_controllers_and_views_resolve_parent_seller_for_staff_and_compile(): void
    {
        $controllers = [
            'app/Http/Controllers/AdminController.php',
            'app/Http/Controllers/OrderController.php',
            'app/Http/Controllers/ProductController.php',
            'app/Http/Controllers/ProductAttributesController.php',
            'app/Http/Controllers/CompanyController.php',
            'app/Http/Controllers/BrandController.php',
            'app/Http/Controllers/CouponController.php',
            'app/Http/Controllers/AdvertisementController.php',
            'app/Http/Controllers/BankDetailsController.php',
            'app/Http/Controllers/CategoryController.php',
            'app/Http/Controllers/ShadeCardController.php',
            'app/Http/Controllers/TicketController.php',
            'app/Http/Controllers/FaqController.php',
            'app/Http/Controllers/NotificationController.php',
            'app/Http/Controllers/PageController.php',
            'app/Http/Controllers/PaintPricingController.php',
            'app/Http/Controllers/SellerCategoryPricingController.php',
            'app/Http/Controllers/SellerInvoiceHubController.php',
            'app/Http/Controllers/FinancialSettlementWebController.php',
            'app/Http/Controllers/SellerDispatchWebController.php',
            'app/Http/Controllers/SellerReturnWebController.php',
            'app/Http/Controllers/SellerClaimWebController.php',
        ];

        foreach ($controllers as $rel) {
            $full = base_path($rel);
            $this->assertFileExists($full);
            $code = file_get_contents($full);
            $this->assertNotFalse($code);
            $this->assertStringContainsString(
                'resolveSeller',
                $code,
                "{$rel} should resolve parent seller account via resolveSellerUserId()/resolveSellerCompany()"
            );
        }

        $sidebar = file_get_contents(resource_path('views/sidebar.blade.php'));
        $this->assertStringContainsString('resolveSellerUserId', $sidebar);
        $this->assertStringContainsString('resolveSellerCompany', $sidebar);
        $this->assertNotEmpty(Blade::compileString($sidebar));

        $dash = file_get_contents(resource_path('views/seller/dashboard.blade.php'));
        $this->assertStringContainsString('isSellerStaff()', $dash);
        $this->assertNotEmpty(Blade::compileString($dash));
    }
}
