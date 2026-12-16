<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Everything a new installation needs, in order:
 *
 *   php spark migrate
 *   php spark db:seed DatabaseSeeder
 *
 * The test customers' jobs, invoices and payments can be removed at any time:
 *
 *   php spark testdata:delete               (add --accounts to remove the test customers too)
 *
 * Safe to re-run: each step only adds what is missing.
 */
class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call(RolesAndPermissionsSeeder::class); // 1. permissions, roles, who may do what
        $this->call(StaffSeeder::class);               // 2. staff accounts, including the Super Admin
        $this->call(ReferenceDataSeeder::class);       // 3. unit, blade size, cutting and commission rates
        $this->call(AccessorySeeder::class);           // 4. sample accessories (check the prices)
        $this->call(TestDataSeeder::class);            // 5. test customers and their sample jobs, with the boards and edging used
    }
}
