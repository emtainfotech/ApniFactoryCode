<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('logsofpages')) {
            return;
        }

        Schema::table('logsofpages', function (Blueprint $table) {
            if (!Schema::hasColumn('logsofpages', 'actionon')) {
                $table->string('actionon')->nullable()->after('pagename');
            }
            if (!Schema::hasColumn('logsofpages', 'request')) {
                $table->longText('request')->nullable()->after('actionon');
            }
            if (!Schema::hasColumn('logsofpages', 'response')) {
                $table->longText('response')->nullable()->after('request');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('logsofpages')) {
            return;
        }

        Schema::table('logsofpages', function (Blueprint $table) {
            $drops = array_filter(
                ['actionon', 'request', 'response'],
                fn ($col) => Schema::hasColumn('logsofpages', $col)
            );
            if (!empty($drops)) {
                $table->dropColumn(array_values($drops));
            }
        });
    }
};
