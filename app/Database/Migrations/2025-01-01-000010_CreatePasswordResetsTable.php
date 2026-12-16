<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Base schema for `password_resets`, captured from the production database.
 *
 * Raw DDL is used (not Forge) so the definition is exact: ON UPDATE
 * CURRENT_TIMESTAMP, enums, generated columns and named foreign keys.
 * IF NOT EXISTS makes this a no-op on databases that already have the table.
 */
class CreatePasswordResetsTable extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `token_expiry` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);
    }

    public function down()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        $this->forge->dropTable('password_resets', true);
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }
}
