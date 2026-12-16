<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * boards.create (add boards and board types) and colors.manage, for the stock manager and
 * the super admin. Changing or deleting boards, prices and edging stays with materials.manage.
 */
class LetStockManagerAddBoards extends Migration
{
    private const PERMISSIONS = [
        'boards.create' => 'Add boards and board types',
        'colors.manage' => 'Manage colors and color types',
    ];

    public function up()
    {
        $now = date('Y-m-d H:i:s');

        foreach (self::PERMISSIONS as $name => $label) {
            if ($this->db->table('permissions')->where('name', $name)->countAllResults() === 0) {
                $this->db->table('permissions')->insert([
                    'name'       => $name,
                    'label'      => $label,
                    'group'      => 'Materials',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $this->db->query("INSERT INTO role_permissions (role_id, permission_id)
            SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name IN ('boards.create', 'colors.manage')
            WHERE r.name IN ('stock_manager', 'superadmin')
              AND NOT EXISTS (SELECT 1 FROM role_permissions x WHERE x.role_id = r.id AND x.permission_id = p.id)");
    }

    public function down()
    {
        $this->db->query("DELETE rp FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id
            WHERE p.name IN ('boards.create', 'colors.manage')");
        $this->db->table('permissions')->whereIn('name', array_keys(self::PERMISSIONS))->delete();
    }
}
