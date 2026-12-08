<?php

namespace Database\Seeders;

use App\Support\Audit;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Base data every installation needs: school, roles, permissions, master lists, drug catalogue.
     * Sample students, visits and stock for trying the system out: php artisan db:seed --class=DemoSeeder
     */
    public function run(): void
    {
        Audit::disable();

        $this->call([
            FoundationSeeder::class,
            ReferenceDataSeeder::class,
            DrugCatalogueSeeder::class,
        ]);

        Audit::enable();
    }
}
