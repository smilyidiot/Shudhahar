<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database — roles, one demo account per
     * role, and the full Prabhadevi demo dataset, so `migrate --seed`
     * alone produces a ready-to-show instance.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            DemoAccountsSeeder::class,
            PrabhadeviRestaurantsSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
