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
        (new PipesCategorySeeder())->run();
    }

    public function down()
    {
        // Non-destructive seed migration
    }
}
