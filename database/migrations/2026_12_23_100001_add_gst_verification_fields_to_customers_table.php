<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('customers')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'gstorpan')) {
                $table->string('gstorpan', 30)->nullable()->after('mobile');
            }
            if (!Schema::hasColumn('customers', 'gst_verified')) {
                $table->boolean('gst_verified')->default(false)->after('gstorpan');
            }
            if (!Schema::hasColumn('customers', 'gst_legal_name')) {
                $table->string('gst_legal_name', 255)->nullable()->after('gst_verified');
            }
            if (!Schema::hasColumn('customers', 'gst_trade_name')) {
                $table->string('gst_trade_name', 255)->nullable()->after('gst_legal_name');
            }
            if (!Schema::hasColumn('customers', 'gst_status')) {
                $table->string('gst_status', 60)->nullable()->after('gst_trade_name');
            }
            if (!Schema::hasColumn('customers', 'gst_taxpayer_type')) {
                $table->string('gst_taxpayer_type', 80)->nullable()->after('gst_status');
            }
            if (!Schema::hasColumn('customers', 'gst_registration_date')) {
                $table->string('gst_registration_date', 40)->nullable()->after('gst_taxpayer_type');
            }
            if (!Schema::hasColumn('customers', 'gst_constitution')) {
                $table->string('gst_constitution', 120)->nullable()->after('gst_registration_date');
            }
            if (!Schema::hasColumn('customers', 'gst_nature_of_business')) {
                $table->text('gst_nature_of_business')->nullable()->after('gst_constitution');
            }
            if (!Schema::hasColumn('customers', 'gst_state_jurisdiction')) {
                $table->string('gst_state_jurisdiction', 255)->nullable()->after('gst_nature_of_business');
            }
            if (!Schema::hasColumn('customers', 'gst_central_jurisdiction')) {
                $table->string('gst_central_jurisdiction', 255)->nullable()->after('gst_state_jurisdiction');
            }
            if (!Schema::hasColumn('customers', 'gst_einvoice_status')) {
                $table->string('gst_einvoice_status', 60)->nullable()->after('gst_central_jurisdiction');
            }
            if (!Schema::hasColumn('customers', 'gst_address')) {
                $table->text('gst_address')->nullable()->after('gst_einvoice_status');
            }
            if (!Schema::hasColumn('customers', 'gst_address_details')) {
                $table->json('gst_address_details')->nullable()->after('gst_address');
            }
            if (!Schema::hasColumn('customers', 'gst_verified_at')) {
                $table->timestamp('gst_verified_at')->nullable()->after('gst_address_details');
            }
            if (!Schema::hasColumn('customers', 'gst_provider')) {
                $table->string('gst_provider', 60)->nullable()->after('gst_verified_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('customers')) {
            return;
        }

        $cols = [
            'gst_verified',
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
            'gst_address',
            'gst_address_details',
            'gst_verified_at',
            'gst_provider',
        ];

        $toDrop = array_values(array_filter($cols, fn ($c) => Schema::hasColumn('customers', $c)));
        if (!empty($toDrop)) {
            Schema::table('customers', function (Blueprint $table) use ($toDrop) {
                $table->dropColumn($toDrop);
            });
        }
    }
};
