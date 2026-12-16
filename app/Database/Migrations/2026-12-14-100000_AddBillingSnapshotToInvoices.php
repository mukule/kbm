<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Each invoice keeps its own copy of the billing details ("Bill To"), taken at checkout,
 * so a customer changing their address later does not rewrite issued invoices.
 * Existing invoices are filled from the customer's current billing address, which is
 * what they showed until now; invoices of customers without one stay empty and keep
 * falling back to the account details.
 */
class AddBillingSnapshotToInvoices extends Migration
{
    public function up()
    {
        $this->forge->addColumn('invoices', [
            'bill_name'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'status'],
            'bill_phone'    => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'after' => 'bill_name'],
            'bill_email'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'bill_phone'],
            'bill_postal'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'bill_email'],
            'bill_physical' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'bill_postal'],
        ]);

        $this->db->query(
            'UPDATE invoices i
               JOIN jobs j ON j.id = i.job_id
               JOIN billing_addresses b ON b.user_id = j.created_by
                SET i.bill_name = b.customer_name, i.bill_phone = b.phone, i.bill_email = b.email,
                    i.bill_postal = b.postal_address, i.bill_physical = b.physical_address,
                    i.updated_at = i.updated_at'
        );
    }

    public function down()
    {
        $this->forge->dropColumn('invoices', ['bill_name', 'bill_phone', 'bill_email', 'bill_postal', 'bill_physical']);
    }
}
