<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** users.is_test: a customer account made for testing. `php spark testdata:delete` removes its jobs. */
class AddTestAccounts extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('is_test', 'users')) {
            $this->forge->addColumn('users', [
                'is_test' => ['type' => 'TINYINT', 'constraint' => 1, 'null' => false, 'default' => 0, 'after' => 'active'],
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'is_test');
    }
}
