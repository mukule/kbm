<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/** Record of board, edging and accessory price changes (table price_changes). */
class PriceHistory
{
    public const TABLES = ['sheet' => 'sheets', 'edging' => 'edging', 'accessory' => 'accessories'];

    /** Recorded columns of each item type => label. */
    public const FIELDS = [
        'sheet'  => ['selling_price' => 'Selling price', 'discount' => 'Discount'],
        'edging' => ['rate' => 'Rate per metre'],
        'accessory' => ['selling_price' => 'Selling price', 'discount' => 'Discount'],
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Run $save (which creates or updates the item and returns its id, or false) and record
     * what it changed, in one transaction: a price is never saved without its record.
     * The prices are read from the database before and after, so what is recorded is what was saved.
     *
     * @param int|null $id the item being edited, null when adding one
     */
    public function track(string $type, ?int $id, int $userId, callable $save): bool
    {
        $db = $this->db;
        $db->transStart();

        $before = $id === null ? null : $this->prices($type, $id, true);
        $result = $save();
        if ($result === false) {
            $db->transRollback();

            return false;
        }

        $id    = $id ?? (int) $result;
        $after = $this->prices($type, $id);
        foreach (array_keys(self::FIELDS[$type]) as $field) {
            $old = $before === null ? null : (float) $before[$field];
            $new = (float) $after[$field];
            if ($old === $new || ($old === null && $field === 'discount' && $new == 0.0)) {
                continue;
            }
            $db->table('price_changes')->insert([
                'item_type'  => $type,
                'item_id'    => $id,
                'item_name'  => $after['name'],
                'field'      => $field,
                'old_value'  => $old,
                'new_value'  => $new,
                'changed_by' => $userId ?: null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $db->transComplete();

        return $db->transStatus();
    }

    /** Newest changes first, optionally for one item. */
    public function changes(?string $type = null, ?int $id = null, int $limit = 500): array
    {
        $query = $this->db->table('price_changes p')
            ->select('p.*, u.username')
            ->join('users u', 'u.id = p.changed_by', 'left');
        if ($type !== null && $id !== null) {
            $query->where(['p.item_type' => $type, 'p.item_id' => $id]);
        }

        return $query->orderBy('p.id', 'DESC')->limit($limit)->get()->getResultArray();
    }

    /** "KSh 1,500.00", or "10%" for a discount. */
    public static function format(float $value, string $field): string
    {
        return $field === 'discount' ? rtrim(rtrim(number_format($value, 2), '0'), '.') . '%' : 'KSh ' . number_format($value, 2);
    }

    private function prices(string $type, int $id, bool $lock = false): array
    {
        $columns = implode(', ', array_keys(self::FIELDS[$type]));

        return $this->db->query(
            "SELECT name, $columns FROM " . self::TABLES[$type] . ' WHERE id = ?' . ($lock ? ' FOR UPDATE' : ''),
            [$id]
        )->getRowArray();
    }
}
