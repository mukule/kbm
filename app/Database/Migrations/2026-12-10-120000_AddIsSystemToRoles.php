<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Built-in roles (customer, finance, production, superadmin) are marked
 * is_system = 1: they cannot be deleted or renamed from the admin UI,
 * because code depends on them (registration uses "customer").
 */
class AddIsSystemToRoles extends Migration
{
    public function up()
    {
        $this->forge->addColumn('roles', [
            'is_system' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'is_staff'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('roles', 'is_system');
    }
}
