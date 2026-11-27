<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('customer_addresses')) {
            if (!Schema::hasColumn('customer_addresses', 'type')) {
                Schema::table('customer_addresses', function (Blueprint $table) {
                    $table->string('type')->default('transport')->nullable()->after('identityname');
                });
            }

            // Ensure any existing rows have default 'transport' type
            try {
                DB::table('customer_addresses')
                    ->whereNull('type')
                    ->orWhere('type', '')
                    ->update(['type' => 'transport']);
            } catch (\Throwable $e) {}
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('customer_addresses') && Schema::hasColumn('customer_addresses', 'type')) {
            Schema::table('customer_addresses', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }
};
