<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\ShadeCardController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\AdvertisementController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\BankDetailsController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\ProductAttributesController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PaintPricingController;
use App\Http\Controllers\BoxPackingController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
///testing
use App\Console\Commands\ProcessSellerCreditNote;

Route::get('/run-process-seller', function () {
    // Instantiate the class manually and invoke the handle method
    $command = new ProcessSellerCreditNote();
    $command->handle();

    return "The credit script has run successfully! Check your database or logs.";
});
///end testing
Route::get('/livewire/livewire.js', function () {
    $path = public_path('vendor/livewire/livewire.js');
    if (file_exists($path)) {
        return response()->file($path, [
            'Content-Type' => 'application/javascript; charset=utf-8',
        ]);
    }
    return (new \Livewire\Controllers\LivewireJavaScriptAssets)->source();
});

// Universal image serving handler with multi-path resolution and placeholder fallback
$serveStorageFile = function ($path) {
    $clean = ltrim($path, '/');
    $clean = preg_replace('#^(public/)?(storage/|app/public/)+#', '', $clean);
    $decodedClean = urldecode($clean);

    $candidates = [
        storage_path('app/public/' . $decodedClean),
        public_path('storage/' . $decodedClean),
        base_path('storage/app/public/' . $decodedClean),
        storage_path('app/public/product/' . basename($decodedClean)),
        public_path('storage/app/public/' . $decodedClean),
        public_path('upload/' . $decodedClean),
        public_path('uploads/' . $decodedClean),
        public_path($decodedClean),
        base_path($decodedClean),
        storage_path('app/public/' . $clean),
        public_path('storage/' . $clean),
    ];

    foreach ($candidates as $filePath) {
        if (!empty($filePath) && file_exists($filePath) && is_file($filePath)) {
            return response()->file($filePath, [
                'Cache-Control' => 'public, max-age=86400',
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'GET, OPTIONS',
            ]);
        }
    }

    // Graceful fallback to default logo/placeholder so no page gets broken image icons
    $fallbacks = [
        public_path('img/Apni-Factory-3.png'),
        storage_path('app/public/default.png'),
        public_path('img/avatar-2.png'),
    ];
    foreach ($fallbacks as $fallback) {
        if (file_exists($fallback) && is_file($fallback)) {
            return response()->file($fallback, [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'public, max-age=3600',
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'GET, OPTIONS',
            ]);
        }
    }

    abort(404);
};

Route::get('/public/storage/app/public/{path}', $serveStorageFile)->where('path', '.*');
Route::get('/public/storage/{path}', $serveStorageFile)->where('path', '.*');
Route::get('/storage/app/public/{path}', $serveStorageFile)->where('path', '.*');
Route::get('/storage/{path}', $serveStorageFile)->where('path', '.*');

Route::post('/seller/getmidcidbybid', [Helper::class,"getmidcidbybid"]);
Route::post('/getmidcidbybid', [Helper::class,"getmidcidbybid"]);
Route::get('/', function () {
    return view('welcome');
});

// iOS & Mobile Progressive Web App (Full B2B Storefront + PayU Web Checkout)
Route::get('/app', [\App\Http\Controllers\MobileWebAppController::class, 'index'])->name('mobile.app');
Route::get('/ios', fn () => redirect('/app'));
Route::get('/mobile', fn () => redirect('/app'));
Route::get('/app/manifest.json', [\App\Http\Controllers\MobileWebAppController::class, 'manifest']);
Route::get('/app/sw.js', [\App\Http\Controllers\MobileWebAppController::class, 'serviceWorker']);
Route::match(['get', 'post'], '/app/payu/success', [\App\Http\Controllers\MobileWebAppController::class, 'payuSuccess']);
Route::match(['get', 'post'], '/app/payu/failure', [\App\Http\Controllers\MobileWebAppController::class, 'payuFailure']);
Route::post('/verify-gst', [CustomerController::class,'verifyGST_registration'])->name('verify.gst');
Route::post('/verification/send-email-otp', [\App\Http\Controllers\Auth\VerificationController::class, 'sendEmailOtp'])->name('verification.send-email-otp');
Route::post('/verification/send-mobile-otp', [\App\Http\Controllers\Auth\VerificationController::class, 'sendMobileOtp'])->name('verification.send-mobile-otp');
Route::get('/TermsAndCondition', [PageController::class, "termconditionpg_onregisterpage"]);
Route::get('invoice/order/{no}', [OrderController::class,"invoiceforappuser"]);
Route::post('/seller/getshadecardlist', [Helper::class,"getshadecardlistbycatforajax"]);
Route::post('/seller/getsubcat', [Helper::class,"getsubcatfordropdown"]);
Route::post('/seller/getbrandlist', [Helper::class,"getbrandforajax"]);
Route::post('/seller/getproductlist', [Helper::class,"getproductlistforajax"]);
Route::post('/seller/updateattributeprice', [ProductAttributesController::class,"updateattributeprice"]);
Route::get('/seller/signup', function (){  return view('seller.signup'); });
Route::post('/seller/signup', [AdminController::class,"store"])->name('sellerregistration');
////////////////////seller routes
Route::get('/seller/login', [AdminController::class,"login"]);
Route::get('/run-migrations', function () {
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $output = \Illuminate\Support\Facades\Artisan::output();
        return response("<h3>Migrations Executed Successfully!</h3><pre>{$output}</pre><br><a href='/seller/product/add'>Go to Add Product</a>");
    } catch (\Throwable $e) {
        return response("<h3>Migration Output/Error:</h3><pre>" . $e->getMessage() . "</pre>", 500);
    }
});

