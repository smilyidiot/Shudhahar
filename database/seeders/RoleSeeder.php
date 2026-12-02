<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * The four ShudhAhar roles. No permissions are attached yet —
     * each feature wires its own permission checks as it's built.
     *
     * @var list<string>
     */
    private const ROLES = ['owner', 'officer', 'public', 'admin'];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::ROLES as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }
    }
}
