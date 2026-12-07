<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('customers')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'firebaseid')) {
                $table->text('firebaseid')->nullable()->after('deviceid');
            }
            if (!Schema::hasColumn('customers', 'fcm_token')) {
                $table->text('fcm_token')->nullable()->after('firebaseid');
            }
        });

        try {
            DB::table('customers')
                ->whereNotNull('deviceid')
                ->where('deviceid', '!=', '')
                ->where(function ($q) {
                    $q->whereNull('fcm_token')->orWhere('fcm_token', '');
                })
                ->update([
                    'fcm_token' => DB::raw('deviceid'),
                ]);
        } catch (\Throwable $e) {
            // Non-blocking backfill
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('customers')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table) {
            foreach (['fcm_token', 'firebaseid'] as $col) {
                if (Schema::hasColumn('customers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
