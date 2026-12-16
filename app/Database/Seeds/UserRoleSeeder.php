<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Gives every user without a role the role matching their old access_lvl.
 * Users that already have a role_id are left alone, so it is safe to re-run.
 */
class UserRoleSeeder extends Seeder
{
    public function run()
    {
        $roles = array_column($this->db->table('roles')->get()->getResultArray(), 'id', 'name');

        foreach (RoleSeeder::ROLES as $name => $role) {
            if (! isset($roles[$name], $role['legacy_access_lvl'])) {
                continue;
            }

            $this->db->table('users')
                ->where('role_id', null)
                ->where('access_lvl', $role['legacy_access_lvl'])
                ->update(['role_id' => $roles[$name]]);
        }

        // Anything left (unknown access_lvl) becomes a customer: least privilege.
        if (isset($roles['customer'])) {
            $this->db->table('users')
                ->where('role_id', null)
                ->update(['role_id' => $roles['customer']]);
        }
    }
}
