<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Stock of boards (whole sheets), edging (metres) and accessories (whole units): receive a delivery, correct a
 * count, and read the history. Every change is written to stock_movements, as are the
 * items taken when an order is confirmed (OrderReview::confirm()).
 */
class StockRoom
{
    public const TABLES = ['sheet' => 'sheets', 'edging' => 'edging', 'accessory' => 'accessories'];

    /** Largest quantity accepted in one entry, to catch typing mistakes. */
    private const MAX = 100000;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /** All items of a type: stock, and what orders still waiting to be confirmed need. */
    public function items(string $type): array
    {
        $sql = match ($type) {
            'sheet' => "SELECT s.id, s.name, s.code, b.name AS board_type, s.stock, COALESCE(w.needed, 0) AS needed
               FROM sheets s
               LEFT JOIN board_types b ON b.id = s.board_type_id
               LEFT JOIN (SELECT ob.board_id AS item_id, COUNT(*) AS needed
                          FROM optimize_boards ob JOIN jobs j ON j.id = ob.job_id
                          WHERE j.status IN ? GROUP BY ob.board_id) w ON w.item_id = s.id
               ORDER BY s.name",
            'edging' => "SELECT e.id, e.name, e.stock, COALESCE(w.needed, 0) AS needed
               FROM edging e
               LEFT JOIN (SELECT o.edging_id AS item_id, ROUND(SUM(o.total_edging_length), 2) AS needed
                          FROM optimizations o JOIN jobs j ON j.id = o.job_id
                          WHERE j.status IN ? AND o.total_edging_length > 0 GROUP BY o.edging_id) w ON w.item_id = e.id
               ORDER BY e.name",
            'accessory' => "SELECT a.id, a.name, a.unit AS code, a.category AS board_type, a.stock, COALESCE(w.needed, 0) AS needed
               FROM accessories a
               LEFT JOIN (SELECT ja.accessory_id AS item_id, SUM(ja.quantity) AS needed
                          FROM job_accessories ja JOIN jobs j ON j.id = ja.job_id
                          WHERE j.status IN ? GROUP BY ja.accessory_id) w ON w.item_id = a.id
               ORDER BY a.name",
        };

        $items = $this->db->query($sql, [OrderReview::REVIEWABLE])->getResultArray();
        foreach ($items as &$item) {
            $item['stock']  = (float) $item['stock'];
            $item['needed'] = (float) $item['needed'];
            $item['short']  = max(0, round($item['needed'] - $item['stock'], 2));
        }

        return $items;
    }

    /**
     * Receive stock (adds $quantity) or correct a count (sets the stock to $quantity).
     * $seen is the stock the user had on screen: a count is refused if it has changed
     * since, so it can never undo what a confirmed order took in the meantime.
     *
     * @return array{ok: bool, error?: string, message?: string}
     */
    public function change(string $type, int $id, string $action, string $quantity, string $note, string $seen, int $userId): array
    {
        $note     = trim((string) preg_replace('/\s+/', ' ', $note));
        $quantity = trim($quantity);
        $counting = $action === 'count';

        if (! isset(self::TABLES[$type]) || ! in_array($action, ['receive', 'count'], true)) {
            return ['ok' => false, 'error' => 'Choose what to do with the stock.'];
        }
        if (! preg_match($type === 'edging' ? '/^\d{1,9}(\.\d{1,2})?$/' : '/^\d{1,9}$/', $quantity)) {
            return ['ok' => false, 'error' => $type === 'edging' ? 'Enter metres, 0 or more, with up to 2 decimals.' : 'Enter a whole number, 0 or more.'];
        }
        $quantity = (float) $quantity;
        if ($quantity > self::MAX) {
            return ['ok' => false, 'error' => 'That quantity is too large. Check it and try again.'];
        }
        if (! $counting && $quantity <= 0) {
            return ['ok' => false, 'error' => 'Enter how much was received.'];
        }
        if ($counting && $note === '') {
            return ['ok' => false, 'error' => 'Give a reason for correcting the count.'];
        }

        $table = self::TABLES[$type];
        $db    = $this->db;
        $db->transStart();
        $item = $db->query("SELECT id, name, stock FROM `$table` WHERE id = ? FOR UPDATE", [$id])->getRowArray();
        if (! $item) {
            $db->transComplete();

            return ['ok' => false, 'error' => 'That item no longer exists.'];
        }

        $before = (float) $item['stock'];
        if ($counting && (! is_numeric($seen) || abs($before - (float) $seen) > 0.004)) {
            $db->transComplete();

            return ['ok' => false, 'error' => 'The stock of ' . $item['name'] . ' changed while you were counting. It is now '
                . self::format($before, $type) . '; check your count and enter it again.'];
        }

        $after  = round($counting ? $quantity : $before + $quantity, 2);
        $change = round($after - $before, 2);
        if ($change == 0.0) {
            $db->transComplete();

            return ['ok' => true, 'message' => $item['name'] . ' already shows ' . self::format($after, $type) . '. Nothing changed.'];
        }

        $db->query("UPDATE `$table` SET stock = ? WHERE id = ?", [$after, $id]);
        $this->log($type, $id, $change, $after, ($counting ? 'Count corrected' : 'Received') . ($note !== '' ? ': ' . $note : ''), $userId);
        $db->transComplete();
        if (! $db->transStatus()) {
            return ['ok' => false, 'error' => 'Could not save the stock. Nothing was changed; please try again.'];
        }

        $done = $counting ? 'count corrected from ' . self::format($before, $type) : self::format($quantity, $type) . ' received';

        return ['ok' => true, 'message' => $item['name'] . ': ' . $done . '. In stock now: ' . self::format($after, $type) . '.'];
    }

