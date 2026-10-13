<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Only demo data is seeded; real
     * accounts are created through registration.
     */
    public function run(): void
    {
        $this->call(DemoSeeder::class);
    }
}
