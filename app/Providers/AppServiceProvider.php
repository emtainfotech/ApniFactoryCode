<?php

namespace App\Providers;

use Filament\Facades\Filament;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\HtmlString;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Paginator::useBootstrap();

        if (!app()->runningInConsole() && !app()->environment(['local', 'testing'])) {
            $forwardedProto = strtolower((string) request()->header('X-Forwarded-Proto', ''));
            if (request()->isSecure() || $forwardedProto === 'https' || str_starts_with((string) config('app.url'), 'https://')) {
                \Illuminate\Support\Facades\URL::forceScheme('https');
            }
        }

        // Shield Livewire UMD bundle against conflicting browser extensions or AMD loaders (RequireJS)
        Filament::registerRenderHook(
            'scripts.start',
            fn (): HtmlString => new HtmlString(<<<'HTML'
<script>
    if (window.__filament_temp_define === undefined && typeof window.define === 'function') {
        window.__filament_temp_define = window.define;
        window.define = undefined;
    }
    if (window.__filament_temp_exports === undefined && typeof window.exports === 'object') {
        window.__filament_temp_exports = window.exports;
        window.exports = undefined;
    }
</script>
HTML)
        );

        Filament::registerRenderHook(
            'scripts.end',
            fn (): HtmlString => new HtmlString(<<<'HTML'
<script>
    if (window.__filament_temp_define !== undefined) {
        window.define = window.__filament_temp_define;
        delete window.__filament_temp_define;
    }
    if (window.__filament_temp_exports !== undefined) {
        window.exports = window.__filament_temp_exports;
        delete window.__filament_temp_exports;
    }
</script>
HTML)
        );

        // Self-healing schema check: runs once per deployment (cached via sentinel file) to avoid per-request metadata queries
        try {
            $schemaFlag = storage_path('framework/schema_bootstrapped_20261228_v25.flag');
            $shouldRunSchemaCheck = app()->runningUnitTests() || !file_exists($schemaFlag);

            if ($shouldRunSchemaCheck) {
                try {
                    \App\Models\User::ensureProfileColumnsExist();
                } catch (\Throwable $e) {
                }
                try {
                    \App\Services\CategoryTemplateService::ensureSchemaColumnsExist();
                } catch (\Throwable $e) {
                }
                try {
                    if (\Illuminate\Support\Facades\Schema::hasTable('main_categories') &&
                        (!\Illuminate\Support\Facades\DB::table('main_categories')->where('name', 'Tirpal / Tarpaulin')->exists() ||
                         \Illuminate\Support\Facades\DB::table('main_categories')->where('name', 'Tirpal / Tarpaulin')->where(function ($q) { $q->whereNull('image')->orWhere('image', '')->orWhere('image', 'default.png'); })->exists() ||
                         !\Illuminate\Support\Facades\DB::table('categories')->where('name', 'HDPE & LDPE Tirpal (Tarpaulin)')->exists() ||
                         \Illuminate\Support\Facades\DB::table('categories')->where('name', 'HDPE & LDPE Tirpal (Tarpaulin)')->where(function ($q) { $q->whereNull('image')->orWhere('image', '')->orWhere('image', 'default.png'); })->exists())) {
                        $mTirpal = include base_path('database/migrations/2026_12_26_150001_seed_tirpal_categories.php');
                        if (is_object($mTirpal) && method_exists($mTirpal, 'up')) {
                            $mTirpal->up();
                        }
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Tirpal auto-seed skipped/failed: ' . $e->getMessage());
                }
                try {
                    if (\Illuminate\Support\Facades\Schema::hasTable('categories') &&
                        (!\Illuminate\Support\Facades\DB::table('categories')->where('name', 'CPVC Pipes & Fittings')->exists() ||
                         \Illuminate\Support\Facades\DB::table('categories')->where('name', 'CPVC Pipes & Fittings')->where(function ($q) { $q->whereNull('image')->orWhere('image', '')->orWhere('image', 'default.png'); })->exists() ||
                         \Illuminate\Support\Facades\DB::table('categories')->where('name', 'uPVC Plumbing Pipes & Fittings')->whereIn('status', [1, '1', 'Active', 'active'])->exists() ||
                         \Illuminate\Support\Facades\DB::table('categories')->where('title', 'LIKE', '%PARAS%')->exists() ||
                         \Illuminate\Support\Facades\DB::table('main_categories')->where('title', 'LIKE', '%PARAS%')->exists() ||
                         (\Illuminate\Support\Facades\Schema::hasTable('sub_categories') &&
                          \Illuminate\Support\Facades\DB::table('sub_categories')->where('name', 'LIKE', '%PARAS%')->exists()) ||
                         (\Illuminate\Support\Facades\Schema::hasTable('box_packings') &&
                          \Illuminate\Support\Facades\DB::table('box_packings')->where('name', '1/2" (15 mm)')->exists()))) {
                        $m12 = include base_path('database/migrations/2026_12_26_100002_seed_pipes_test_categories.php');
                        if (is_object($m12) && method_exists($m12, 'up')) {
                            $m12->up();
                        }
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Pipes auto-seed skipped/failed: ' . $e->getMessage());
                }
                try {
                    if (\Illuminate\Support\Facades\Schema::hasTable('products') &&
                        \Illuminate\Support\Facades\DB::table('products')->whereNull('created_at')->exists()) {
                        $m13 = include base_path('database/migrations/2026_12_26_100003_backfill_null_product_timestamps.php');
                        if (is_object($m13) && method_exists($m13, 'up')) {
                            $m13->up();
                        }
                    }
                } catch (\Throwable $e) {
                }
                if (\Illuminate\Support\Facades\Schema::hasTable('products')) {
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('products', 'home_image') ||
                        !\Illuminate\Support\Facades\Schema::hasColumn('products', 'show_on_home')) {
                        \Illuminate\Support\Facades\Schema::table('products', function (\Illuminate\Database\Schema\Blueprint $table) {
                            if (!\Illuminate\Support\Facades\Schema::hasColumn('products', 'home_image')) {
                                $table->string('home_image')->nullable()->after('multipleimages');
                            }
                            if (!\Illuminate\Support\Facades\Schema::hasColumn('products', 'show_on_home')) {
                                $table->boolean('show_on_home')->default(true)->after('home_image');
                            }
                        });
                    }
                }

                // Self-healing schema check: ensures required 'type' column exists in customer_addresses table
                if (\Illuminate\Support\Facades\Schema::hasTable('customer_addresses')) {
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('customer_addresses', 'type')) {
                        \Illuminate\Support\Facades\Schema::table('customer_addresses', function (\Illuminate\Database\Schema\Blueprint $table) {
                            $table->string('type')->default('transport')->nullable()->after('identityname');
                        });
                        try {
                            \Illuminate\Support\Facades\DB::table('customer_addresses')
                                ->whereNull('type')
                                ->orWhere('type', '')
                                ->update(['type' => 'transport']);
                        } catch (\Throwable $e) {}
                    }
                }

                // Self-healing schema check: ensures required notification columns exist
                if (\Illuminate\Support\Facades\Schema::hasTable('notifications')) {
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('notifications', 'body') ||
                        !\Illuminate\Support\Facades\Schema::hasColumn('notifications', 'customertype') ||
                        !\Illuminate\Support\Facades\Schema::hasColumn('notifications', 'image') ||
                        !\Illuminate\Support\Facades\Schema::hasColumn('notifications', 'deep_link') ||
                        !\Illuminate\Support\Facades\Schema::hasColumn('notifications', 'screen') ||
                        !\Illuminate\Support\Facades\Schema::hasColumn('notifications', 'screenid')) {
                        $mNotif = include base_path('database/migrations/2026_12_05_210001_add_push_fields_to_notifications_table.php');
                        if (is_object($mNotif) && method_exists($mNotif, 'up')) {
                            $mNotif->up();
                        }
                    }
                }

                // Self-healing check for 21-day seller payout columns & Return Management System tables
                if (\Illuminate\Support\Facades\Schema::hasTable('seller_settlements') &&
                    !\Illuminate\Support\Facades\Schema::hasColumn('seller_settlements', 'dispatched_at')) {
                    $m1 = include base_path('database/migrations/2026_12_05_100001_enhance_seller_settlements_with_dispatch_payout_window.php');
                    if (is_object($m1) && method_exists($m1, 'up')) {
                        $m1->up();
                    }
                }
                if (!\Illuminate\Support\Facades\Schema::hasTable('return_requests')) {
                    $m2 = include base_path('database/migrations/2026_12_05_100002_create_return_management_tables.php');
                    if (is_object($m2) && method_exists($m2, 'up')) {
                        $m2->up();
                    }
                }
                if (\Illuminate\Support\Facades\Schema::hasTable('sliders') &&
                    (!\Illuminate\Support\Facades\Schema::hasColumn('sliders', 'placement') ||
                     !\Illuminate\Support\Facades\Schema::hasColumn('sliders', 'cta_link'))) {
                    $m3 = include base_path('database/migrations/2026_12_05_200001_add_unified_banner_fields_to_sliders_table.php');
                    if (is_object($m3) && method_exists($m3, 'up')) {
                        $m3->up();
                    }
                }

                if (\Illuminate\Support\Facades\Schema::hasTable('customers') &&
                    (!\Illuminate\Support\Facades\Schema::hasColumn('customers', 'firebaseid') ||
                     !\Illuminate\Support\Facades\Schema::hasColumn('customers', 'fcm_token'))) {
                    $m4 = include base_path('database/migrations/2026_12_07_100001_ensure_fcm_token_columns_on_customers_table.php');
                    if (is_object($m4) && method_exists($m4, 'up')) {
                        $m4->up();
                    }
                }

                if (\Illuminate\Support\Facades\Schema::hasTable('customers') &&
                    (!\Illuminate\Support\Facades\Schema::hasColumn('customers', 'gst_verified') ||
                     !\Illuminate\Support\Facades\Schema::hasColumn('customers', 'gst_legal_name'))) {
                    $mCustGst = include base_path('database/migrations/2026_12_23_100001_add_gst_verification_fields_to_customers_table.php');
                    if (is_object($mCustGst) && method_exists($mCustGst, 'up')) {
                        $mCustGst->up();
                    }
                }

                if (\Illuminate\Support\Facades\Schema::hasTable('companies') &&
                    (!\Illuminate\Support\Facades\Schema::hasColumn('companies', 'address') ||
                     !\Illuminate\Support\Facades\Schema::hasColumn('companies', 'gst_legal_name') ||
                     !\Illuminate\Support\Facades\Schema::hasColumn('companies', 'gst_raw_payload'))) {
                    $m5 = include base_path('database/migrations/2026_12_19_100001_add_gst_details_fields_to_companies_table.php');
                    if (is_object($m5) && method_exists($m5, 'up')) {
                        $m5->up();
                    }
                }

                if (\Illuminate\Support\Facades\Schema::hasTable('companies') &&
                    !\Illuminate\Support\Facades\Schema::hasColumn('companies', 'allow_purchase')) {
                    $m6 = include base_path('database/migrations/2026_12_19_100002_add_allow_purchase_to_companies_table.php');
                    if (is_object($m6) && method_exists($m6, 'up')) {
                        $m6->up();
                    }
                }

                if (\Illuminate\Support\Facades\Schema::hasTable('seller_settlements') &&
                    !\Illuminate\Support\Facades\Schema::hasColumn('seller_settlements', 'commission_invoice_no')) {
                    $m7 = include base_path('database/migrations/2026_12_21_100001_add_settlement_invoice_linkage_columns.php');
                    if (is_object($m7) && method_exists($m7, 'up')) {
                        $m7->up();
                    }
                }

                if (\Illuminate\Support\Facades\Schema::hasTable('order_tracks') &&
                    !\Illuminate\Support\Facades\Schema::hasColumn('order_tracks', 'transname')) {
                    $m8 = include base_path('database/migrations/2026_12_21_110001_add_transname_to_order_tracks_table.php');
                    if (is_object($m8) && method_exists($m8, 'up')) {
                        $m8->up();
                    }
                }

                if (\Illuminate\Support\Facades\Schema::hasTable('order_tracks') &&
                    (!\Illuminate\Support\Facades\Schema::hasColumn('order_tracks', 'ewaybillno') ||
                     !\Illuminate\Support\Facades\Schema::hasColumn('order_tracks', 'ewaybill_file'))) {
                    $m9 = include base_path('database/migrations/2026_12_21_120001_add_ewaybill_to_order_tracks_and_fulfilments.php');
                    if (is_object($m9) && method_exists($m9, 'up')) {
                        $m9->up();
                    }
                }

                if (\Illuminate\Support\Facades\Schema::hasTable('companies') &&
                    !\Illuminate\Support\Facades\Schema::hasColumn('companies', 'logo')) {
                    $m10 = include base_path('database/migrations/2026_12_21_130001_add_logo_to_companies_table.php');
                    if (is_object($m10) && method_exists($m10, 'up')) {
                        $m10->up();
                    }
                }

                if (!app()->runningUnitTests() &&
                    \Illuminate\Support\Facades\Schema::hasTable('sliders') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('sliders', 'placement') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('sliders', 'cta_link') &&
                    \Illuminate\Support\Facades\Schema::hasTable('notifications') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('notifications', 'image') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('notifications', 'screen') &&
                    \Illuminate\Support\Facades\Schema::hasTable('customers') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('customers', 'fcm_token') &&
                    \Illuminate\Support\Facades\Schema::hasTable('companies') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('companies', 'gst_legal_name') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('companies', 'address') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('companies', 'allow_purchase') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('companies', 'logo') &&
                    \Illuminate\Support\Facades\Schema::hasTable('seller_settlements') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('seller_settlements', 'commission_invoice_no') &&
                    \Illuminate\Support\Facades\Schema::hasTable('order_tracks') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('order_tracks', 'transname') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('order_tracks', 'ewaybillno') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('order_tracks', 'ewaybill_file') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('products', 'category_specifications') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('product_attributes', 'variant_label') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('categories', 'catalogue_type') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('users', 'mobile') &&
                    \Illuminate\Support\Facades\Schema::hasColumn('users', 'role') &&
                    \Illuminate\Support\Facades\DB::table('categories')->where('name', 'CPVC Pipes & Fittings')->exists() &&
                    \Illuminate\Support\Facades\DB::table('main_categories')->where('name', 'Tirpal / Tarpaulin')->exists() &&
                    \Illuminate\Support\Facades\DB::table('categories')->where('name', 'HDPE & LDPE Tirpal (Tarpaulin)')->exists() &&
                    !\Illuminate\Support\Facades\DB::table('categories')->where('name', 'uPVC Plumbing Pipes & Fittings')->whereIn('status', [1, '1', 'Active', 'active'])->exists() &&
                    !\Illuminate\Support\Facades\DB::table('categories')->where('title', 'LIKE', '%PARAS%')->exists() &&
                    !\Illuminate\Support\Facades\DB::table('main_categories')->where('title', 'LIKE', '%PARAS%')->exists() &&
                    (!\Illuminate\Support\Facades\Schema::hasTable('sub_categories') || !\Illuminate\Support\Facades\DB::table('sub_categories')->where('name', 'LIKE', '%PARAS%')->exists()) &&
                    !\Illuminate\Support\Facades\DB::table('products')->whereNull('created_at')->exists()) {
                    @file_put_contents($schemaFlag, date('c'));
                }
            }
        } catch (\Throwable $e) {
            // Silently suppress if DB is unreachable during early artisan or composer lifecycle
        }
    }
}
