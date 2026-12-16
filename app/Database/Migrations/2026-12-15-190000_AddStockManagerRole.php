<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Stock Manager role, with stock.view and stock.manage (also given to the super admin). */
class AddStockManagerRole extends Migration
{
    private const PERMISSIONS = [
        'stock.view'   => 'View stock and its history',
        'stock.manage' => 'Receive stock and correct counts',
    ];

    public function up()
    {
        $now = date('Y-m-d H:i:s');

        if ($this->db->table('roles')->where('name', 'stock_manager')->countAllResults() === 0) {
            $this->db->table('roles')->insert([
                'name'        => 'stock_manager',
                'label'       => 'Stock Manager',
                'description' => 'Inventory staff. Receives boards and edging and keeps the stock counts right.',
                'is_staff'    => 1,
                'is_system'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        foreach (self::PERMISSIONS as $name => $label) {
            if ($this->db->table('permissions')->where('name', $name)->countAllResults() === 0) {
                $this->db->table('permissions')->insert([
                    'name'       => $name,
                    'label'      => $label,
                    'group'      => 'Stock',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $this->db->query("INSERT INTO role_permissions (role_id, permission_id)
            SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name IN ('stock.view', 'stock.manage')
            WHERE r.name IN ('stock_manager', 'superadmin')
              AND NOT EXISTS (SELECT 1 FROM role_permissions x WHERE x.role_id = r.id AND x.permission_id = p.id)");
    }

    public function down()
    {
        // The role itself stays: staff accounts may be using it.
        $this->db->query("DELETE rp FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id
            WHERE p.name IN ('stock.view', 'stock.manage')");
        $this->db->table('permissions')->whereIn('name', array_keys(self::PERMISSIONS))->delete();
    }
}
