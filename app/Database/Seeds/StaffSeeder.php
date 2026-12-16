<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * Staff accounts (data/staff.json) with their roles. Passwords there are already hashed.
 * Safe to re-run: an email or username already in the system is left as it is, so
 * passwords and roles changed in the admin are never overwritten.
 */
class StaffSeeder extends Seeder
{
    public function run()
    {
        $file = __DIR__ . '/data/staff.json';
        if (! is_file($file)) {
            throw new RuntimeException("Copy data/staff.json to app/Database/Seeds/data first: it holds the accounts and is kept out of Git.");
        }
        $staff = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        $roles = array_column($this->db->table('roles')->get()->getResultArray(), 'id', 'name');
        $users = $this->db->table('users');

        foreach ($staff as $person) {
            $role = $person['role'];
            unset($person['role']);

            if ($users->where('email', $person['email'])->orWhere('username', $person['username'])->countAllResults() > 0) {
                echo "  staff   : {$person['username']} already exists, left as it is\n";
                continue;
            }
            if (! isset($roles[$role])) {
                throw new RuntimeException("Role '{$role}' not found. Run RolesAndPermissionsSeeder first.");
            }

            $users->insert($person + ['role_id' => $roles[$role]]);
            echo "  staff   : {$person['username']} created ({$role})\n";
        }
    }
}
