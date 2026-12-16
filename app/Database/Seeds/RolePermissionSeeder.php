<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * Default permissions for the built-in roles.
 *
 * After the first run, permissions are managed in the admin UI
 * (Roles & Permissions). Re-running this seeder will NOT undo those changes:
 *   - superadmin ('*') is always topped up with every permission, including new ones;
 *   - any other role gets its defaults below only while it has no permissions at all.
 */
class RolePermissionSeeder extends Seeder
{
    public const MATRIX = [
        'superadmin' => '*',

        'finance' => [
            'finance.view',
            'invoices.record_payment',
            'jobs.view_all',
        ],

        'operations' => [
            'orders.confirm',
            'jobs.view_all',
            'production.view',
            'stock.view',
        ],

        'production' => [
            'production.view',
            'production.update',
            'jobs.view_all',
        ],

        'sales' => [
            'clients.manage',
        ],

        'stock_manager' => [
            'stock.view',
            'stock.manage',
            'boards.create',
            'colors.manage',
            'materials.manage',
        ],

        // Customers work only in their own area, which needs a login but no permission.
        'customer' => [],
    ];

    public function run()
    {
        $roles       = array_column($this->db->table('roles')->get()->getResultArray(), 'id', 'name');
        $permissions = array_column($this->db->table('permissions')->get()->getResultArray(), 'id', 'name');

        foreach (self::MATRIX as $roleName => $granted) {
            if (! isset($roles[$roleName])) {
                throw new RuntimeException("Role '{$roleName}' not found. Run RoleSeeder first.");
            }

            $roleId  = (int) $roles[$roleName];
            $current = array_map('intval', array_column(
                $this->db->table('role_permissions')->select('permission_id')->where('role_id', $roleId)->get()->getResultArray(),
                'permission_id'
            ));

            if ($granted !== '*' && $current !== []) {
                continue; // already configured (possibly in the admin UI)
            }

            $names = $granted === '*' ? array_keys($permissions) : $granted;

            $rows = [];
            foreach ($names as $permName) {
                if (! isset($permissions[$permName])) {
                    throw new RuntimeException("Permission '{$permName}' not found. Add it to PermissionSeeder.");
                }
                if (! in_array((int) $permissions[$permName], $current, true)) {
                    $rows[] = ['role_id' => $roleId, 'permission_id' => (int) $permissions[$permName]];
                }
            }

            if ($rows) {
                $this->db->table('role_permissions')->insertBatch($rows);
            }
        }
    }
}
