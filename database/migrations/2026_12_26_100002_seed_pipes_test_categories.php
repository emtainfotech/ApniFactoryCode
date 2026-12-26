<?php

use Database\Seeders\PipesCategorySeeder;
use Illuminate\Database\Migrations\Migration;

class SeedPipesTestCategories extends Migration
{
    public function up()
    {
        (new PipesCategorySeeder())->run();
    }

    public function down()
    {
        // Non-destructive seed migration
    }
}
