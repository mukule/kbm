<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * An order is placed only when payment is confirmed.
 *
 *   jobs.status:     draft → optimized → awaiting_payment (checked out, invoice unpaid, locked)
 *                    → ordered (part paid, locked) → confirmed (paid in full, locked)
 *   invoices.status: + cancelled (an unpaid invoice replaced because the pieces changed)
 *
 * Existing jobs are moved by their invoice: paid → confirmed, part paid → ordered,
 * unpaid → awaiting_payment. Duplicate unpaid invoices for one job (an old bug) are
 * cancelled, keeping the first.
 */
class PaymentConfirmsOrder extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE jobs MODIFY status ENUM('draft','optimized','awaiting_payment','ordered','confirmed') NOT NULL DEFAULT 'draft'");
        $this->db->query("ALTER TABLE invoices MODIFY status ENUM('unpaid','partially_paid','paid','cancelled') DEFAULT 'unpaid'");

        // Duplicates: keep each job's first invoice, cancel later unpaid ones with nothing paid.
        $this->db->query("UPDATE invoices i JOIN (SELECT job_id, MIN(id) keep_id FROM invoices GROUP BY job_id) k ON k.job_id = i.job_id
                          SET i.status = 'cancelled' WHERE i.id <> k.keep_id AND i.status = 'unpaid' AND i.amount_paid = 0");

        $this->db->query("UPDATE jobs j JOIN invoices i ON i.job_id = j.id AND i.status <> 'cancelled'
                          SET j.status = CASE i.status WHEN 'paid' THEN 'confirmed' WHEN 'partially_paid' THEN 'ordered' ELSE 'awaiting_payment' END
                          WHERE j.status IN ('ordered', 'confirmed', 'awaiting_payment')");
    }

    public function down()
    {
        $this->db->query("UPDATE jobs SET status = 'ordered' WHERE status = 'awaiting_payment'");
        $this->db->query("UPDATE invoices SET status = 'unpaid' WHERE status = 'cancelled'");
        $this->db->query("ALTER TABLE jobs MODIFY status ENUM('draft','optimized','ordered','confirmed') NOT NULL DEFAULT 'draft'");
        $this->db->query("ALTER TABLE invoices MODIFY status ENUM('unpaid','partially_paid','paid') DEFAULT 'unpaid'");
    }
}
