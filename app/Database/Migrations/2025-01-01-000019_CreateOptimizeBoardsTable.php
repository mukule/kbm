<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Base schema for `optimize_boards`, captured from the production database.
 *
 * Raw DDL is used (not Forge) so the definition is exact: ON UPDATE
 * CURRENT_TIMESTAMP, enums, generated columns and named foreign keys.
 * IF NOT EXISTS makes this a no-op on databases that already have the table.
 */
class CreateOptimizeBoardsTable extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS `optimize_boards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_id` int(11) NOT NULL,
  `board_id` int(11) NOT NULL,
  `board_url` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `image_id` int(11) NOT NULL,
  `wastage` decimal(10,2) NOT NULL DEFAULT 0.00,
  `pieces` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `optimize_boards_fk_jobs` (`job_id`),
  KEY `optimize_boards_fk_sheets` (`board_id`),
  CONSTRAINT `optimize_boards_fk_jobs` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `optimize_boards_fk_sheets` FOREIGN KEY (`board_id`) REFERENCES `sheets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);
    }

    public function down()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        $this->forge->dropTable('optimize_boards', true);
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }
}
