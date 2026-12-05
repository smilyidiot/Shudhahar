<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database — roles, one demo account per
     * role, and a small demo dataset, so `migrate --seed` alone
     * produces a ready-to-show instance.
     *
     * Deliberately does NOT use WithoutModelEvents: Restaurant's
     * `creating` listener assigns public_token, which every seeded
     * restaurant needs for its public/QR-code route to resolve.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            DemoAccountsSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
