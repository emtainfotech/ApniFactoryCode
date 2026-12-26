<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BackfillNullProductTimestamps extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('products')) {
            return;
        }

        $nullProducts = DB::table('products')
            ->where(function ($q) {
                $q->whereNull('created_at')
                  ->orWhere('created_at', '0000-00-00 00:00:00')
                  ->orWhere('created_at', '<', '2000-01-01 00:00:00');
            })
            ->get(['id', 'updated_at', 'submitted_at']);

        if ($nullProducts->isEmpty()) {
            return;
        }

        $hasAttrCreatedAt = Schema::hasTable('product_attributes') && Schema::hasColumn('product_attributes', 'created_at');
        $hasRevCreatedAt = Schema::hasTable('product_review_histories') && Schema::hasColumn('product_review_histories', 'created_at');

        foreach ($nullProducts as $prod) {
            $resolved = null;

            if (!empty($prod->submitted_at) && strtotime((string) $prod->submitted_at) > strtotime('2000-01-01')) {
                $resolved = $prod->submitted_at;
            } elseif (!empty($prod->updated_at) && strtotime((string) $prod->updated_at) > strtotime('2000-01-01')) {
                $resolved = $prod->updated_at;
            }

            if (!$resolved && $hasRevCreatedAt) {
                $revDate = DB::table('product_review_histories')
                    ->where('product_id', $prod->id)
                    ->whereNotNull('created_at')
                    ->orderBy('id', 'asc')
                    ->value('created_at');
                if (!empty($revDate) && strtotime((string) $revDate) > strtotime('2000-01-01')) {
                    $resolved = $revDate;
                }
            }

            if (!$resolved && $hasAttrCreatedAt) {
                $attrDate = DB::table('product_attributes')
                    ->where('product_id', $prod->id)
                    ->whereNotNull('created_at')
                    ->orderBy('id', 'asc')
                    ->value('created_at');
                if (!empty($attrDate) && strtotime((string) $attrDate) > strtotime('2000-01-01')) {
                    $resolved = $attrDate;
                }
            }

            $resolved = $resolved ?: now();
            DB::table('products')->where('id', $prod->id)->update([
                'created_at' => $resolved,
                'updated_at' => $prod->updated_at ?: $resolved,
            ]);
        }
    }

    public function down()
    {
        // Non-destructive timestamp backfill
    }
}
