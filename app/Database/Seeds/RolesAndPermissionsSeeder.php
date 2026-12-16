<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Run with:  php spark db:seed RolesAndPermissionsSeeder
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run()
    {
        $this->call(PermissionSeeder::class);
        $this->call(RoleSeeder::class);
        $this->call(RolePermissionSeeder::class);
        $this->call(UserRoleSeeder::class);
    }
}
