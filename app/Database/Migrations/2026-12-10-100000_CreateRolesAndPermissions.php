<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Roles, permissions and the pivot that links them.
 * Data is filled by App\Database\Seeds\RolesAndPermissionsSeeder.
 */
class CreateRolesAndPermissions extends Migration
{
    public function up()
    {
        // roles
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 50],   // machine name, e.g. "finance"
            'label'       => ['type' => 'VARCHAR', 'constraint' => 100],  // display name, e.g. "Finance"
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_staff'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('name');
        $this->forge->createTable('roles', true, ['ENGINE' => 'InnoDB']);

        // permissions
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 100],  // e.g. "staff.create"
            'label'       => ['type' => 'VARCHAR', 'constraint' => 150],
            'group'       => ['type' => 'VARCHAR', 'constraint' => 50],   // UI grouping, e.g. "Staff"
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('name');
        $this->forge->createTable('permissions', true, ['ENGINE' => 'InnoDB']);

        // role_permissions (pivot)
        $this->forge->addField([
            'role_id'       => ['type' => 'INT', 'unsigned' => true],
            'permission_id' => ['type' => 'INT', 'unsigned' => true],
        ]);
        $this->forge->addPrimaryKey(['role_id', 'permission_id']);
        $this->forge->addForeignKey('role_id', 'roles', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('permission_id', 'permissions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('role_permissions', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('role_permissions', true);
        $this->forge->dropTable('permissions', true);
        $this->forge->dropTable('roles', true);
    }
}
