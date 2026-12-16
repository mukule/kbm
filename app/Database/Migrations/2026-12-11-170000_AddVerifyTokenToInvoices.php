<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * invoices.verify_token: random key behind the QR code on each invoice (public check page,
 * /invoices/verify/{token}). (Its company_profile.paybill was moved to payment_settings.)
 */
class AddVerifyTokenToInvoices extends Migration
{
    public function up()
    {
        $this->forge->addColumn('invoices', [
            'verify_token' => ['type' => 'CHAR', 'constraint' => 32, 'null' => true, 'after' => 'invoice_number'],
        ]);
        foreach ($this->db->table('invoices')->select('id')->get()->getResultArray() as $row) {
            $this->db->table('invoices')->where('id', $row['id'])->update(['verify_token' => bin2hex(random_bytes(16))]);
        }
        $this->db->query('ALTER TABLE invoices ADD UNIQUE KEY invoices_verify_token_unique (verify_token)');

        $this->forge->addColumn('company_profile', [
            'paybill' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'website'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('invoices', 'verify_token');
        if ($this->db->fieldExists('paybill', 'company_profile')) {
            $this->forge->dropColumn('company_profile', 'paybill');
        }
    }
}
