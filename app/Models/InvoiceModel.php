<?php

namespace App\Models;

use CodeIgniter\Model;

class InvoiceModel extends Model
{
    /** How finance can record a payment by hand. */
    public const MANUAL_METHODS = ['Cash', 'Bank transfer', 'Cheque', 'M-Pesa paybill'];

    protected $table = 'invoices';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;

    protected $returnType = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'job_id',
        'invoice_number',
        'verify_token',
        'total_amount',
        'amount_paid',
        'balance_due',
        'status',
        'due_date',
        'board_cost',
        'cutting_cost',
        'edging_cost',
        'accessory_cost',
        'grand_total',
        'bill_name',
        'bill_phone',
        'bill_email',
        'bill_postal',
        'bill_physical',
    ];

    /** Invoice columns holding a copy of a billing_addresses row. */
    public static function billingSnapshot(array $billing): array
    {
        return [
            'bill_name'     => $billing['customer_name'] ?? null,
            'bill_phone'    => $billing['phone'] ?? null,
            'bill_email'    => $billing['email'] ?? null,
            'bill_postal'   => $billing['postal_address'] ?? null,
            'bill_physical' => $billing['physical_address'] ?? null,
        ];
    }

    /**
     * "Bill To" for an invoice: its own copy of the billing details; for an old invoice
     * without one, the customer's account details ($info from reportInfo).
     *
     * @return array{name: string, phone: string, email: string, address: string, fromInvoice: bool}
     */
    public static function billTo(array $invoice, array $info): array
    {
        $has = trim((string) ($invoice['bill_name'] ?? '')) !== '';

        return [
            'name'        => $has ? (string) $invoice['bill_name'] : (string) ($info['client'] ?? ''),
            'phone'       => $has ? (string) $invoice['bill_phone'] : (string) ($info['phone'] ?? ''),
            'email'       => $has ? (string) $invoice['bill_email'] : (string) ($info['email'] ?? ''),
            'address'     => $has ? trim(implode(', ', array_filter([(string) $invoice['bill_physical'], (string) $invoice['bill_postal']]))) : '',
            'fromInvoice' => $has,
        ];
    }

    /** The invoice carries complete billing details (needed before it can be paid). */
    public static function hasBilling(array $invoice): bool
    {
        foreach (['bill_name', 'bill_phone', 'bill_email', 'bill_postal', 'bill_physical'] as $f) {
            if (trim((string) ($invoice[$f] ?? '')) === '') {
                return false;
            }
        }

        return true;
    }

    /** An issued invoice's billing copy may still be corrected only while nothing has been paid on it. */
    public static function billingEditable(array $invoice): bool
    {
        return $invoice['status'] === 'unpaid' && (float) $invoice['amount_paid'] <= 0;
    }

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    
    protected $beforeInsert = ['generateInvoiceNumber'];

    protected function generateInvoiceNumber(array $data)
    {
        if (empty($data['data']['invoice_number'])) {
            $data['data']['invoice_number'] = $this->createUniqueInvoiceNumber();
        }
        if (empty($data['data']['verify_token'])) {
            $data['data']['verify_token'] = bin2hex(random_bytes(16)); // 128-bit key behind the invoice's QR code
        }

        return $data;
    }

    private function createUniqueInvoiceNumber(): string
    {
        do {
            $number = 'INV-' . str_pad(random_int(1, 999999), 6, '0', STR_PAD_LEFT);
        } while ($this->where('invoice_number', $number)->first());

        return $number;
    }

    /**
     * Adds a payment to an invoice. The first payment (deposit or full) places the order:
     * the job becomes 'ordered' and waits for staff to confirm it.
     */
    public function updateAmountPaid(int $invoiceId, float $amount)
    {
        // Two payments at the same moment must wait for each other, or one would be lost.
        $this->db->transStart();
        $ok = $this->addPaid($invoiceId, $amount);
        $this->db->transComplete();

        return $ok && $this->db->transStatus();
    }

    /**
     * Cash or bank payment entered by finance: credits the invoice and keeps who, when and how.
     * $seenPaid is the paid amount on the screen: if it has changed since (a double click, or
     * someone else recording it), nothing is saved. Returns an error message, or null.
     */
    public function recordManualPayment(int $invoiceId, float $amount, string $seenPaid, string $method, string $reference, int $userId): ?string
    {
        $db = $this->db;
        $db->transStart();
        $invoice = $db->query('SELECT total_amount, amount_paid, status FROM invoices WHERE id = ? FOR UPDATE', [$invoiceId])->getRowArray();
        $error   = null;
        if (! $invoice || $invoice['status'] === 'cancelled') {
            $error = 'This invoice was cancelled, so no payment can be recorded on it.';
        } elseif (! is_numeric($seenPaid) || abs((float) $seenPaid - (float) $invoice['amount_paid']) > 0.004) {
            $error = 'Not recorded: another payment was saved on this invoice in the meantime. Check the payments below first.';
        } else {
            $balance = round((float) $invoice['total_amount'] - (float) $invoice['amount_paid'], 2);
            if ($amount > $balance) {
                $error = 'That is more than the balance of KSh ' . number_format($balance, 2) . '.';
            }
        }
        if ($error === null) {
            $db->table('invoice_payments')->insert([
                'invoice_id'  => $invoiceId,
                'amount'      => $amount,
                'method'      => $method,
                'reference'   => $reference !== '' ? $reference : null,
                'recorded_by' => $userId ?: null,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            $this->updateAmountPaid($invoiceId, $amount);
        }
        $db->transComplete();

        return $error ?? ($db->transStatus() ? null : 'Could not record the payment. Nothing was changed; please try again.');
    }

    /** Payments received on an invoice, newest first: [created_at, amount, method, reference, by]. */
    public function payments(int $invoiceId): array
    {
        return $this->db->query(
            "SELECT p.created_at, p.amount, p.method, p.reference, u.username AS `by`
               FROM invoice_payments p LEFT JOIN users u ON u.id = p.recorded_by WHERE p.invoice_id = ?
             UNION ALL
             SELECT COALESCE(m.payment_time, m.created_at), m.amount, IF(m.transaction_type = 'STK_PUSH_TEST', 'M-Pesa test', 'M-Pesa'), m.transaction_id, NULL
               FROM mpesa_payments m WHERE m.invoice_id = ? AND m.status = 'completed'
             ORDER BY created_at DESC",
            [$invoiceId, $invoiceId]
        )->getResultArray();
    }

    private function addPaid(int $invoiceId, float $amount): bool
    {
        $invoice = $this->db->query('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$invoiceId])->getRowArray();

        if (!$invoice) {
            throw new \Exception("Invoice not found");
        }

        if ($invoice['status'] === 'cancelled') {
            // Money arrived for an invoice that was replaced: keep it on record, never revive the invoice.
            log_message('critical', 'Payment of {amount} received on CANCELLED invoice {inv} (job {job}). Refund it or move it to the job\'s current invoice.',
                ['amount' => $amount, 'inv' => $invoice['invoice_number'], 'job' => $invoice['job_id']]);

            return $this->update($invoiceId, ['amount_paid' => (float) $invoice['amount_paid'] + $amount]);
        }

        $newPaid = $invoice['amount_paid'] + $amount;
        $newStatus = 'unpaid';

        if ($newPaid >= $invoice['total_amount']) {
            $newPaid = $invoice['total_amount'];
            $newStatus = 'paid';
        } elseif ($newPaid > 0) {
            $newStatus = 'partially_paid';
        }

        $ok = $this->update($invoiceId, [
            'amount_paid' => $newPaid,
            'status'      => $newStatus
        ]);

        // The first payment places the order; staff then confirm it (OrderReview).
        // Later payments only change the invoice: a placed, held or confirmed order keeps its status.
        if ($ok && $newStatus !== 'unpaid') {
            $jobs = new JobModel();
            $job  = $jobs->find((int) $invoice['job_id']);
            if ($job && in_array($job['status'], ['draft', 'optimized', 'awaiting_payment'], true)) {
                $jobs->updateJobStatus((int) $invoice['job_id'], 'ordered');
            }
        }

        return $ok;
    }



    /** The job's current invoice (cancelled ones are history). */
    public function getInvoiceByJob(int $jobId)
    {
        return $this->where('job_id', $jobId)->where('status !=', 'cancelled')->orderBy('id', 'ASC')->first();
    }

    /** Invoice behind a QR code, or null. Only well-formed tokens are looked up. */
    public function findByToken(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }

        return $this->where('verify_token', $token)->first();
    }

    /** Status as customers read it. */
    public static function statusLabel(?string $status): string
    {
        return ['paid' => 'Paid', 'partially_paid' => 'Part paid', 'cancelled' => 'Cancelled'][$status ?? ''] ?? 'Unpaid';
    }
}
