<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBodyAndCustomertypeToNotificationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('notifications')) {
            Schema::table('notifications', function (Blueprint $table) {
                if (!Schema::hasColumn('notifications', 'body')) {
                    $table->text('body')->nullable()->after('msg');
                }
                if (!Schema::hasColumn('notifications', 'customertype')) {
                    $table->string('customertype')->nullable()->after('type');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('notifications')) {
            Schema::table('notifications', function (Blueprint $table) {
                if (Schema::hasColumn('notifications', 'body')) {
                    $table->dropColumn('body');
                }
                if (Schema::hasColumn('notifications', 'customertype')) {
                    $table->dropColumn('customertype');
                }
            });
        }
    }
}