Route::group(['middleware' => ['auth']], function () { 
        Route::get('/seller/dashboard', [AdminController::class,"index"]);
        Route::get('/seller/profile', [CompanyController::class,"profile_sellerview"]);
        Route::post('/seller/update-image', [CompanyController::class, 'updateImage'])->name('profile.update.image');
        Route::get('/seller/brand', [BrandController::class,"index"]);
        Route::post('/seller/brand', [BrandController::class,"store"]);
        Route::match(['put', 'post'], '/seller/brand/update-image', [BrandController::class, 'updateImage'])->name('seller.brand.update-image');
        Route::post('/seller/brand/edit', [BrandController::class, 'editDetails'])->name('seller.brand.edit');
        Route::post('/seller/brand/toggle-status', [BrandController::class, 'toggleStatus'])->name('seller.brand.toggle-status');
        Route::post('/seller/brand/delete', [BrandController::class, 'deleteGroup'])->name('seller.brand.delete');
        Route::post('/seller/brand/{id}', [BrandController::class,"update"])->whereNumber('id')->name('brand.update');
        Route::delete('/seller/brand/{brand}', [BrandController::class,"destroy"])->name('brand.delete');
        
        Route::post('/seller/getmaincatandcatbybrand', [Helper::class,"getmaincatandcatbybrand"]);
        Route::get('/seller/product', [ProductController::class,"list"])->name('product.list');
        Route::get('/seller/product/bulk-upload', [ProductController::class, 'bulkUploadView'])->name('seller.product.bulk-upload');
        Route::post('/seller/product/bulk-upload', [ProductController::class, 'processBulkUpload'])->name('seller.product.bulk-upload.process');
        Route::get('/seller/product/bulk-sample-excel', [ProductController::class, 'downloadBulkSampleExcel'])->name('seller.product.bulk-sample-excel');
        Route::get('/seller/product/bulk-sample', [ProductController::class, 'downloadBulkSampleCsv'])->name('seller.product.bulk-sample');
        Route::get('/seller/product/add', [ProductController::class,"addform"]);
        Route::post('/seller/product/add', function (\Illuminate\Http\Request $request) {
            $data['title'] = 'Add Product Pricing & Review';
            $data['formdata'] = $request->all();
            $data['formfiles'] = $_FILES;

            $mainCatId = $request->input('maincategory');
            $catId = $request->input('category');
            $pricingService = app(\App\Services\PaintPricingService::class);
            $commissionRate = $pricingService->getEffectiveCommissionRate(
                Auth::user()->resolveSellerUserId(),
                null,
                $catId,
                null,
                $mainCatId
            );

            $data['commissionRate'] = $commissionRate;
            $data['mainCategory'] = \App\Models\MainCategory::find($mainCatId);
            $data['category'] = \App\Models\Category::find($catId);
            $data['step1Groups'] = !empty($request->input('selected_groups_json')) 
                ? (is_string($request->input('selected_groups_json')) ? json_decode($request->input('selected_groups_json'), true) : $request->input('selected_groups_json')) 
                : [];
            $catalogueType = \App\Services\CategoryTemplateService::resolveCatalogueType(
                (int) $mainCatId,
                (int) $catId,
                $data['mainCategory']?->name,
                $data['category']?->name,
                $request->input('catalogue_type')
            );
            $data['catalogueType'] = $catalogueType;
            $data['templateConfig'] = \App\Services\CategoryTemplateService::getTemplateConfig($catalogueType);
            $data['categorySpecifications'] = !empty($request->input('category_specifications_json'))
                ? (is_string($request->input('category_specifications_json')) ? (json_decode($request->input('category_specifications_json'), true) ?: []) : (array) $request->input('category_specifications_json'))
                : [];
            $data['step1CategoryVariants'] = !empty($request->input('category_variants_json'))
                ? (is_string($request->input('category_variants_json')) ? (json_decode($request->input('category_variants_json'), true) ?: []) : (array) $request->input('category_variants_json'))
                : [];
            $data['allBoxPackings'] = \App\Helper\Helper::sortBoxPackings(
                \App\Models\BoxPacking::whereIn('status', ['1', 'Active', 1])
                    ->get(['id', 'name', 'pcs'])
            );

            return view('product.addnext', $data);
        });

Route::delete('/product/filter/{id}', [ProductController::class, 'destroyFilter'])->name('product.filter.delete');
        Route::post('/seller/product/addnext', [ProductController::class,"store"])->name('product.store');
        Route::post('/seller/product/ajax-init', [ProductController::class, 'ajaxStoreInit'])->name('seller.product.ajax-init');
        Route::post('/seller/product/{id}/ajax-upload-image', [ProductController::class, 'ajaxUploadImage'])->name('seller.product.ajax-upload-image')->whereNumber('id');
        Route::post('/seller/product/{id}/ajax-save-skus', [ProductController::class, 'ajaxStoreSkus'])->name('seller.product.ajax-save-skus')->whereNumber('id');
        Route::post('/seller/product/{id}/ajax-finalize', [ProductController::class, 'ajaxStoreFinalize'])->name('seller.product.ajax-finalize')->whereNumber('id');
        Route::delete('/seller/product/{product}', [ProductController::class,"destroy"])->name('product.delete');
        Route::get('/seller/product/edit/{id}', [ProductController::class,"editview"])->name('product.edit');
        Route::post('/seller/product/edit/{id}', [ProductController::class,"update"]);
        Route::post('/seller/product/{id}/update-group-pricing', [ProductController::class, 'updateGroupPricing'])->name('seller.product.update-group-pricing')->whereNumber('id');
        Route::post('/seller/product/{id}/add-shade-to-group', [ProductController::class, 'addShadeToGroup'])->name('seller.product.add-shade-to-group')->whereNumber('id');
        Route::post('/seller/product/{id}/remove-shade-from-group', [ProductController::class, 'removeShadeFromGroup'])->name('seller.product.remove-shade-from-group')->whereNumber('id');
        Route::post('/seller/product/{id}/create-shade-group', [ProductController::class, 'createShadeGroup'])->name('seller.product.create-shade-group')->whereNumber('id');
        Route::post('/seller/product/{id}/manage-group-size', [ProductController::class, 'manageGroupSize'])->name('seller.product.manage-group-size')->whereNumber('id');
        Route::post('/seller/boxpacking/quick-create', [BoxPackingController::class, 'quickStore'])->name('seller.boxpacking.quick-create');
        Route::post('/seller/addproductattribute', [ProductAttributesController::class,"store"])->name('product.addproductattribute');
        
        // Paint & Universal Smart Pricing Routes (Product-wise and Category-wise)
        Route::get('/seller/paint-pricing', [PaintPricingController::class, 'index'])->name('seller.paint-pricing.index');
        Route::get('/seller/paint-pricing/data/{id}', [PaintPricingController::class, 'getFamilyPricingData'])->name('seller.paint-pricing.data');
        Route::post('/seller/paint-pricing/preview', [PaintPricingController::class, 'preview'])->name('seller.paint-pricing.preview');
        Route::post('/seller/paint-pricing/apply', [PaintPricingController::class, 'apply'])->name('seller.paint-pricing.apply');
        Route::post('/seller/paint-pricing/category/preview', [PaintPricingController::class, 'categoryPreview'])->name('seller.paint-pricing.category.preview');
        Route::post('/seller/paint-pricing/category/apply', [PaintPricingController::class, 'categoryApply'])->name('seller.paint-pricing.category.apply');
        Route::post('/seller/paint-pricing/sku-override', [PaintPricingController::class, 'updateSingleSku'])->name('seller.paint-pricing.sku-override');
        Route::get('/seller/paint-pricing/audit/{id}', [PaintPricingController::class, 'auditHistory'])->name('seller.paint-pricing.audit');
        
        // Seller Category Product Pricing & Offer Manager
        Route::get('/seller/category-pricing', [\App\Http\Controllers\SellerCategoryPricingController::class, 'index'])->name('seller.category-pricing.index');
        Route::post('/seller/category-pricing/update-sku', [\App\Http\Controllers\SellerCategoryPricingController::class, 'updateSku'])->name('seller.category-pricing.update-sku');
        Route::post('/seller/category-pricing/bulk-apply', [\App\Http\Controllers\SellerCategoryPricingController::class, 'bulkApply'])->name('seller.category-pricing.bulk-apply');
         
        Route::get('/seller/coupon', [CouponController::class,"index"]);
        Route::post('/seller/coupon', [CouponController::class,"store"]);
        Route::delete('/seller/coupon/{coupon}', [CouponController::class,"destroy"])->name('coupon.delete');
        
        Route::get('/seller/managecolor', [ShadeCardController::class,"index"]);
        Route::post('/seller/managecolor', [ShadeCardController::class,"sendrequesttoadmin"]);
        
        Route::get('/seller/category', [CategoryController::class,"index"]);
        Route::post('/seller/category', [CategoryController::class,"sendrequesttoadmin"]);
        
        Route::get('/seller/advertisement', [AdvertisementController::class,"index"]);
        Route::post('/seller/advertisement', [AdvertisementController::class,"store"]);
        Route::delete('/seller/advertisement/{advertisement}', [AdvertisementController::class,"destroy"])->name('advertisement.delete');
        
        Route::get('/seller/page/{name}', [PageController::class,"sellerview"])->name("seller.page");
        Route::post('/seller/page/{name}', [PageController::class,"addrupdatepage"]);
        
        Route::get('/seller/faq', [FaqController::class,"sellerview"]);
        Route::post('/seller/faq', [FaqController::class,"store"]);
        Route::delete('/seller/faq/{faq}', [FaqController::class,"destroy"])->name('faq.delete');
        
        Route::get('/seller/bank-detail', [BankDetailsController::class,"index"]);
        Route::post('/seller/bank-detail', [BankDetailsController::class,"store"]);
        
        Route::get('/seller/ticketsupport', [TicketController::class,"index"]);
        Route::post('/seller/ticketsupport', [TicketController::class,"store"]);
        Route::delete('/seller/ticketsupport/{ticketsupport}', [TicketController::class,"destroy"])->name('ticketsupport.delete');
        
        Route::get('/seller/order', [OrderController::class,"sellerorderlist"])->name('order.list'); 
        Route::get('/seller/order/{order}', [OrderController::class,"show"])->name('order.detail'); 
        Route::post('/seller/order/{order}', [OrderController::class,"update"])->name('order.update');
        Route::get('/seller/order/{order}/pdf', [OrderController::class, 'OrderInvoiceForSeller'])->name('order.orderinvoice');
        
         Route::get('/seller/help', [PageController::class,"helppageofseller"]);
        Route::get('/seller/creditnotes', [PageController::class,"creditnotesofseller"]);
        Route::get('/seller/creditdetail/{id}', [PageController::class,"creditnotes_details"])->name('creditnotes.detail');
        Route::get('/seller/invoices', [\App\Http\Controllers\SellerInvoiceHubController::class, 'index'])->name('seller.invoices.index');
        Route::post('/seller/invoices/{order}/upload', [\App\Http\Controllers\SellerInvoiceHubController::class, 'uploadSellerInvoice'])->name('seller.invoices.upload');
        Route::get('/settlements/{id}/statement-pdf', [\App\Http\Controllers\FinancialSettlementWebController::class, 'downloadSettlementPdf'])->name('settlement.statement.pdf')->whereNumber('id');
        Route::get('/seller/transection', [PageController::class,"sellertransections"]);
        Route::get('/invoice/{id}/pdf', [OrderController::class, 'generatePdf_ofcreditnotetoseller'])->name('invoice.pdf');
        
        Route::get('/seller/citynotallow', [CompanyController::class,"restrictedcity"]);
        Route::post('/seller/citynotallow', [CompanyController::class,"update_restrictedcity"]);
        
        Route::post('/seller/profile/{id}', [CompanyController::class,"update"]);
        
        // Seller Real-Time Notifications
        Route::get('/seller/notifications', [\App\Http\Controllers\NotificationController::class, 'indexSeller'])->name('seller.notifications.index');
        Route::get('/seller/notifications/live', [\App\Http\Controllers\NotificationController::class, 'getSellerHeaderData'])->name('seller.notifications.live');
        Route::post('/seller/notifications/mark-read/{id}', [\App\Http\Controllers\NotificationController::class, 'markSellerAsRead'])->name('seller.notifications.mark-read');
        Route::post('/seller/notifications/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllSellerAsRead'])->name('seller.notifications.mark-all-read');

        // --- Seller Staff Management (Phase 2.1) ---
        Route::get('/seller/staff', [\App\Http\Controllers\SellerStaffWebController::class, 'index'])->name('seller.staff.index');
        Route::get('/seller/staff/create', [\App\Http\Controllers\SellerStaffWebController::class, 'create'])->name('seller.staff.create');
        Route::post('/seller/staff', [\App\Http\Controllers\SellerStaffWebController::class, 'store'])->name('seller.staff.store');
        Route::get('/seller/staff/{id}', [\App\Http\Controllers\SellerStaffWebController::class, 'show'])->name('seller.staff.show');
        Route::patch('/seller/staff/{id}/role', [\App\Http\Controllers\SellerStaffWebController::class, 'assignRole'])->name('seller.staff.assign-role');
        Route::patch('/seller/staff/{id}/permissions', [\App\Http\Controllers\SellerStaffWebController::class, 'updatePermissions'])->name('seller.staff.update-permissions');
        Route::patch('/seller/staff/{id}/deactivate', [\App\Http\Controllers\SellerStaffWebController::class, 'deactivate'])->name('seller.staff.deactivate');
        Route::patch('/seller/staff/{id}/activate', [\App\Http\Controllers\SellerStaffWebController::class, 'activate'])->name('seller.staff.activate');
        Route::get('/seller/staff/{id}/activity', [\App\Http\Controllers\SellerStaffWebController::class, 'activity'])->name('seller.staff.activity');

        // --- Seller Catalogue Excel Export (Phase 2.2) ---
        Route::get('/seller/catalogue/export', [\App\Http\Controllers\SellerCatalogueExportWebController::class, 'index'])->name('seller.catalogue.export');
        Route::post('/seller/catalogue/export', [\App\Http\Controllers\SellerCatalogueExportWebController::class, 'export'])->name('seller.catalogue.export.process');
        Route::get('/seller/catalogue/export/history', [\App\Http\Controllers\SellerCatalogueExportWebController::class, 'history'])->name('seller.catalogue.export.history');
        Route::get('/seller/catalogue/export/{id}/download', [\App\Http\Controllers\SellerCatalogueExportWebController::class, 'download'])->name('seller.catalogue.export.download');

        // --- Seller Catalogue Excel Import (Phase 2.3) ---
        Route::get('/seller/catalogue/import/template', [\App\Http\Controllers\SellerCatalogueImportWebController::class, 'template'])->name('seller.catalogue.import.template');
        Route::get('/seller/catalogue/import', [\App\Http\Controllers\SellerCatalogueImportWebController::class, 'index'])->name('seller.catalogue.import');
        Route::post('/seller/catalogue/import/validate', [\App\Http\Controllers\SellerCatalogueImportWebController::class, 'validateUpload'])->name('seller.catalogue.import.validate');
        Route::get('/seller/catalogue/import/{id}/preview', [\App\Http\Controllers\SellerCatalogueImportWebController::class, 'preview'])->name('seller.catalogue.import.preview');
        Route::post('/seller/catalogue/import/{id}/confirm', [\App\Http\Controllers\SellerCatalogueImportWebController::class, 'confirm'])->name('seller.catalogue.import.confirm');
        Route::get('/seller/catalogue/import/history', [\App\Http\Controllers\SellerCatalogueImportWebController::class, 'history'])->name('seller.catalogue.import.history');
        Route::get('/seller/catalogue/import/{id}/errors', [\App\Http\Controllers\SellerCatalogueImportWebController::class, 'errors'])->name('seller.catalogue.import.errors');

        // --- Seller Catalogue Bulk Management (Phase 2.4) ---
        Route::get('/seller/catalogue/bulk', [\App\Http\Controllers\SellerCatalogueBulkWebController::class, 'index'])->name('seller.catalogue.bulk');
        Route::post('/seller/catalogue/bulk/preview', [\App\Http\Controllers\SellerCatalogueBulkWebController::class, 'preview'])->name('seller.catalogue.bulk.preview');
        Route::post('/seller/catalogue/bulk/{id}/confirm', [\App\Http\Controllers\SellerCatalogueBulkWebController::class, 'confirm'])->name('seller.catalogue.bulk.confirm')->whereNumber('id');
        Route::get('/seller/catalogue/bulk/history', [\App\Http\Controllers\SellerCatalogueBulkWebController::class, 'history'])->name('seller.catalogue.bulk.history');

        // --- Seller Catalogue Approval Workflow (Phase 2.5) ---
        Route::get('/seller/catalogue/submissions', [\App\Http\Controllers\SellerCatalogueApprovalWebController::class, 'index'])->name('seller.catalogue.submissions');
        Route::get('/seller/catalogue/submissions/{id}', [\App\Http\Controllers\SellerCatalogueApprovalWebController::class, 'show'])->name('seller.catalogue.submissions.show')->whereNumber('id');
        Route::post('/seller/catalogue/submissions/{id}/validate', [\App\Http\Controllers\SellerCatalogueApprovalWebController::class, 'validateProduct'])->name('seller.catalogue.submissions.validate')->whereNumber('id');
        Route::post('/seller/catalogue/submissions/{id}/submit', [\App\Http\Controllers\SellerCatalogueApprovalWebController::class, 'submit'])->name('seller.catalogue.submissions.submit')->whereNumber('id');
        Route::post('/seller/catalogue/submissions/{id}/resubmit', [\App\Http\Controllers\SellerCatalogueApprovalWebController::class, 'resubmit'])->name('seller.catalogue.submissions.resubmit')->whereNumber('id');

        // --- Seller Catalogue Dashboard & Performance Analytics (Phase 2.6) ---
        Route::get('/seller/catalogue/analytics', [\App\Http\Controllers\SellerCatalogueAnalyticsWebController::class, 'index'])->name('seller.catalogue.analytics');

        // --- Phase 3.1: Dynamic Price Revision Engine (Seller Web Portal) ---
        Route::get('/seller/pricing/revisions',          [\App\Http\Controllers\SellerPriceRevisionWebController::class, 'index'])->name('seller.pricing.revisions.index');
        Route::get('/seller/pricing/revisions/create',   [\App\Http\Controllers\SellerPriceRevisionWebController::class, 'create'])->name('seller.pricing.revisions.create');
        Route::post('/seller/pricing/revisions/preview', [\App\Http\Controllers\SellerPriceRevisionWebController::class, 'preview'])->name('seller.pricing.revisions.preview');
        Route::post('/seller/pricing/revisions',         [\App\Http\Controllers\SellerPriceRevisionWebController::class, 'store'])->name('seller.pricing.revisions.store');
        Route::get('/seller/pricing/revisions/{id}',     [\App\Http\Controllers\SellerPriceRevisionWebController::class, 'show'])->name('seller.pricing.revisions.show')->whereNumber('id');
        Route::post('/seller/pricing/revisions/{id}/cancel', [\App\Http\Controllers\SellerPriceRevisionWebController::class, 'cancel'])->name('seller.pricing.revisions.cancel')->whereNumber('id');

        // --- Admin Portal Web Routes (Strictly Restricted to Platform Administrators) ---
        Route::group(['middleware' => ['admin.catalogue']], function () {
            // --- Admin Catalogue Review Queue (Phase 2.5) ---
            Route::get('/admin/catalogue/reviews', [\App\Http\Controllers\AdminCatalogueReviewWebController::class, 'queue'])->name('admin.catalogue.reviews');
            Route::get('/admin/catalogue/reviews/{id}', [\App\Http\Controllers\AdminCatalogueReviewWebController::class, 'show'])->name('admin.catalogue.reviews.show')->whereNumber('id');
            Route::post('/admin/catalogue/reviews/bulk-approve', [\App\Http\Controllers\AdminCatalogueReviewWebController::class, 'bulkApprove'])->name('admin.catalogue.reviews.bulk-approve');
            Route::post('/admin/catalogue/reviews/{id}/approve', [\App\Http\Controllers\AdminCatalogueReviewWebController::class, 'approve'])->name('admin.catalogue.reviews.approve')->whereNumber('id');
            Route::post('/admin/catalogue/reviews/{id}/reject', [\App\Http\Controllers\AdminCatalogueReviewWebController::class, 'reject'])->name('admin.catalogue.reviews.reject')->whereNumber('id');
            Route::post('/admin/catalogue/reviews/{id}/request-corrections', [\App\Http\Controllers\AdminCatalogueReviewWebController::class, 'requestCorrections'])->name('admin.catalogue.reviews.request-corrections')->whereNumber('id');
            Route::post('/admin/catalogue/reviews/{id}/update-pricing', [\App\Http\Controllers\AdminCatalogueReviewWebController::class, 'updatePricing'])->name('admin.catalogue.reviews.update-pricing')->whereNumber('id');

            // --- Phase 3.1: Admin Price Revision Review Queue (Admin Web Portal) ---
            Route::get('/admin/pricing/revisions',           [\App\Http\Controllers\AdminPriceRevisionWebController::class, 'queue'])->name('admin.pricing.revisions.queue');
            Route::get('/admin/pricing/revisions/{id}',      [\App\Http\Controllers\AdminPriceRevisionWebController::class, 'show'])->name('admin.pricing.revisions.show')->whereNumber('id');
            Route::post('/admin/pricing/revisions/{id}/approve', [\App\Http\Controllers\AdminPriceRevisionWebController::class, 'approve'])->name('admin.pricing.revisions.approve')->whereNumber('id');
            Route::post('/admin/pricing/revisions/{id}/reject',  [\App\Http\Controllers\AdminPriceRevisionWebController::class, 'reject'])->name('admin.pricing.revisions.reject')->whereNumber('id');

            // --- Phase 3.2: Admin Commission & Platform Fee Engine ---
            Route::get('/admin/commissions/rules',           [\App\Http\Controllers\AdminCommissionRuleWebController::class, 'index'])->name('admin.commissions.rules.index');
            Route::get('/admin/commissions/rules/create',    [\App\Http\Controllers\AdminCommissionRuleWebController::class, 'create'])->name('admin.commissions.rules.create');
            Route::post('/admin/commissions/rules',          [\App\Http\Controllers\AdminCommissionRuleWebController::class, 'store'])->name('admin.commissions.rules.store');
            Route::get('/admin/commissions/rules/{id}',      [\App\Http\Controllers\AdminCommissionRuleWebController::class, 'show'])->name('admin.commissions.rules.show')->whereNumber('id');
            Route::post('/admin/commissions/rules/{id}/approve', [\App\Http\Controllers\AdminCommissionRuleWebController::class, 'approve'])->name('admin.commissions.rules.approve')->whereNumber('id');
            Route::post('/admin/commissions/rules/{id}/reject',  [\App\Http\Controllers\AdminCommissionRuleWebController::class, 'reject'])->name('admin.commissions.rules.reject')->whereNumber('id');
            Route::post('/admin/commissions/rules/{id}/deactivate', [\App\Http\Controllers\AdminCommissionRuleWebController::class, 'deactivate'])->name('admin.commissions.rules.deactivate')->whereNumber('id');
            Route::get('/admin/commissions/orders/{id}',     [\App\Http\Controllers\AdminCommissionRuleWebController::class, 'orderBreakdown'])->name('admin.commissions.orders.show')->whereNumber('id');
            Route::get('/admin/commissions/categories',      [\App\Http\Controllers\AdminCommissionCategoryTreeController::class, 'index'])->name('admin.commissions.categories');
            Route::post('/admin/commissions/category-update', [\App\Http\Controllers\AdminCommissionCategoryTreeController::class, 'update'])->name('admin.commissions.categories.update');

            // --- Phase 4.3: Finance Payment Reconciliation ---
            Route::get('/admin/finance/payments',           [\App\Http\Controllers\FinancePaymentWebController::class, 'index'])->name('admin.finance.payments.index');
            Route::get('/admin/finance/payments/{id}',      [\App\Http\Controllers\FinancePaymentWebController::class, 'show'])->name('admin.finance.payments.show')->whereNumber('id');
            Route::post('/admin/finance/payments/{id}/reconcile', [\App\Http\Controllers\FinancePaymentWebController::class, 'reconcile'])->name('admin.finance.payments.reconcile')->whereNumber('id');

            // --- Phase 4.4: GST / HSN Tax Master Web Portal ---
            Route::get('/admin/finance/tax-master',                 [\App\Http\Controllers\TaxMasterWebController::class, 'index'])->name('admin.finance.tax-master.index');
            Route::post('/admin/finance/tax-master',                [\App\Http\Controllers\TaxMasterWebController::class, 'store'])->name('admin.finance.tax-master.store');
            Route::post('/admin/finance/tax-master/{id}/approve',   [\App\Http\Controllers\TaxMasterWebController::class, 'approve'])->name('admin.finance.tax-master.approve')->whereNumber('id');
            Route::post('/admin/finance/tax-master/{id}/reject',    [\App\Http\Controllers\TaxMasterWebController::class, 'reject'])->name('admin.finance.tax-master.reject')->whereNumber('id');

            // --- Phase 4.4: Financial Settlements & 21-Day Seller Payout Portal ---
            Route::get('/admin/finance/settlements',                [\App\Http\Controllers\FinancialSettlementWebController::class, 'settlementsIndex'])->name('admin.finance.settlements.index');
            Route::post('/admin/finance/settlements/sync',          [\App\Http\Controllers\FinancialSettlementWebController::class, 'syncEligibility'])->name('admin.finance.settlements.sync');
            Route::get('/admin/finance/settlements/export',         [\App\Http\Controllers\FinancialSettlementWebController::class, 'exportCsv'])->name('admin.finance.settlements.export');
            Route::post('/admin/finance/settlements/{id}/status',   [\App\Http\Controllers\FinancialSettlementWebController::class, 'updateSettlementStatus'])->name('admin.finance.settlements.update-status')->whereNumber('id');
            Route::post('/admin/settlements/{id}/issue-commission-invoice', [\App\Http\Controllers\FinancialSettlementWebController::class, 'issueAndSendCommissionInvoice'])->name('admin.settlements.issue-commission-invoice')->whereNumber('id');
            Route::get('/admin/finance/ledger',                     [\App\Http\Controllers\FinancialSettlementWebController::class, 'ledgerIndex'])->name('admin.finance.ledger.index');

            Route::get('/admin/logistics/fulfilments',              [\App\Http\Controllers\AdminLogisticsWebController::class, 'index'])->name('admin.logistics.index');
            Route::get('/admin/logistics/fulfilments/{id}',         [\App\Http\Controllers\AdminLogisticsWebController::class, 'show'])->name('admin.logistics.show')->whereNumber('id');

            // --- Phase 5.2: Admin Central Claims & Dispute Adjudication ---
            Route::get('/admin/claims',                             [\App\Http\Controllers\AdminClaimWebController::class, 'index'])->name('admin.claims.index');
            Route::get('/admin/claims/{id}',                        [\App\Http\Controllers\AdminClaimWebController::class, 'show'])->name('admin.claims.show')->whereNumber('id');
            Route::post('/admin/claims/{id}/status',                [\App\Http\Controllers\AdminClaimWebController::class, 'updateStatus'])->name('admin.claims.status.update')->whereNumber('id');

            // --- Return Management System (RMS): Admin Portals ---
            Route::get('/admin/returns',                            [\App\Http\Controllers\AdminReturnWebController::class, 'index'])->name('admin.returns.index');
            Route::get('/admin/returns/export',                     [\App\Http\Controllers\AdminReturnWebController::class, 'exportCsv'])->name('admin.returns.export');
            Route::get('/admin/returns/{id}',                       [\App\Http\Controllers\AdminReturnWebController::class, 'show'])->name('admin.returns.show')->whereNumber('id');
            Route::post('/admin/returns/{id}/review',               [\App\Http\Controllers\AdminReturnWebController::class, 'review'])->name('admin.returns.review')->whereNumber('id');
            Route::post('/admin/returns/{id}/pickup',               [\App\Http\Controllers\AdminReturnWebController::class, 'schedulePickup'])->name('admin.returns.pickup')->whereNumber('id');
            Route::post('/admin/returns/{id}/shipments/{shipmentId}', [\App\Http\Controllers\AdminReturnWebController::class, 'updateShipment'])->name('admin.returns.shipment.update')->whereNumber('id')->whereNumber('shipmentId');
            Route::post('/admin/returns/{id}/inspection',           [\App\Http\Controllers\AdminReturnWebController::class, 'recordInspection'])->name('admin.returns.inspection')->whereNumber('id');
            Route::post('/admin/returns/{id}/refund',               [\App\Http\Controllers\AdminReturnWebController::class, 'processRefund'])->name('admin.returns.refund')->whereNumber('id');
            Route::post('/admin/returns/{id}/replacement',          [\App\Http\Controllers\AdminReturnWebController::class, 'updateReplacement'])->name('admin.returns.replacement')->whereNumber('id');

            // --- Phase 6.1: Admin Field Sales Agent Master & Buyer Attribution ---
            Route::get('/admin/agents',                             [\App\Http\Controllers\AdminFieldAgentWebController::class, 'index'])->name('admin.agents.index');
            Route::get('/admin/agents/create',                      [\App\Http\Controllers\AdminFieldAgentWebController::class, 'create'])->name('admin.agents.create');
            Route::post('/admin/agents',                            [\App\Http\Controllers\AdminFieldAgentWebController::class, 'store'])->name('admin.agents.store');
            Route::get('/admin/agents/{id}',                        [\App\Http\Controllers\AdminFieldAgentWebController::class, 'show'])->name('admin.agents.show')->whereNumber('id');
            Route::get('/admin/agents/{id}/edit',                   [\App\Http\Controllers\AdminFieldAgentWebController::class, 'edit'])->name('admin.agents.edit')->whereNumber('id');
            Route::put('/admin/agents/{id}',                        [\App\Http\Controllers\AdminFieldAgentWebController::class, 'update'])->name('admin.agents.update')->whereNumber('id');
            Route::post('/admin/agents/{id}/status',                [\App\Http\Controllers\AdminFieldAgentWebController::class, 'updateStatus'])->name('admin.agents.status')->whereNumber('id');

            Route::get('/admin/attributions',                       [\App\Http\Controllers\AdminBuyerAttributionWebController::class, 'index'])->name('admin.attributions.index');
            Route::post('/admin/attributions',                      [\App\Http\Controllers\AdminBuyerAttributionWebController::class, 'store'])->name('admin.attributions.store');
            Route::get('/admin/attributions/{id}',                  [\App\Http\Controllers\AdminBuyerAttributionWebController::class, 'show'])->name('admin.attributions.show')->whereNumber('id');
            Route::post('/admin/attributions/{id}/approve',         [\App\Http\Controllers\AdminBuyerAttributionWebController::class, 'approve'])->name('admin.attributions.approve')->whereNumber('id');
            Route::post('/admin/attributions/{id}/reject',          [\App\Http\Controllers\AdminBuyerAttributionWebController::class, 'reject'])->name('admin.attributions.reject')->whereNumber('id');
            Route::post('/admin/attributions/reassign',             [\App\Http\Controllers\AdminBuyerAttributionWebController::class, 'reassign'])->name('admin.attributions.reassign');

            // --- Phase 6.2 & 6.3 & 7.1 Admin Routes ---
            Route::get('/admin/incentives/eligible-orders',         [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'eligibleOrders'])->name('admin.incentives.eligible-orders');
            Route::get('/admin/incentives/eligible-orders/{id}',    [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'showEligibleOrder'])->name('admin.incentives.eligible-orders.show')->whereNumber('id');
            Route::post('/admin/incentives/failures/{logId}/retry', [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'retryFailure'])->name('admin.incentives.failures.retry')->whereNumber('logId');
            Route::get('/admin/incentives/rules',                   [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'rules'])->name('admin.incentives.rules.index');
            Route::get('/admin/incentives/rules/create',            [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'createRule'])->name('admin.incentives.rules.create');
            Route::post('/admin/incentives/rules',                  [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'storeRule'])->name('admin.incentives.rules.store');
            Route::get('/admin/incentives/rules/{id}',              [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'showRule'])->name('admin.incentives.rules.show')->whereNumber('id');
            Route::post('/admin/incentives/rules/{id}/approve-business', [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'approveRuleBusiness'])->name('admin.incentives.rules.approve-business')->whereNumber('id');
            Route::post('/admin/incentives/rules/{id}/approve-finance',  [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'approveRuleFinance'])->name('admin.incentives.rules.approve-finance')->whereNumber('id');
            Route::post('/admin/incentives/rules/{id}/activate',    [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'activateRule'])->name('admin.incentives.rules.activate')->whereNumber('id');
            Route::post('/admin/incentives/rules/{id}/deactivate',  [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'deactivateRule'])->name('admin.incentives.rules.deactivate')->whereNumber('id');
            Route::get('/admin/incentives/ledger',                  [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'ledger'])->name('admin.incentives.ledger.index');
            Route::post('/admin/incentives/ledger/{id}/approve',    [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'approveLedger'])->name('admin.incentives.ledger.approve')->whereNumber('id');
            Route::post('/admin/incentives/ledger/{id}/reverse',    [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'reverseLedger'])->name('admin.incentives.ledger.reverse')->whereNumber('id');
            Route::post('/admin/incentives/ledger/{id}/adjust',     [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'adjustLedger'])->name('admin.incentives.ledger.adjust')->whereNumber('id');
            Route::get('/admin/incentives/reports',                 [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'reports'])->name('admin.incentives.reports');
            Route::get('/admin/incentives/reports/export',          [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'exportCsv'])->name('admin.incentives.reports.export');
            Route::post('/admin/incentives/ledger/{id}/hold',       [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'holdLedger'])->name('admin.incentives.ledger.hold')->whereNumber('id');
            Route::post('/admin/incentives/ledger/{id}/reject',     [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'rejectLedger'])->name('admin.incentives.ledger.reject')->whereNumber('id');

            Route::get('/admin/incentives/payouts',                 [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'payoutsIndex'])->name('admin.incentives.payouts.index');
            Route::post('/admin/incentives/payouts',                [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'payoutsCreateBatch'])->name('admin.incentives.payouts.store');
            Route::get('/admin/incentives/payouts/{id}',            [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'payoutsShow'])->name('admin.incentives.payouts.show')->whereNumber('id');
            Route::post('/admin/incentives/payouts/{id}/authorize', [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'payoutsAuthorize'])->name('admin.incentives.payouts.authorize')->whereNumber('id');
            Route::post('/admin/incentives/payouts/{id}/initiate',  [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'payoutsInitiate'])->name('admin.incentives.payouts.initiate')->whereNumber('id');
            Route::post('/admin/incentives/payouts/{id}/confirm',   [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'payoutsConfirm'])->name('admin.incentives.payouts.confirm')->whereNumber('id');
            Route::post('/admin/incentives/payouts/{id}/fail',      [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'payoutsFail'])->name('admin.incentives.payouts.fail')->whereNumber('id');
            Route::get('/admin/incentives/exceptions',              [\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'reconciliationExceptions'])->name('admin.incentives.exceptions.index');
            Route::post('/admin/incentives/exceptions/{id}/resolve',[\App\Http\Controllers\AdminAgentIncentiveWebController::class, 'resolveException'])->name('admin.incentives.exceptions.resolve')->whereNumber('id');

            Route::get('/admin/integrations/sync',                       [\App\Http\Controllers\AdminIntegrationSyncWebController::class, 'syncDashboard'])->name('admin.integrations.sync');
            Route::post('/admin/integrations/events/{id}/retry',         [\App\Http\Controllers\AdminIntegrationSyncWebController::class, 'retryEvent'])->name('admin.integrations.events.retry')->whereNumber('id');
            Route::get('/admin/integrations/reconciliation',             [\App\Http\Controllers\AdminIntegrationSyncWebController::class, 'reconciliationDashboard'])->name('admin.integrations.reconciliation');
            Route::post('/admin/integrations/reconciliation/scan',       [\App\Http\Controllers\AdminIntegrationSyncWebController::class, 'scanDiscrepancies'])->name('admin.integrations.reconciliation.scan');
            Route::post('/admin/integrations/reconciliation/{id}/resolve',[\App\Http\Controllers\AdminIntegrationSyncWebController::class, 'resolveReconciliation'])->name('admin.integrations.reconciliation.resolve')->whereNumber('id');

            // --- Admin Credit Notes & Settlements ---
            Route::get('/admin/creditnotes', [PageController::class, 'adminCreditNotesIndex'])->name('admin.creditnotes.index');
            Route::post('/admin/creditnotes/generate', [PageController::class, 'adminGenerateCreditNotes'])->name('admin.creditnotes.generate');
            Route::post('/admin/creditnotes/{id}/update-note', [PageController::class, 'updateCreditNoteMsg'])->name('admin.creditnotes.update-note');
        });

        // --- Phase 4.4: Seller 21-Day Payouts & Settlements Portal ---
        Route::get('/seller/finance/settlements',               [\App\Http\Controllers\FinancialSettlementWebController::class, 'sellerSettlements'])->name('seller.finance.settlements');

        // --- Phase 5.1: Multi-Seller Dispatch, Logistics & To-Pay Freight ---
        Route::get('/seller/orders/{order}/dispatch',           [\App\Http\Controllers\SellerDispatchWebController::class, 'dispatchForm'])->name('seller.orders.dispatch')->whereNumber('order');
        Route::post('/seller/orders/{order}/dispatch',          [\App\Http\Controllers\SellerDispatchWebController::class, 'submitDispatch'])->name('seller.orders.dispatch.submit')->whereNumber('order');
        Route::post('/seller/orders/{order}/lr-upload',         [\App\Http\Controllers\SellerDispatchWebController::class, 'uploadLr'])->name('seller.orders.dispatch.upload-lr')->whereNumber('order');

        // --- Phase 5.2: Seller Consignment Claims & Disputes ---
        Route::get('/seller/claims',                            [\App\Http\Controllers\SellerClaimWebController::class, 'index'])->name('seller.claims.index');
        Route::get('/seller/claims/{id}',                       [\App\Http\Controllers\SellerClaimWebController::class, 'show'])->name('seller.claims.show')->whereNumber('id');
        Route::post('/seller/claims/{id}/respond',              [\App\Http\Controllers\SellerClaimWebController::class, 'submitResponse'])->name('seller.claims.respond')->whereNumber('id');

        // --- Return Management System (RMS): Seller Portal ---
        Route::get('/seller/returns',                           [\App\Http\Controllers\SellerReturnWebController::class, 'index'])->name('seller.returns.index');
        Route::get('/seller/returns/{id}',                      [\App\Http\Controllers\SellerReturnWebController::class, 'show'])->name('seller.returns.show')->whereNumber('id');
        Route::post('/seller/returns/{id}/respond',             [\App\Http\Controllers\SellerReturnWebController::class, 'respond'])->name('seller.returns.respond')->whereNumber('id');

        // --- Phase 6.1 & 6.2: Field Sales Agent Dashboard ---
        Route::get('/agent/dashboard',                          [\App\Http\Controllers\AgentPortalWebController::class, 'dashboard'])->name('agent.dashboard');
        Route::get('/agent/buyers/{customerId}',                [\App\Http\Controllers\AgentPortalWebController::class, 'showBuyer'])->name('agent.buyers.show')->whereNumber('customerId');
        Route::get('/agent/incentives',                         [\App\Http\Controllers\AgentPortalWebController::class, 'incentives'])->name('agent.incentives.index');

});

// Customer Mobile App Simulator & Experience Preview
Route::get('/customer/app-preview', [\App\Http\Controllers\AppPreviewController::class, 'index'])->name('customer.app-preview');

Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
