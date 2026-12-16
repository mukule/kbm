<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Finance sees the payments, so finance confirms (or holds) paid orders: orders.confirm. */
class LetFinanceConfirmOrders extends Migration
{
    public function up()
    {
        $this->db->query("INSERT INTO role_permissions (role_id, permission_id)
            SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name = 'orders.confirm'
            WHERE r.name = 'finance'
              AND NOT EXISTS (SELECT 1 FROM role_permissions x WHERE x.role_id = r.id AND x.permission_id = p.id)");
    }

    public function down()
    {
        $this->db->query("DELETE rp FROM role_permissions rp
            JOIN roles r ON r.id = rp.role_id JOIN permissions p ON p.id = rp.permission_id
            WHERE r.name = 'finance' AND p.name = 'orders.confirm'");
    }
}
