<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Operations (floor manager): confirms, holds or rejects paid orders. Finance handles the
 * payments and no longer confirms orders.
 * jobs.status gains 'rejected'; held_at / held_by / hold_reason also say who rejected it and why.
 */
class AddOperationsRole extends Migration
{
    /** Created here if missing: on a new database migrations run before the seeders. */
    private const PERMISSIONS = [
        'orders.confirm'  => ['Orders', 'Confirm, hold or reject paid orders (takes stock)'],
        'jobs.view_all'   => ['Jobs', 'View any customer job and cutting list'],
        'production.view' => ['Production', 'View production queue'],
        'stock.view'      => ['Stock', 'View stock and its history'],
    ];

    public function up()
    {
        $db = $this->db;
        $db->query("ALTER TABLE jobs MODIFY status ENUM('draft','optimized','awaiting_payment','ordered','on_hold','rejected','confirmed') NOT NULL DEFAULT 'draft'");

        $now = date('Y-m-d H:i:s');
        if ($db->table('roles')->where('name', 'operations')->countAllResults() === 0) {
            $db->table('roles')->insert([
                'name'        => 'operations',
                'label'       => 'Operations',
                'description' => 'Floor manager. Checks paid orders and confirms, holds or rejects them.',
                'is_staff'    => 1,
                'is_system'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }
        foreach (self::PERMISSIONS as $name => [$group, $label]) {
            if ($db->table('permissions')->where('name', $name)->countAllResults() === 0) {
                $db->table('permissions')->insert(['name' => $name, 'label' => $label, 'group' => $group, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        $db->table('permissions')->where('name', 'orders.confirm')->update(['label' => self::PERMISSIONS['orders.confirm'][1]]);

        $db->query("INSERT INTO role_permissions (role_id, permission_id)
            SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name IN ('orders.confirm', 'jobs.view_all', 'production.view', 'stock.view')
            WHERE r.name = 'operations'
              AND NOT EXISTS (SELECT 1 FROM role_permissions x WHERE x.role_id = r.id AND x.permission_id = p.id)");
        $db->query("DELETE rp FROM role_permissions rp JOIN roles r ON r.id = rp.role_id JOIN permissions p ON p.id = rp.permission_id
            WHERE r.name = 'finance' AND p.name = 'orders.confirm'");
    }

    public function down()
    {
        // The role itself stays: staff accounts may be using it.
        $this->db->query("UPDATE jobs SET status = 'on_hold' WHERE status = 'rejected'");
        $this->db->query("ALTER TABLE jobs MODIFY status ENUM('draft','optimized','awaiting_payment','ordered','on_hold','confirmed') NOT NULL DEFAULT 'draft'");
        $this->db->query("INSERT INTO role_permissions (role_id, permission_id)
            SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name = 'orders.confirm'
            WHERE r.name = 'finance' AND NOT EXISTS (SELECT 1 FROM role_permissions x WHERE x.role_id = r.id AND x.permission_id = p.id)");
    }
}
