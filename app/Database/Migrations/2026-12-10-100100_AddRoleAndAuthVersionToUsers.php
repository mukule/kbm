<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * - role_id:      replaces the old numeric users.access_lvl (kept for now, no longer read).
 * - auth_version: bumped whenever a user's password, role or active status changes.
 *                 Every session stores the version it was created with; a mismatch
 *                 ends that session on the next request.
 */
class AddRoleAndAuthVersionToUsers extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'role_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
                'after'    => 'access_lvl',
            ],
            'auth_version' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'default'    => 0,
                'null'       => false,
                'after'      => 'active',
            ],
        ]);

        $this->db->query('ALTER TABLE `users` ADD INDEX `users_role_id_index` (`role_id`)');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `users` DROP INDEX `users_role_id_index`');
        $this->forge->dropColumn('users', ['role_id', 'auth_version']);
    }
}
