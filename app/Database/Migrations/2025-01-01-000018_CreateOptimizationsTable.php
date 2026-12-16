<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Base schema for `optimizations`, captured from the production database.
 *
 * Raw DDL is used (not Forge) so the definition is exact: ON UPDATE
 * CURRENT_TIMESTAMP, enums, generated columns and named foreign keys.
 * IF NOT EXISTS makes this a no-op on databases that already have the table.
 */
class CreateOptimizationsTable extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS `optimizations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_id` int(11) NOT NULL,
  `project_id` int(11) DEFAULT NULL,
  `board_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `project_name` varchar(255) DEFAULT NULL,
  `board_name` varchar(255) NOT NULL,
  `color_name` varchar(255) NOT NULL,
  `length` decimal(10,2) NOT NULL,
  `width` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `board_price` decimal(10,2) NOT NULL,
  `board_discount` decimal(10,2) DEFAULT NULL,
  `edging_id` int(11) DEFAULT NULL,
  `edging_length1` tinyint(1) NOT NULL DEFAULT 0,
  `edging_length2` tinyint(1) NOT NULL DEFAULT 0,
  `edging_width1` tinyint(1) NOT NULL DEFAULT 0,
  `edging_width2` tinyint(1) NOT NULL DEFAULT 0,
  `edging_price` decimal(10,2) DEFAULT NULL,
  `edging_discount` decimal(10,2) DEFAULT NULL,
  `cutting_cost` decimal(10,2) NOT NULL,
  `blade_size` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `slug` varchar(255) NOT NULL,
  `total_edging_length` decimal(10,2) NOT NULL DEFAULT 0.00,
  `actual_length` decimal(10,2) NOT NULL DEFAULT 0.00,
  `actual_width` decimal(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `job_id` (`job_id`),
  KEY `fk_optimizations_board` (`board_id`),
  KEY `optimizations_ibfk_2` (`created_by`),
  CONSTRAINT `fk_optimizations_board` FOREIGN KEY (`board_id`) REFERENCES `sheets` (`id`) ON DELETE SET NULL,
  CONSTRAINT `optimizations_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `optimizations_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);
    }

    public function down()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        $this->forge->dropTable('optimizations', true);
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }
}