    /** Record the stock a new item was created with. */
    public function logOpening(string $type, int $id, float $quantity, int $userId): void
    {
        if ($quantity > 0) {
            $this->log($type, $id, $quantity, $quantity, 'Opening stock', $userId);
        }
    }

    /** Newest movements first, optionally for one item. */
    public function history(?string $type = null, ?int $id = null, int $limit = 500): array
    {
        $query = $this->db->table('stock_movements m')
            ->select('m.*, COALESCE(s.name, e.name, a.name) AS item_name, u.username')
            ->join('sheets s', "m.item_type = 'sheet' AND s.id = m.item_id", 'left')
            ->join('edging e', "m.item_type = 'edging' AND e.id = m.item_id", 'left')
            ->join('accessories a', "m.item_type = 'accessory' AND a.id = m.item_id", 'left')
            ->join('users u', 'u.id = m.created_by', 'left');
        if ($type !== null && $id !== null) {
            $query->where(['m.item_type' => $type, 'm.item_id' => $id]);
        }

        return $query->orderBy('m.id', 'DESC')->limit($limit)->get()->getResultArray();
    }

    /** Put back whatever a job took from stock (its order is being deleted). */
    public function giveBack(int $jobId, string $reason, int $userId = 0): void
    {
        $taken = $this->db->query(
            'SELECT item_type, item_id, ROUND(-SUM(quantity), 2) AS quantity FROM stock_movements
             WHERE job_id = ? GROUP BY item_type, item_id HAVING quantity <> 0',
            [$jobId]
        )->getResultArray();

        foreach ($taken as $t) {
            $table = self::TABLES[$t['item_type']];
            $item  = $this->db->query("SELECT stock FROM `$table` WHERE id = ? FOR UPDATE", [$t['item_id']])->getRowArray();
            if ($item) { // an item deleted since has no stock to correct
                $after = round((float) $item['stock'] + (float) $t['quantity'], 2);
                $this->db->query("UPDATE `$table` SET stock = ? WHERE id = ?", [$after, $t['item_id']]);
                $this->log($t['item_type'], (int) $t['item_id'], (float) $t['quantity'], $after, $reason, $userId);
            }
        }
    }

    /** "12 boards" / "98.55 m" / "40" (accessories). */
    public static function format(float $quantity, string $type): string
    {
        return match ($type) {
            'sheet'  => number_format($quantity) . (abs($quantity) == 1.0 ? ' board' : ' boards'),
            'edging' => number_format($quantity, 2) . ' m',
            default  => number_format($quantity),
        };
    }

    private function log(string $type, int $id, float $change, float $after, string $reason, int $userId): void
    {
        $this->db->table('stock_movements')->insert([
            'job_id'        => null,
            'item_type'     => $type,
            'item_id'       => $id,
            'quantity'      => $change,
            'balance_after' => $after,
            'reason'        => mb_substr($reason, 0, 255),
            'created_by'    => $userId ?: null,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }
}
