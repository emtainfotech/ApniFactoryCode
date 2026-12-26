<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCategoryTemplateAndVariantFields extends Migration
{
    public function up()
    {
        try {
            if (Schema::hasTable('main_categories')) {
                Schema::table('main_categories', function (Blueprint $table) {
                    if (!Schema::hasColumn('main_categories', 'catalogue_type')) {
                        $table->string('catalogue_type', 40)->nullable();
                    }
                    if (!Schema::hasColumn('main_categories', 'category_schema_config')) {
                        $table->json('category_schema_config')->nullable();
                    }
                });
            }
        } catch (\Throwable $e) {
        }

        try {
            if (Schema::hasTable('categories')) {
                Schema::table('categories', function (Blueprint $table) {
                    if (!Schema::hasColumn('categories', 'catalogue_type')) {
                        $table->string('catalogue_type', 40)->nullable();
                    }
                    if (!Schema::hasColumn('categories', 'category_schema_config')) {
                        $table->json('category_schema_config')->nullable();
                    }
                });
            }
        } catch (\Throwable $e) {
        }

        try {
            if (Schema::hasTable('products')) {
                Schema::table('products', function (Blueprint $table) {
                    if (!Schema::hasColumn('products', 'catalogue_type')) {
                        $table->string('catalogue_type', 40)->nullable();
                    }
                    if (!Schema::hasColumn('products', 'category_specifications')) {
                        $table->json('category_specifications')->nullable();
                    }
                });
            }
        } catch (\Throwable $e) {
        }

        try {
            if (Schema::hasTable('product_attributes')) {
                Schema::table('product_attributes', function (Blueprint $table) {
                    if (!Schema::hasColumn('product_attributes', 'variant_label')) {
                        $table->string('variant_label', 140)->nullable();
                    }
                    if (!Schema::hasColumn('product_attributes', 'size_inch')) {
                        $table->string('size_inch', 60)->nullable();
                    }
                    if (!Schema::hasColumn('product_attributes', 'size_mm')) {
                        $table->string('size_mm', 60)->nullable();
                    }
                    if (!Schema::hasColumn('product_attributes', 'pcs_per_box')) {
                        $table->integer('pcs_per_box')->nullable();
                    }
                    if (!Schema::hasColumn('product_attributes', 'variant_spec')) {
                        $table->string('variant_spec', 140)->nullable();
                    }
                    if (!Schema::hasColumn('product_attributes', 'item_code')) {
                        $table->string('item_code', 60)->nullable();
                    }
                });
            }
        } catch (\Throwable $e) {
        }
    }

    public function down()
    {
        if (Schema::hasTable('product_attributes')) {
            Schema::table('product_attributes', function (Blueprint $table) {
                foreach (['variant_label', 'size_inch', 'size_mm', 'pcs_per_box', 'variant_spec', 'item_code'] as $col) {
                    if (Schema::hasColumn('product_attributes', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                foreach (['catalogue_type', 'category_specifications'] as $col) {
                    if (Schema::hasColumn('products', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('categories')) {
            Schema::table('categories', function (Blueprint $table) {
                foreach (['catalogue_type', 'category_schema_config'] as $col) {
                    if (Schema::hasColumn('categories', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('main_categories')) {
            Schema::table('main_categories', function (Blueprint $table) {
                foreach (['catalogue_type', 'category_schema_config'] as $col) {
                    if (Schema::hasColumn('main_categories', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
}
