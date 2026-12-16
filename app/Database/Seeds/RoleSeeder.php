<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Application roles. `legacy_access_lvl` maps the old users.access_lvl values
 * so existing accounts can be backfilled (see UserRoleSeeder).
 *
 * Safe to re-run: missing roles are inserted; existing ones keep the label and
 * description set in the admin UI (Roles & Permissions).
 */
class RoleSeeder extends Seeder
{
    public const ROLES = [
        'customer' => [
            'label'             => 'Customer',
            'description'       => 'Registered customer. Manages own jobs, projects, invoices and payments.',
            'is_staff'          => 0,
            'legacy_access_lvl' => 0,
        ],
        'finance' => [
            'label'             => 'Finance',
            'description'       => 'Finance staff. Views payments and records manual payments.',
            'is_staff'          => 1,
            'legacy_access_lvl' => 1,
        ],
        'operations' => [
            'label'             => 'Operations',
            'description'       => 'Floor manager. Checks paid orders and confirms, holds or rejects them.',
            'is_staff'          => 1,
            'legacy_access_lvl' => null, // new role: no old access level maps to it
        ],
        'production' => [
            'label'             => 'Production',
            'description'       => 'Production staff. Views and updates the production queue.',
            'is_staff'          => 1,
            'legacy_access_lvl' => 2,
        ],
        'sales' => [
            'label'             => 'Sales',
            'description'       => 'Sales staff. Adds clients and creates and manages jobs on their behalf.',
            'is_staff'          => 1,
            'legacy_access_lvl' => null, // new role: no old access level maps to it
        ],
        'stock_manager' => [
            'label'             => 'Stock Manager',
            'description'       => 'Inventory staff. Receives boards and edging and keeps the stock counts right.',
            'is_staff'          => 1,
            'legacy_access_lvl' => null, // new role: no old access level maps to it
        ],
        'superadmin' => [
            'label'             => 'Super Admin',
            'description'       => 'Full access to every part of the system.',
            'is_staff'          => 1,
            'legacy_access_lvl' => 3,
        ],
    ];

    public function run()
    {
        $table = $this->db->table('roles');
        $now   = date('Y-m-d H:i:s');

        foreach (self::ROLES as $name => $role) {
            $existing = $table->where('name', $name)->get()->getRowArray();

            if ($existing) {
                // Keep label/description edited in the admin UI; only enforce
                // what the code relies on.
                $table->where('id', $existing['id'])->update([
                    'is_staff'  => $role['is_staff'],
                    'is_system' => 1,
                ]);

                continue;
            }

            $table->insert([
                'name'        => $name,
                'label'       => $role['label'],
                'description' => $role['description'],
                'is_staff'    => $role['is_staff'],
                'is_system'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }
    }
}
