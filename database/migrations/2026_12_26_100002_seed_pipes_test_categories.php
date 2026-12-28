<?php

use Database\Seeders\PipesCategorySeeder;
use Illuminate\Database\Migrations\Migration;

class SeedPipesTestCategories extends Migration
{
    public function up()
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('sub_categories')) {
            \Illuminate\Support\Facades\DB::table('sub_categories')
                ->where('name', 'LIKE', '%PARAS%')
                ->update(['name' => "SWR Superfit 'O' Ring & Aqua Fittings", 'updated_at' => now()]);
        }
        if (!class_exists(PipesCategorySeeder::class, false)) {
            require_once base_path('database/seeders/PipesCategorySeeder.php');
        }
        (new PipesCategorySeeder())->run();
    }

    public function down()
    {
        // Non-destructive seed migration
    }
}
