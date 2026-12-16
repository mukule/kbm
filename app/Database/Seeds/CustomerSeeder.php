<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * The test customer accounts (data/customers.json), marked users.is_test. Passwords there
 * are already hashed. Everything they order can be removed with `php spark testdata:delete`.
 * Safe to re-run: an email or username already in the system is left as it is, unmarked.
 */
class CustomerSeeder extends Seeder
{
    public function run()
    {
        $file = __DIR__ . '/data/customers.json';
        if (! is_file($file)) {
            throw new RuntimeException("Copy data/customers.json to app/Database/Seeds/data first: it holds the accounts and is kept out of Git.");
        }
        $customers = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        $users     = $this->db->table('users');
        $role      = $this->db->table('roles')->where('name', 'customer')->get()->getRowArray();
        if (! $role) {
            throw new RuntimeException('Run RolesAndPermissionsSeeder first.');
        }

        $this->db->transException(true)->transStart();
        foreach ($customers as $c) {
            if ($users->where('email', $c['email'])->orWhere('username', $c['username'])->countAllResults() > 0) {
                echo "  customer: {$c['username']} already exists, left as it is\n";
                continue;
            }
            $rep     = $c['sales_rep'] ? $users->where('username', $c['sales_rep'])->get()->getRowArray() : null;
            $billing = $c['billing'];
            unset($c['sales_rep'], $c['billing']);

            $users->insert($c + ['role_id' => $role['id'], 'sales_rep_id' => $rep['id'] ?? null, 'active' => 1, 'is_test' => 1]);
            if ($billing) {
                $now = date('Y-m-d H:i:s');
                $this->db->table('billing_addresses')->insert($billing + ['user_id' => $this->db->insertID(), 'created_at' => $now, 'updated_at' => $now]);
            }
            echo "  customer: {$c['username']} ({$c['email']}) created, test account\n";
        }
        $this->db->transComplete();
    }
}
