<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Base schema for `projects`, captured from the production database.
 *
 * Raw DDL is used (not Forge) so the definition is exact: ON UPDATE
 * CURRENT_TIMESTAMP, enums, generated columns and named foreign keys.
 * IF NOT EXISTS makes this a no-op on databases that already have the table.
 */
class CreateProjectsTable extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS `projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `slug` varchar(255) NOT NULL,
  `label` varchar(2) DEFAULT NULL,
  `sheet_id` int(11) NOT NULL,
  `board_type_id` int(11) NOT NULL,
  `sheet_length` decimal(10,2) NOT NULL,
  `sheet_width` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `edging_length1` int(11) DEFAULT NULL,
  `edging_length2` int(11) DEFAULT NULL,
  `edging_width1` int(11) DEFAULT NULL,
  `edging_width2` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `other_details` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `complete` tinyint(1) NOT NULL DEFAULT 0,
  `edged` tinyint(1) DEFAULT 0,
  `paid` tinyint(1) DEFAULT 0,
  `status` tinyint(1) DEFAULT 0,
  `job_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uuid` (`uuid`),
  KEY `fk_projects_sheet` (`sheet_id`),
  KEY `fk_project_job` (`job_id`),
  KEY `fk_created_by` (`created_by`),
  CONSTRAINT `fk_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_project_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_projects_sheet` FOREIGN KEY (`sheet_id`) REFERENCES `sheets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);
    }

    public function down()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        $this->forge->dropTable('projects', true);
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }
}
