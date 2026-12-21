<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_tracks')) {
            Schema::table('order_tracks', function (Blueprint $table) {
                if (!Schema::hasColumn('order_tracks', 'ewaybillno')) {
                    $table->string('ewaybillno')->nullable()->after('invoiceno');
                }
                if (!Schema::hasColumn('order_tracks', 'ewaybill_file')) {
                    $table->string('ewaybill_file')->nullable()->after('invoice');
                }
            });
        }

        if (Schema::hasTable('seller_fulfilments')) {
            Schema::table('seller_fulfilments', function (Blueprint $table) {
                if (!Schema::hasColumn('seller_fulfilments', 'ewaybill_no')) {
                    $table->string('ewaybill_no', 100)->nullable()->after('lr_number');
                }
                if (!Schema::hasColumn('seller_fulfilments', 'ewaybill_path')) {
                    $table->string('ewaybill_path', 255)->nullable()->after('ewaybill_no');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('order_tracks')) {
            Schema::table('order_tracks', function (Blueprint $table) {
                if (Schema::hasColumn('order_tracks', 'ewaybillno')) {
                    $table->dropColumn('ewaybillno');
                }
                if (Schema::hasColumn('order_tracks', 'ewaybill_file')) {
                    $table->dropColumn('ewaybill_file');
                }
            });
        }

        if (Schema::hasTable('seller_fulfilments')) {
            Schema::table('seller_fulfilments', function (Blueprint $table) {
                if (Schema::hasColumn('seller_fulfilments', 'ewaybill_no')) {
                    $table->dropColumn('ewaybill_no');
                }
                if (Schema::hasColumn('seller_fulfilments', 'ewaybill_path')) {
                    $table->dropColumn('ewaybill_path');
                }
            });
        }
    }
};
