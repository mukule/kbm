<?php

namespace App\Database\Seeds;

use App\Libraries\StockRoom;
use App\Models\ColorsModel;
use App\Models\EdgingModel;
use App\Models\BoardTypeModel;
use App\Models\SheetsModel;
use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * Sample jobs of the test customers, each with its boards, edging, pieces and cutting plan:
 *   maggie     1056 pieces, 127 sheets, checked out with an UNPAID invoice
 *   cyber      a salesperson's job for a client, checked out with an UNPAID invoice
 *   quickmart  a salesperson's job with accessories, ready to check out
 *
 *   php spark db:seed TestDataSeeder     (customers and these jobs)
 *
 * The data is in data/<job>.json. Pieces there are:
 *   [label, board code, length, width, qty, edged sides L1 L2 W1 W2, edging,
 *    cut length, cut width, edging metres, edging price, note]
 * and sheets: [board code, sheet number, waste %, pieces on it].
 *
 * Safe to re-run: a job that exists is left alone, and a board or edging already in the
 * system is used as it is (one of the same name in another size is left alone, and the
 * sample's board is added with its size in the name). Each job is added completely or not at all.
 */
class SampleProjectSeeder extends Seeder
{
    private const JOBS = ['maggie', 'cyber', 'quickmart'];

    private string $now;

    public function run()
    {
        $this->now = date('Y-m-d H:i:s');
        foreach (self::JOBS as $file) {
            $this->addJob(json_decode((string) file_get_contents(__DIR__ . "/data/{$file}.json"), true, 512, JSON_THROW_ON_ERROR));
        }
    }

    private function addJob(array $data): void
    {
        $db   = $this->db;
        $name = $data['job']['name'];

        if ($db->table('jobs')->where('ref_number', $data['job']['ref_number'])->orWhere('slug', $data['job']['slug'])->countAllResults() > 0) {
            echo "  sample  : the job \"{$name}\" already exists, left as it is\n";

            return;
        }
        $customer = $db->table('users')->where('username', $data['customer'])->get()->getRowArray();
        if (! $customer) {
            throw new RuntimeException("Customer {$data['customer']} not found. Run TestDataSeeder instead.");
        }
        if ((int) $customer['is_test'] !== 1) {
            echo "  sample  : {$data['customer']} is not a test account, so \"{$name}\" was not added\n";

            return;
        }

        $db->transException(true)->transStart();

        $boards = $this->boards($data['boards']);
        $edging = $this->edging($data['edging']);
        $jobId  = $this->job($data, (int) $customer['id'], $boards, $edging);
        $this->accessories($data['accessories'] ?? [], $jobId);
        if (isset($data['invoice'])) {
            $this->invoice($data['invoice'], $jobId, (int) $customer['id']);
        }

        $db->transComplete();

        echo "  sample  : \"{$name}\" (ref {$data['job']['ref_number']}) for {$data['customer']}: "
            . array_sum(array_column($data['pieces'], 4)) . ' pieces, ' . count($data['sheets']) . ' sheets'
            . (isset($data['invoice']) ? ", invoice {$data['invoice']['invoice_number']} unpaid, KSh " . number_format((float) $data['invoice']['total_amount'], 2) : ', not checked out yet') . "\n";
    }

    private function invoice(array $invoice, int $jobId, int $customerId): void
    {
        $billing = $this->db->table('billing_addresses')->where('user_id', $customerId)->get()->getRowArray();

        $this->db->table('invoices')->insert($invoice + [
            'job_id'        => $jobId,
            'verify_token'  => bin2hex(random_bytes(16)),
            'amount_paid'   => 0,
            'balance_due'   => $invoice['total_amount'],
            'status'        => 'unpaid',
            'bill_name'     => $billing['customer_name'] ?? null,
            'bill_phone'    => $billing['phone'] ?? null,
            'bill_email'    => $billing['email'] ?? null,
            'bill_postal'   => $billing['postal_address'] ?? null,
            'bill_physical' => $billing['physical_address'] ?? null,
            'created_at'    => $this->now,
            'updated_at'    => $this->now,
        ]);
    }

    /** name => quantity; one no longer in the catalogue is left out. */
    private function accessories(array $accessories, int $jobId): void
    {
        foreach ($accessories as $name => $quantity) {
            $item = $this->db->table('accessories')->where('name', $name)->get()->getRowArray();
            if ($item) {
                $this->db->table('job_accessories')->insert(['job_id' => $jobId, 'accessory_id' => $item['id'], 'quantity' => $quantity]);
            } else {
                echo "  sample  : accessory \"{$name}\" not found, left out (run AccessorySeeder first)\n";
            }
        }
    }

    /** @return array<string, array> board code in the data file => sheets row with type and colour names */
    private function boards(array $boards): array
    {
        $sheets = model(SheetsModel::class);
        $types  = model(BoardTypeModel::class);
        $found  = [];

        foreach ($boards as $code => $b) {
            $same = static fn (?array $r): bool => $r && (float) $r['length'] === (float) $b['length'] && (float) $r['width'] === (float) $b['width'];
            $row  = $sheets->where('name', $b['name'])->first();
            if ($row && ! $same($row)) {
                // The cutting plan needs this exact size: leave the other board alone and use one of its own.
                $b['name'] .= " {$b['length']} x {$b['width']}";
                $row = $sheets->where('name', $b['name'])->first();
            }
            if ($row) {
                if (! $same($row)) {
                    throw new RuntimeException("Board {$b['name']} already exists in another size, so the sample's cutting plan does not fit it. Nothing was added.");
                }
                $id = (int) $row['id'];
            } else {
                $type   = $types->where('name', $b['type'])->first();
                $typeId = $type ? (int) $type['id'] : (int) $types->insert(['name' => $b['type'], 'description' => '']);
                $taken  = $sheets->where('code', $code)->countAllResults() > 0;
                $id     = (int) $sheets->insert([
                    'name'            => $b['name'],
                    'code'            => $taken ? '' : $code, // empty = the model makes a free one
                    'board_type_id'   => $typeId,
                    'color_id'        => $this->colour($b['color']),
                    'length'          => $b['length'],
                    'width'           => $b['width'],
                    'height'          => $b['height'],
                    'grain_direction' => $b['grain_direction'],
                    'stock'           => $b['stock'],
                    'buying_price'    => $b['buying_price'],
                    'selling_price'   => $b['selling_price'],
                    'discount'        => $b['discount'],
                ]);
                (new StockRoom($this->db))->logOpening('sheet', $id, (float) $b['stock'], 0);
            }

            $found[$code] = $this->db->query(
                "SELECT s.id, s.length, s.width, s.board_type_id, CONCAT(t.name, ' ', s.name) AS board_name, CONCAT(ct.name, ' ', c.name) AS color_name
                 FROM sheets s JOIN board_types t ON t.id = s.board_type_id
                 JOIN colors c ON c.id = s.color_id JOIN color_types ct ON ct.id = c.color_type_id WHERE s.id = ?",
                [$id]
            )->getRowArray();
            if (! $found[$code]) {
                throw new RuntimeException("Board {$b['name']} has no board type or colour. Nothing was added.");
            }
        }
        echo '  boards  : ' . count($found) . " ready\n";

        return $found;
    }

    private function colour(string $name): int
    {
        $colours = model(ColorsModel::class);
        $row     = $colours->where('name', $name)->first();
        if ($row) {
            return (int) $row['id'];
        }

        [$typeName, $hex] = [
            'White'          => ['Solid', '#FFFFFF'],
            'Dunblane Grey'  => ['Solid', '#8A8D8F'],
            'Harvard Cherry' => ['Wood grain', '#8B3A2B'],
        ][$name];
        $type = $this->db->table('color_types')->where('name', $typeName)->get()->getRowArray();
        if (! $type) {
            $this->db->table('color_types')->insert(['name' => $typeName, 'slug' => url_title($typeName, '-', true)]);
            $type = ['id' => $this->db->insertID()];
        }

        return (int) $colours->insert(['name' => $name, 'color_type_id' => (int) $type['id'], 'color_code' => $hex]);
    }

    /** @return array<string, int> edging name => id */
    private function edging(array $edging): array
    {
        $model = model(EdgingModel::class);
        $ids   = [];
        foreach ($edging as $name => $e) {
            $row = $model->where('name', $name)->first();
            if ($row) {
                $ids[$name] = (int) $row['id'];
                continue;
            }
            $ids[$name] = (int) $model->insert(['name' => $name] + $e);
            (new StockRoom($this->db))->logOpening('edging', $ids[$name], (float) $e['stock'], 0);
        }
        echo '  edging  : ' . count($ids) . " ready\n";

        return $ids;
    }

    /** The job, its pieces, and the cutting plan made from them. */
    private function job(array $data, int $customerId, array $boards, array $edging): int
    {
        $db    = $this->db;
        $times = ['created_at' => $this->now, 'updated_at' => $this->now];

        $sales = isset($data['sales']) ? $db->table('users')->where('username', $data['sales'])->get()->getRowArray() : null;
        $db->table('jobs')->insert($data['job'] + $times + [
            'created_by' => $customerId,
            'sales_id'   => $sales['id'] ?? null,
            'status'     => isset($data['invoice']) ? 'awaiting_payment' : 'optimized',
        ]);
        $jobId = (int) $db->insertID();

        foreach ($data['pieces'] as [$label, $code, $length, $width, $qty, $sides, $edge, $cutLength, $cutWidth, $metres, $price, $note]) {
            $board  = $boards[$code];
            $edgeId = $edge === null ? null : $edging[$edge];
            $uuid   = $this->uuid();
            $piece  = $flags = [];
            foreach (['edging_length1', 'edging_length2', 'edging_width1', 'edging_width2'] as $i => $side) {
                $flags[$side] = (int) $sides[$i];
                $piece[$side] = $flags[$side] ? $edgeId : null;
            }

            $db->table('projects')->insert($piece + $times + [
                'uuid'          => $uuid,
                'slug'          => $uuid,
                'label'         => $label,
                'job_id'        => $jobId,
                'sheet_id'      => $board['id'],
                'board_type_id' => $board['board_type_id'],
                'sheet_length'  => $length,
                'sheet_width'   => $width,
                'quantity'      => $qty,
                'other_details' => $note,
                'created_by'    => $customerId,
            ]);

            $db->table('optimizations')->insert($flags + $times + [
                'project_id'          => $db->insertID(),
                'job_id'              => $jobId,
                'board_id'            => $board['id'],
                'created_by'          => $customerId,
                'board_name'          => $board['board_name'],
                'color_name'          => $board['color_name'],
                'length'              => $cutLength,
                'width'               => $cutWidth,
                'product_length'      => $length,
                'product_width'       => $width,
                'quantity'            => $qty,
                'board_price'         => $data['boards'][$code]['selling_price'],
                'board_discount'      => $data['boards'][$code]['discount'],
                'edging_id'           => $edgeId,
                'edging_price'        => $price,
                'edging_discount'     => 0,
                'total_edging_length' => $metres,
                'cutting_cost'        => $data['cutting_cost'],
                'blade_size'          => $data['blade_size'],
                'actual_length'       => $board['length'],
                'actual_width'        => $board['width'],
                'slug'                => $data['job']['slug'] . '-' . $uuid,
            ]);
        }

        $sheets = [];
        foreach ($data['sheets'] as [$code, $number, $waste, $pieces]) {
            $sheets[] = $times + ['job_id' => $jobId, 'board_id' => $boards[$code]['id'], 'board_url' => '', 'image_id' => $number, 'wastage' => $waste, 'pieces' => $pieces];
        }
        $db->table('optimize_boards')->insertBatch($sheets);

        return $jobId;
    }

    private function uuid(): string
    {
        $b    = random_bytes(16);
        $b[6] = chr(ord($b[6]) & 0x0F | 0x40);
        $b[8] = chr(ord($b[8]) & 0x3F | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }
}
