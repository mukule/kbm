<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Sales role: works on jobs for clients.
 *  - users.sales_rep_id: the salesperson who looks after this client (a customer account).
 *  - jobs.sales_id: the salesperson who created the job. The client stays its owner (created_by).
 */
class AddSalesRole extends Migration
{
    private const PERMISSIONS = [
        'clients.manage'   => 'Add clients and manage jobs for own clients',
        'clients.view_all' => 'Manage jobs for every client and assign salespeople',
    ];

    public function up()
    {
        if (! $this->db->fieldExists('sales_rep_id', 'users')) {
            $this->forge->addColumn('users', ['sales_rep_id' => ['type' => 'INT', 'null' => true, 'after' => 'role_id']]);
            $this->db->query('ALTER TABLE users ADD INDEX users_sales_rep (sales_rep_id)');
        }
        if (! $this->db->fieldExists('sales_id', 'jobs')) {
            $this->forge->addColumn('jobs', ['sales_id' => ['type' => 'INT', 'null' => true, 'after' => 'created_by']]);
        }

        $now = date('Y-m-d H:i:s');
        if ($this->db->table('roles')->where('name', 'sales')->countAllResults() === 0) {
            $this->db->table('roles')->insert([
                'name'        => 'sales',
                'label'       => 'Sales',
                'description' => 'Sales staff. Adds clients and creates and manages jobs on their behalf.',
                'is_staff'    => 1,
                'is_system'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }
        foreach (self::PERMISSIONS as $name => $label) {
            if ($this->db->table('permissions')->where('name', $name)->countAllResults() === 0) {
                $this->db->table('permissions')->insert([
                    'name' => $name, 'label' => $label, 'group' => 'Sales', 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        $this->db->query("INSERT INTO role_permissions (role_id, permission_id)
            SELECT r.id, p.id FROM roles r JOIN permissions p
              ON (r.name = 'superadmin' AND p.name IN ('clients.manage', 'clients.view_all'))
              OR (r.name = 'sales' AND p.name = 'clients.manage')
            WHERE NOT EXISTS (SELECT 1 FROM role_permissions x WHERE x.role_id = r.id AND x.permission_id = p.id)");
    }

    public function down()
    {
        // The role itself stays: staff accounts may be using it.
        $this->db->query("DELETE rp FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id
            WHERE p.name IN ('clients.manage', 'clients.view_all')");
        $this->db->table('permissions')->whereIn('name', array_keys(self::PERMISSIONS))->delete();
        $this->forge->dropColumn('jobs', 'sales_id');
        $this->forge->dropColumn('users', 'sales_rep_id');
    }
}
