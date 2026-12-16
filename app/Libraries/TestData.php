<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Finds and deletes test data: every job of the customer accounts marked users.is_test, with
 * its pieces, cutting plan, accessories, quotations, invoices and payments. Stock taken by
 * confirmed test orders goes back.
 *
 * Never touched: real customers, staff, settings, boards, edging, accessories, and test jobs
 * paid with real (live) M-Pesa money.
 */
class TestData
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /** Test customers' jobs. 'live_payments' > 0 means real money: the job is kept. */
    public function jobs(): array
    {
        return $this->db->query(
            "SELECT j.id, j.name, j.ref_number, j.status, u.username,
                    (SELECT COUNT(*) FROM projects p WHERE p.job_id = j.id) AS pieces,
                    (SELECT COUNT(*) FROM invoices i WHERE i.job_id = j.id) AS invoices,
                    (SELECT COALESCE(SUM(i.amount_paid), 0) FROM invoices i WHERE i.job_id = j.id) AS paid,
                    (SELECT COUNT(*) FROM mpesa_payments m JOIN invoices i ON i.id = m.invoice_id
                      WHERE i.job_id = j.id AND m.status = 'completed' AND m.transaction_type <> 'STK_PUSH_TEST') AS live_payments
             FROM jobs j JOIN users u ON u.id = j.created_by
             WHERE u.is_test = 1 ORDER BY j.id"
        )->getResultArray();
    }

    /** Test accounts. A staff account is never one, even if it is marked. */
    public function accounts(): array
    {
        return $this->db->query(
            'SELECT u.id, u.username, u.email FROM users u LEFT JOIN roles r ON r.id = u.role_id
             WHERE u.is_test = 1 AND COALESCE(r.is_staff, 0) = 0 ORDER BY u.id'
        )->getResultArray();
    }

    /**
     * Delete the test jobs and, with $accounts, the test accounts that have no job left.
     * All or nothing: an error leaves everything as it was.
     *
     * @return array{jobs: int, kept: int, accounts: int}
     */
    public function delete(bool $accounts = false): array
    {
        $db    = $this->db;
        $stock = new StockRoom($db);
        $done  = ['jobs' => 0, 'kept' => 0, 'accounts' => 0];
        $ids   = [];

        $db->transException(true)->transStart();
        $db->query('SELECT j.id FROM jobs j JOIN users u ON u.id = j.created_by WHERE u.is_test = 1 FOR UPDATE');
        foreach ($this->jobs() as $job) {
            if ((int) $job['live_payments'] > 0) {
                $done['kept']++;
                continue;
            }
            $id = (int) $job['id'];
            $stock->giveBack($id, 'Test order #' . $job['ref_number'] . ' ' . $job['name'] . ' deleted');

            $invoices = array_column($db->table('invoices')->select('id')->where('job_id', $id)->get()->getResultArray(), 'id');
            if ($invoices) {
                $db->table('mpesa_payments')->whereIn('invoice_id', $invoices)->delete();
                $db->table('invoice_payments')->whereIn('invoice_id', $invoices)->delete();
            }
            foreach (['invoices', 'quotations', 'commissions', 'pesapal_transactions'] as $table) {
                $db->table($table)->where('job_id', $id)->delete();
            }
            $db->table('jobs')->where('id', $id)->delete(); // pieces, cutting plan and accessories go with it
            $ids[] = $id;
            $done['jobs']++;
        }

        foreach ($accounts ? $this->accounts() : [] as $user) {
            if ($db->table('jobs')->where('created_by', $user['id'])->countAllResults() > 0) {
                continue;
            }
            $db->table('password_resets')->where('email', $user['email'])->delete();
            $db->table('users')->where('id', $user['id'])->delete();
            $done['accounts']++;
        }
        $db->transComplete();

        // Old layout pictures, only once the deletion is saved.
        foreach ($ids as $id) {
            $folder = FCPATH . 'assets/optimizations/' . $id;
            if (is_dir($folder)) {
                helper('filesystem');
                delete_files($folder, true);
                @rmdir($folder);
            }
        }

        return $done;
    }
}
