<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Base schema for `mpesa_payments`, captured from the production database.
 *
 * Raw DDL is used (not Forge) so the definition is exact: ON UPDATE
 * CURRENT_TIMESTAMP, enums, generated columns and named foreign keys.
 * IF NOT EXISTS makes this a no-op on databases that already have the table.
 */
class CreateMpesaPaymentsTable extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS `mpesa_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_id` int(11) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `checkout_request_id` varchar(100) DEFAULT NULL,
  `merchant_request_id` varchar(100) DEFAULT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `payer_name` varchar(100) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `transaction_type` varchar(50) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT 'mpesa',
  `reference` varchar(100) DEFAULT NULL,
  `payment_time` datetime DEFAULT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `raw_response` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `result_code` int(11) DEFAULT NULL,
  `result_desc` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transaction_id` (`transaction_id`),
  KEY `invoice_id` (`invoice_id`),
  CONSTRAINT `mpesa_payments_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);
    }

    public function down()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        $this->forge->dropTable('mpesa_payments', true);
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }
}
