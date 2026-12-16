<?php

namespace App\Libraries;

use App\Models\JobModel;
use CodeIgniter\Database\BaseConnection;

/**
 * The accessories of a job. Until checkout they follow the catalogue (name, price, discount);
 * checkout copies those onto the job's rows (freeze), so the invoice never changes.
 */
class JobAccessories
{
    public const MAX_QUANTITY = 10000;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * The job's accessories, priced. 'sold' is false once the item was taken off sale
     * (only matters before checkout).
     *
     * @return list<array{id: int, name: string, category: string, unit: string, quantity: int, price: float, discount: float, discount_amount: float, total: float, sold: bool}>
     */
    public function lines(int $jobId): array
    {
        $rows = $this->db->query(
            'SELECT a.id, COALESCE(ja.name, a.name) AS name, a.category, COALESCE(ja.unit, a.unit) AS unit, ja.quantity,
                    COALESCE(ja.unit_price, a.selling_price) AS price, COALESCE(ja.discount, a.discount) AS discount,
                    (ja.unit_price IS NOT NULL OR a.active = 1) AS sold
             FROM job_accessories ja JOIN accessories a ON a.id = ja.accessory_id
             WHERE ja.job_id = ? ORDER BY a.category, a.name',
            [$jobId]
        )->getResultArray();

        return array_map(static function (array $r): array {
            $gross = round((float) $r['price'] * (int) $r['quantity'], 2);
            $less  = round($gross * (float) $r['discount'] / 100, 2);

            return [
                'id'              => (int) $r['id'],
                'name'            => $r['name'],
                'category'        => $r['category'],
                'unit'            => $r['unit'],
                'quantity'        => (int) $r['quantity'],
                'price'           => (float) $r['price'],
                'discount'        => (float) $r['discount'],
                'discount_amount' => $less,
                'total'           => round($gross - $less, 2),
                'sold'            => (bool) $r['sold'],
            ];
        }, $rows);
    }

    /** What can be chosen for a job: everything on sale, plus what it already has. 'chosen' = quantity on the job. */
    public function choices(int $jobId): array
    {
        return $this->db->query(
            'SELECT a.*, COALESCE(ja.quantity, 0) AS chosen
             FROM accessories a LEFT JOIN job_accessories ja ON ja.accessory_id = a.id AND ja.job_id = ?
             WHERE a.active = 1 OR ja.id IS NOT NULL
             ORDER BY a.category, a.name',
            [$jobId]
        )->getResultArray();
    }

    /**
     * Set the job's accessories to exactly $quantities (accessory id => quantity); anything
     * missing or 0 is removed. All or nothing, and refused once the job is checked out.
     *
     * @return array{ok: bool, error?: string}
     */
    public function save(int $jobId, array $quantities): array
    {
        $db = $this->db;
        $db->transStart();
        // Checkout locks this row too, so a job can't change while its invoice is being made.
        $job    = $db->query('SELECT status FROM jobs WHERE id = ? FOR UPDATE', [$jobId])->getRowArray();
        $error  = null;
        $chosen = [];
        if (! $job) {
            $error = 'Job not found.';
        } elseif (JobModel::isLocked($job)) {
            $error = 'This job has been checked out, so its accessories can no longer be changed.';
        } else {
            $items = array_column($this->choices($jobId), null, 'id');
            foreach ($quantities as $id => $quantity) {
                $quantity = is_string($quantity) ? trim($quantity) : 'invalid';
                if ($quantity === '' || $quantity === '0') {
                    continue;
                }
                $error = $this->refusal($items[$id] ?? null, $quantity);
                if ($error !== null) {
                    break;
                }
                $chosen[] = ['job_id' => $jobId, 'accessory_id' => (int) $id, 'quantity' => (int) $quantity];
            }
        }

        if ($error === null) {
            $db->table('job_accessories')->where('job_id', $jobId)->delete();
            if ($chosen) {
                $db->table('job_accessories')->insertBatch($chosen);
            }
            $db->table('jobs')->where('id', $jobId)->update(['updated_at' => date('Y-m-d H:i:s')]);
        }
        $db->transComplete();
        if ($error === null && ! $db->transStatus()) {
            $error = 'Could not save the accessories. Nothing was changed; please try again.';
        }

        return $error === null ? ['ok' => true] : ['ok' => false, 'error' => $error];
    }

    /** Why this quantity can't be taken, or null. What is already on the job may stay; only taking more needs stock. */
    private function refusal(?array $item, string $quantity): ?string
    {
        if (! $item) {
            return 'One of the accessories is no longer sold. Reload the page and try again.';
        }
        if (! ctype_digit($quantity) || (int) $quantity > self::MAX_QUANTITY) {
            return $item['name'] . ': enter a whole number up to ' . number_format(self::MAX_QUANTITY) . '.';
        }
        if ((int) $quantity <= (int) $item['chosen']) {
            return null;
        }
        if (! $item['active']) {
            return $item['name'] . ' is no longer sold.';
        }
        if ((int) $quantity > (float) $item['stock']) {
            return (float) $item['stock'] > 0
                ? $item['name'] . ': only ' . number_format((float) $item['stock']) . ' in stock.'
                : $item['name'] . ' is out of stock.';
        }

        return null;
    }

    /** Checkout: copy the names and prices the invoice was made with onto the job's rows. */
    public function freeze(int $jobId, array $lines): void
    {
        foreach ($lines as $line) {
            $this->db->table('job_accessories')->where(['job_id' => $jobId, 'accessory_id' => $line['id']])->update([
                'name'       => $line['name'],
                'unit'       => $line['unit'],
                'unit_price' => $line['price'],
                'discount'   => $line['discount'],
            ]);
        }
    }

    /** "4 pairs" / "1 set". */
    public static function quantity(float $quantity, string $unit): string
    {
        return number_format($quantity) . ' ' . $unit . ($quantity == 1.0 ? '' : 's');
    }
}
