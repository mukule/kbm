<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Base schema for `jobs`, captured from the production database.
 *
 * Raw DDL is used (not Forge) so the definition is exact: ON UPDATE
 * CURRENT_TIMESTAMP, enums, generated columns and named foreign keys.
 * IF NOT EXISTS makes this a no-op on databases that already have the table.
 */
class CreateJobsTable extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ref_number` varchar(6) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `created_by` int(11) NOT NULL,
  `status` enum('draft','optimized','ordered','confirmed') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `slug` varchar(255) NOT NULL,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `commission_amount` decimal(10,2) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  UNIQUE KEY `ref_number` (`ref_number`),
  KEY `fk_jobs_created_by` (`created_by`),
  CONSTRAINT `fk_jobs_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);
    }

    public function down()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        $this->forge->dropTable('jobs', true);
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }
}
