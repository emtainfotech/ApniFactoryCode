<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('order_tracks')) {
            Schema::create('order_tracks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->string('orderno')->nullable();
                $table->string('transname')->nullable();
                $table->text('text')->nullable();
                $table->string('transcontact')->nullable();
                $table->string('lrno')->nullable();
                $table->string('invoiceno')->nullable();
                $table->string('status')->nullable();
                $table->decimal('creditamnt', 12, 2)->default(0);
                $table->string('billty')->nullable();
                $table->string('invoice')->nullable();
                $table->timestamps();
            });
            return;
        }

        if (!Schema::hasColumn('order_tracks', 'transname')) {
            Schema::table('order_tracks', function (Blueprint $table) {
                $table->string('transname')->nullable()->after('orderno');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('order_tracks') && Schema::hasColumn('order_tracks', 'transname')) {
            Schema::table('order_tracks', function (Blueprint $table) {
                $table->dropColumn('transname');
            });
        }
    }
};
