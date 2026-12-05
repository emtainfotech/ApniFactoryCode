<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('notifications')) {
            return;
        }

        Schema::table('notifications', function (Blueprint $table) {
            if (!Schema::hasColumn('notifications', 'body')) {
                $table->text('body')->nullable()->after('msg');
            }
            if (!Schema::hasColumn('notifications', 'customertype')) {
                $table->string('customertype')->nullable()->after('type');
            }
            if (!Schema::hasColumn('notifications', 'image')) {
                $table->string('image')->nullable()->after('customertype');
            }
            if (!Schema::hasColumn('notifications', 'deep_link')) {
                $table->string('deep_link')->nullable()->after('image');
            }
            if (!Schema::hasColumn('notifications', 'screen')) {
                $table->string('screen')->nullable()->after('deep_link');
            }
            if (!Schema::hasColumn('notifications', 'screenid')) {
                $table->string('screenid')->nullable()->after('screen');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('notifications')) {
            return;
        }

        Schema::table('notifications', function (Blueprint $table) {
            foreach (['image', 'deep_link', 'screen', 'screenid'] as $col) {
                if (Schema::hasColumn('notifications', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
