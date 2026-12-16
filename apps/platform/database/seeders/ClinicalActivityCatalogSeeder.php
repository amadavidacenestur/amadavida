<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ClinicalActivityCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DefaultActivityCatalogSeeder::class);
    }
}
