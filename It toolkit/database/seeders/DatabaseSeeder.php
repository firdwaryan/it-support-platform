<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdministrationSeeder::class,
            AccessControlSeeder::class,
            ScriptSeeder::class,
            DocumentationSeeder::class,
            UtilityCatalogSeeder::class,
            ProcurementSeeder::class,
        ]);
    }
}
