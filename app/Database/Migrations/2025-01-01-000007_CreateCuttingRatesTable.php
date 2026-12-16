<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Base schema for `cutting_rates`, captured from the production database.
 *
 * Raw DDL is used (not Forge) so the definition is exact: ON UPDATE
 * CURRENT_TIMESTAMP, enums, generated columns and named foreign keys.
 * IF NOT EXISTS makes this a no-op on databases that already have the table.
 */
class CreateCuttingRatesTable extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS `cutting_rates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `rate` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);
    }

    public function down()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        $this->forge->dropTable('cutting_rates', true);
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }
}
