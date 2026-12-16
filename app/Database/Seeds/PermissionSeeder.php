<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Every permission the app checks. Route filters use these names
 * (e.g. 'permission:staff.create') and views use can('staff.create').
 *
 * Safe to re-run: existing rows are updated by name, new ones inserted, and
 * permissions removed from this list are deleted.
 */
class PermissionSeeder extends Seeder
{
    public const PERMISSIONS = [
        // name                       => [group, label]
        'dashboard.view'              => ['Dashboard',  'View admin dashboard'],

        'finance.view'                => ['Finance',    'View finance overview'],
        'invoices.record_payment'     => ['Finance',    'Record manual invoice payments'],

        'production.view'             => ['Production', 'View production queue'],
        'production.update'           => ['Production', 'Update job completion status'],

        'jobs.view_all'               => ['Jobs',       'View any customer job and cutting list'],

        'orders.confirm'              => ['Orders',     'Confirm, hold or reject paid orders (takes stock)'],

        'staff.view'                  => ['Staff',      'View staff list'],
        'staff.create'                => ['Staff',      'Create staff accounts'],
        'staff.edit'                  => ['Staff',      'Edit staff accounts and roles'],
        'staff.toggle_status'         => ['Staff',      'Activate / deactivate staff accounts'],

        'roles.view'                  => ['Roles',      'View the list of system roles'],
        'roles.create'                => ['Roles',      'Create new roles'],
        'roles.edit'                  => ['Roles',      'Edit roles and assign their permissions'],
        'roles.delete'                => ['Roles',      'Delete roles'],

        'customers.view'              => ['Customers',  'View registered customers'],

        'materials.manage'            => ['Materials',  'Manage boards, edging, accessories and colors'],

        'boards.create'               => ['Materials',  'Add boards and board types'],
        'colors.manage'               => ['Materials',  'Manage colors and color types'],

        'clients.manage'              => ['Sales',      'Add clients and manage jobs for own clients'],
        'clients.view_all'            => ['Sales',      'Manage jobs for every client and assign salespeople'],

        'stock.view'                  => ['Stock',      'View stock and its history'],
        'stock.manage'                => ['Stock',      'Receive stock and correct counts'],

        'settings.manage'             => ['Settings',   'Manage units, blade size, cutting and commission rates'],
    ];

    public function run()
    {
        $table = $this->db->table('permissions');
        $now   = date('Y-m-d H:i:s');

        foreach (self::PERMISSIONS as $name => [$group, $label]) {
            $existing = $table->where('name', $name)->get()->getRowArray();

            $row = ['group' => $group, 'label' => $label, 'updated_at' => $now];

            if ($existing) {
                $table->where('id', $existing['id'])->update($row);
            } else {
                $table->insert($row + ['name' => $name, 'created_at' => $now]);
            }
        }

        // Permissions live in code: remove any no longer listed above
        // (role_permissions rows go with them via ON DELETE CASCADE).
        $this->db->table('permissions')
            ->whereNotIn('name', array_keys(self::PERMISSIONS))
            ->delete();
    }
}
