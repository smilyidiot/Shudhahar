<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * One demo account per non-owner role, all sharing the password
 * 'password' — lets anyone reviewing the app sign in and see the
 * officer/admin/public experience without registering their own account.
 * Owner demo accounts come from PrabhadeviRestaurantsSeeder/DemoDataSeeder
 * instead, since each owner needs its own restaurant attached.
 */
class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $accounts = [
            ['email' => 'admin@example.com', 'name' => 'Demo Admin', 'role' => 'admin'],
            ['email' => 'officer@example.com', 'name' => 'Demo Officer', 'role' => 'officer'],
            ['email' => 'public@example.com', 'name' => 'Demo Public', 'role' => 'public'],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrCreate(
                ['email' => $account['email']],
                ['name' => $account['name'], 'password' => bcrypt('password')]
            );
            $user->syncRoles([$account['role']]);
        }
    }
}
