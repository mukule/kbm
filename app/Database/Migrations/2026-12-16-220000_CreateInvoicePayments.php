<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Cash and bank payments recorded by finance (M-Pesa payments are in mpesa_payments). */
class CreateInvoicePayments extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'invoice_id'  => ['type' => 'INT', 'constraint' => 11],
            'amount'      => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'method'      => ['type' => 'VARCHAR', 'constraint' => 20],
            'reference'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'recorded_by' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'created_at'  => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('invoice_id', 'invoices', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('invoice_payments', true);
    }

    public function down()
    {
        $this->forge->dropTable('invoice_payments', true);
    }
}
