<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sliders')) {
            return;
        }

        Schema::table('sliders', function (Blueprint $table) {
            if (!Schema::hasColumn('sliders', 'placement')) {
                $table->string('placement', 40)->default('top_hero')->after('screen');
            }
            if (!Schema::hasColumn('sliders', 'recommended_size')) {
                $table->string('recommended_size', 40)->nullable()->after('placement');
            }
            if (!Schema::hasColumn('sliders', 'target_type')) {
                $table->string('target_type', 32)->nullable()->after('recommended_size');
            }
            if (!Schema::hasColumn('sliders', 'target_id')) {
                $table->unsignedBigInteger('target_id')->nullable()->after('target_type');
            }
            if (!Schema::hasColumn('sliders', 'target_label')) {
                $table->string('target_label', 255)->nullable()->after('target_id');
            }
            if (!Schema::hasColumn('sliders', 'cta_link')) {
                $table->string('cta_link', 500)->nullable()->after('target_label');
            }
            if (!Schema::hasColumn('sliders', 'cta_text')) {
                $table->string('cta_text', 80)->nullable()->after('cta_link');
            }
            if (!Schema::hasColumn('sliders', 'starts_at')) {
                $table->dateTime('starts_at')->nullable()->after('startdate');
            }
            if (!Schema::hasColumn('sliders', 'ends_at')) {
                $table->dateTime('ends_at')->nullable()->after('enddate');
            }
        });

        try {
            DB::table('sliders')
                ->whereNull('placement')
                ->orWhere('placement', '')
                ->update([
                    'placement' => 'top_hero',
                    'recommended_size' => '1200 × 500 px',
                ]);
        } catch (\Throwable $e) {
            // Non-blocking data backfill
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('sliders')) {
            return;
        }

        Schema::table('sliders', function (Blueprint $table) {
            foreach ([
                'placement',
                'recommended_size',
                'target_type',
                'target_id',
                'target_label',
                'cta_link',
                'cta_text',
                'starts_at',
                'ends_at',
            ] as $column) {
                if (Schema::hasColumn('sliders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
