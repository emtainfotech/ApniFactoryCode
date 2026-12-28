<?php

use Database\Seeders\TirpalCategorySeeder;
use Illuminate\Database\Migrations\Migration;

class SeedTirpalCategories extends Migration
{
    public function up()
    {
        if (!class_exists(TirpalCategorySeeder::class, false)) {
            require_once base_path('database/seeders/TirpalCategorySeeder.php');
        }
        (new TirpalCategorySeeder())->run();
    }

    public function down()
    {
        // Non-destructive seed migration
    }
}
