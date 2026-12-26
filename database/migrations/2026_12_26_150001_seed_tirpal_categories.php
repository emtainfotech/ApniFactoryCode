<?php

use Database\Seeders\TirpalCategorySeeder;
use Illuminate\Database\Migrations\Migration;

class SeedTirpalCategories extends Migration
{
    public function up()
    {
        (new TirpalCategorySeeder())->run();
    }

    public function down()
    {
        // Non-destructive seed migration
    }
}
