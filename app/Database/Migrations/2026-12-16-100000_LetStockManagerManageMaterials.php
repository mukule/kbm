<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** The stock manager also edits boards, board types and edging, prices included: materials.manage. */
class LetStockManagerManageMaterials extends Migration
{
    public function up()
    {
        // On a new database the seeders have not run yet, so the permission may not exist.
        if ($this->db->table('permissions')->where('name', 'materials.manage')->countAllResults() === 0) {
            $now = date('Y-m-d H:i:s');
            $this->db->table('permissions')->insert([
                'name'       => 'materials.manage',
                'label'      => 'Manage boards, sheets, edging and colors',
                'group'      => 'Materials',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->db->query("INSERT INTO role_permissions (role_id, permission_id)
            SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name = 'materials.manage'
            WHERE r.name = 'stock_manager'
              AND NOT EXISTS (SELECT 1 FROM role_permissions x WHERE x.role_id = r.id AND x.permission_id = p.id)");
    }

    public function down()
    {
        $this->db->query("DELETE rp FROM role_permissions rp
            JOIN roles r ON r.id = rp.role_id JOIN permissions p ON p.id = rp.permission_id
            WHERE r.name = 'stock_manager' AND p.name = 'materials.manage'");
    }
}
