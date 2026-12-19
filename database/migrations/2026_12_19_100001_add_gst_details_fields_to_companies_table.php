<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('companies')) {
            return;
        }

        try {
            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE companies MODIFY city VARCHAR(100) NOT NULL DEFAULT ''");
                DB::statement("ALTER TABLE companies MODIFY state VARCHAR(100) NOT NULL DEFAULT 'NA'");
            }
        } catch (\Throwable $e) {
            // Keep existing column definitions if ALTER is restricted
        }

        Schema::table('companies', function (Blueprint $table) {
            if (!Schema::hasColumn('companies', 'address')) {
                $table->text('address')->nullable()->after('pincode');
            }
            if (!Schema::hasColumn('companies', 'gst_legal_name')) {
                $table->string('gst_legal_name', 255)->nullable()->after('gst');
            }
            if (!Schema::hasColumn('companies', 'gst_trade_name')) {
                $table->string('gst_trade_name', 255)->nullable()->after('gst_legal_name');
            }
            if (!Schema::hasColumn('companies', 'gst_status')) {
                $table->string('gst_status', 60)->nullable()->after('gst_trade_name');
            }
            if (!Schema::hasColumn('companies', 'gst_taxpayer_type')) {
                $table->string('gst_taxpayer_type', 80)->nullable()->after('gst_status');
            }
            if (!Schema::hasColumn('companies', 'gst_registration_date')) {
                $table->string('gst_registration_date', 40)->nullable()->after('gst_taxpayer_type');
            }
            if (!Schema::hasColumn('companies', 'gst_constitution')) {
                $table->string('gst_constitution', 120)->nullable()->after('gst_registration_date');
            }
            if (!Schema::hasColumn('companies', 'gst_nature_of_business')) {
                $table->text('gst_nature_of_business')->nullable()->after('gst_constitution');
            }
            if (!Schema::hasColumn('companies', 'gst_state_jurisdiction')) {
                $table->string('gst_state_jurisdiction', 255)->nullable()->after('gst_nature_of_business');
            }
            if (!Schema::hasColumn('companies', 'gst_central_jurisdiction')) {
                $table->string('gst_central_jurisdiction', 255)->nullable()->after('gst_state_jurisdiction');
            }
            if (!Schema::hasColumn('companies', 'gst_einvoice_status')) {
                $table->string('gst_einvoice_status', 60)->nullable()->after('gst_central_jurisdiction');
            }
            if (!Schema::hasColumn('companies', 'gst_cancellation_date')) {
                $table->string('gst_cancellation_date', 40)->nullable()->after('gst_einvoice_status');
            }
            if (!Schema::hasColumn('companies', 'gst_last_updated_date')) {
                $table->string('gst_last_updated_date', 40)->nullable()->after('gst_cancellation_date');
            }
            if (!Schema::hasColumn('companies', 'gst_address_details')) {
                $table->json('gst_address_details')->nullable()->after('address');
            }
            if (!Schema::hasColumn('companies', 'gst_verified_at')) {
                $table->timestamp('gst_verified_at')->nullable()->after('gst_last_updated_date');
            }
            if (!Schema::hasColumn('companies', 'gst_provider')) {
                $table->string('gst_provider', 60)->nullable()->after('gst_verified_at');
            }
            if (!Schema::hasColumn('companies', 'gst_raw_payload')) {
                $table->longText('gst_raw_payload')->nullable()->after('gst_address_details');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('companies')) {
            return;
        }

        $cols = [
            'address',
            'gst_legal_name',
            'gst_trade_name',
            'gst_status',
            'gst_taxpayer_type',
            'gst_registration_date',
            'gst_constitution',
            'gst_nature_of_business',
            'gst_state_jurisdiction',
            'gst_central_jurisdiction',
            'gst_einvoice_status',
            'gst_cancellation_date',
            'gst_last_updated_date',
            'gst_address_details',
            'gst_verified_at',
            'gst_provider',
            'gst_raw_payload',
        ];
        Schema::table('companies', function (Blueprint $table) use ($cols) {
            foreach ($cols as $col) {
                if (Schema::hasColumn('companies', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
