<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * One-row table for Settings → Payments. mode 'test' charges test_amount (KSh 1) on every
 * M-Pesa request; 'live' charges the real amount. Starts in test mode.
 * Also moves the paybill here from company_profile.
 */
class CreatePaymentSettings extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'mode'        => ['type' => 'ENUM', 'constraint' => ['test', 'live'], 'default' => 'test'],
            'test_amount' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'paybill'     => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'updated_by'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('payment_settings');
        $now = date('Y-m-d H:i:s');
        $this->db->table('payment_settings')->insert(['mode' => 'test', 'test_amount' => 1, 'created_at' => $now, 'updated_at' => $now]);

        if ($this->db->fieldExists('paybill', 'company_profile')) {
            $this->forge->dropColumn('company_profile', 'paybill');
        }
    }

    public function down()
    {
        $this->forge->dropTable('payment_settings', true);
    }
}
