<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ProductionSeeder::class);

        // Data demo hanya dijalankan di environment lokal / testing, tidak pernah di production
        if (! app()->isProduction()) {
            $this->call(SimpegDemoSeeder::class);
        }
    }
}