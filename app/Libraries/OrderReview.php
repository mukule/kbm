<?php

namespace App\Libraries;

use App\Models\JobModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Staff review of a paid order: confirm it (its sheets and edging are taken from stock
 * and production may start), put it on hold, or reject it, with a reason.
 *
 * What an order needs is what the customer was charged for:
 *  - sheets: one optimize_boards row per sheet in the cutting plan (the whole sheet is
 *    the customer's, offcuts included), counted per board;
 *  - edging: the metres on the job's optimizations rows, per edging material;
 *  - accessories: the quantities on the job.
 */
class OrderReview
{
    /** Job statuses staff can review: placed and awaiting review, or on hold. */
    public const REVIEWABLE = ['ordered', 'on_hold'];

    /** Every status an order can have once a payment has placed it. */
    public const PLACED = ['ordered', 'on_hold', 'rejected', 'confirmed'];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Sheets, edging and accessories the job needs, with what is in stock now.
     *
     * @return array{sheets: list<array>, edging: list<array>, accessories: list<array>, short: bool}
     */
    public function requirements(int $jobId): array
    {
        $sheets = $this->db->query(
            "SELECT s.id, s.name, s.code, s.stock, COUNT(ob.id) AS needed
             FROM optimize_boards ob JOIN sheets s ON s.id = ob.board_id
             WHERE ob.job_id = ?
             GROUP BY s.id, s.name, s.code, s.stock
             ORDER BY s.name",
            [$jobId]
        )->getResultArray();

        $edging = $this->db->query(
            "SELECT e.id, e.name, e.stock, ROUND(SUM(o.total_edging_length), 2) AS needed
             FROM optimizations o JOIN edging e ON e.id = o.edging_id
             WHERE o.job_id = ? AND o.total_edging_length > 0
             GROUP BY e.id, e.name, e.stock
             ORDER BY e.name",
            [$jobId]
        )->getResultArray();

        $accessories = $this->db->query(
            'SELECT a.id, a.name, a.stock, ja.quantity AS needed
             FROM job_accessories ja JOIN accessories a ON a.id = ja.accessory_id
             WHERE ja.job_id = ? ORDER BY a.name',
            [$jobId]
        )->getResultArray();

        $short = false;
        foreach ([&$sheets, &$edging, &$accessories] as &$list) {
            foreach ($list as &$item) {
                $item['needed'] = (float) $item['needed'];
                $item['stock']  = (float) $item['stock'];
                $item['after']  = round($item['stock'] - $item['needed'], 2);
                $item['short']  = $item['after'] < 0;
                $short = $short || $item['short'];
            }
            unset($item);
        }
        unset($list);

        return ['sheets' => $sheets, 'edging' => $edging, 'accessories' => $accessories, 'short' => $short];
    }

    /**
     * Confirm a paid order: take its sheets, edging and accessories from stock, record each change,
     * and mark the job confirmed. All or nothing; refused if anything is short.
     *
     * @return array{ok: bool, error?: string, needs?: array}
     */
    public function confirm(int $jobId, int $userId): array
    {
        $db = $this->db;
        $db->transStart();

        $job = $db->query('SELECT * FROM jobs WHERE id = ? FOR UPDATE', [$jobId])->getRowArray();
        if (! $job || ! in_array($job['status'], self::REVIEWABLE, true)) {
            $db->transComplete();

            return ['ok' => false, 'error' => $job && $job['status'] === 'confirmed'
                ? 'This order is already confirmed.'
                : 'Only a paid order that has not been confirmed yet can be confirmed.'];
        }

        if (! $this->isPaid($jobId)) {
            $db->transComplete();

            return ['ok' => false, 'error' => 'This order has no payment yet, so it cannot be confirmed.'];
        }

        // Lock the stock rows first, then read them: no one else can take the same stock meanwhile.
        $db->query('SELECT id FROM sheets WHERE id IN (SELECT board_id FROM optimize_boards WHERE job_id = ?) FOR UPDATE', [$jobId]);
        $db->query('SELECT id FROM edging WHERE id IN (SELECT edging_id FROM optimizations WHERE job_id = ?) FOR UPDATE', [$jobId]);
        $db->query('SELECT id FROM accessories WHERE id IN (SELECT accessory_id FROM job_accessories WHERE job_id = ?) FOR UPDATE', [$jobId]);
        $needs = $this->requirements($jobId);
        if ($needs['short']) {
            $db->transComplete();

            return ['ok' => false, 'error' => 'Not enough stock to confirm this order. Update the stock or put the order on hold.', 'needs' => $needs];
        }

        $now = date('Y-m-d H:i:s');
        $reason = 'Order ' . ($job['ref_number'] ? '#' . $job['ref_number'] . ' ' : '') . $job['name'] . ' confirmed';
        foreach (['sheet' => ['sheets', $needs['sheets']], 'edging' => ['edging', $needs['edging']], 'accessory' => ['accessories', $needs['accessories']]] as $type => [$table, $items]) {
            foreach ($items as $item) {
                if ($item['needed'] <= 0) {
                    continue;
                }
                $db->query("UPDATE `$table` SET stock = stock - ? WHERE id = ?", [$item['needed'], $item['id']]);
                $db->table('stock_movements')->insert([
                    'job_id'        => $jobId,
                    'item_type'     => $type,
                    'item_id'       => (int) $item['id'],
                    'quantity'      => -$item['needed'],
                    'balance_after' => $item['after'],
                    'reason'        => mb_substr($reason, 0, 255),
                    'created_by'    => $userId ?: null,
                    'created_at'    => $now,
                ]);
            }
        }

        $db->table('jobs')->where('id', $jobId)->update([
            'status'       => 'confirmed',
            'confirmed_at' => $now,
            'confirmed_by' => $userId ?: null,
            'updated_at'   => $now,
        ]);

        $db->transComplete();
        if (! $db->transStatus()) {
            log_message('error', 'Confirming order {job} failed; nothing was changed.', ['job' => $jobId]);

            return ['ok' => false, 'error' => 'Could not confirm the order. Nothing was changed; please try again.'];
        }

        return ['ok' => true];
    }

    /**
     * Put a placed order on hold (no stock is taken). The reason is shown to the customer.
     *
     * @return array{ok: bool, error?: string}
     */
    public function hold(int $jobId, int $userId, string $reason): array
    {
        return $this->setAside($jobId, $userId, $reason, 'on_hold', ['ordered'], 'putting the order on hold');
    }

    /**
     * Reject a placed or held order: it will not be made, and no stock is taken. The reason is
     * shown to the customer; any refund is done by finance outside the system.
     *
     * @return array{ok: bool, error?: string}
     */
    public function reject(int $jobId, int $userId, string $reason): array
    {
        return $this->setAside($jobId, $userId, $reason, 'rejected', self::REVIEWABLE, 'rejecting the order');
    }

    /** Undo a rejection: the order waits for confirmation again. @return array{ok: bool, error?: string} */
    public function reopen(int $jobId): array
    {
        $this->db->table('jobs')->where(['id' => $jobId, 'status' => 'rejected'])->update(['status' => 'ordered', 'updated_at' => date('Y-m-d H:i:s')]);

        return $this->db->affectedRows() > 0 ? ['ok' => true] : ['ok' => false, 'error' => 'Only a rejected order can be reopened.'];
    }

    private function setAside(int $jobId, int $userId, string $reason, string $to, array $from, string $doing): array
    {
        $reason = trim(preg_replace('/\s+/', ' ', $reason));
        if ($reason === '') {
            return ['ok' => false, 'error' => "Give a reason for $doing."];
        }
        // Customers read it followed by another sentence.
        $reason = mb_substr($reason, 0, 499);
        $reason .= preg_match('/[.!?]$/', $reason) ? '' : '.';

        $db = $this->db;
        $db->transStart();
        $job = $db->query('SELECT status FROM jobs WHERE id = ? FOR UPDATE', [$jobId])->getRowArray();
        if (! $job || ! in_array($job['status'], $from, true)) {
            $db->transComplete();

            return ['ok' => false, 'error' => $job && $job['status'] !== 'confirmed' && in_array($job['status'], self::PLACED, true)
                ? 'This order is already ' . strtolower(self::label($job['status'])) . '.'
                : 'Only a placed order that has not been confirmed can be held or rejected.'];
        }

        $now = date('Y-m-d H:i:s');
        $db->table('jobs')->where('id', $jobId)->update([
            'status'      => $to,
            'held_at'     => $now,
            'held_by'     => $userId ?: null,
            'hold_reason' => $reason,
            'updated_at'  => $now,
        ]);
        $db->transComplete();

        return $db->transStatus() ? ['ok' => true] : ['ok' => false, 'error' => 'Could not update the order. Please try again.'];
    }

    /** Stock taken by the job's current confirmation, with item names (not by earlier ones since returned). */
    public function movements(int $jobId): array
    {
        return $this->db->query(
            "SELECT m.*, COALESCE(s.name, e.name, a.name) AS item_name, u.username
             FROM stock_movements m
             JOIN jobs j ON j.id = m.job_id AND m.created_at >= j.confirmed_at
             LEFT JOIN sheets s ON m.item_type = 'sheet' AND s.id = m.item_id
             LEFT JOIN edging e ON m.item_type = 'edging' AND e.id = m.item_id
             LEFT JOIN accessories a ON m.item_type = 'accessory' AND a.id = m.item_id
             LEFT JOIN users u ON u.id = m.created_by
             WHERE m.job_id = ? AND m.quantity < 0 ORDER BY m.item_type DESC, item_name",
            [$jobId]
        )->getResultArray();
    }

    private function isPaid(int $jobId): bool
    {
        return $this->db->table('invoices')
            ->where('job_id', $jobId)
            ->whereIn('status', ['partially_paid', 'paid'])
            ->countAllResults() > 0;
    }

    /** Staff label for a placed order's review state. */
    public static function label(string $status): string
    {
        return ['ordered' => 'Awaiting confirmation', 'on_hold' => 'On hold', 'rejected' => 'Rejected', 'confirmed' => 'Confirmed'][$status] ?? ucfirst($status);
    }
}
