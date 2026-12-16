<?php

namespace App\Database\Seeds;

use App\Models\BoardTypeModel;
use App\Models\ColorsModel;
use App\Models\EdgingModel;
use App\Models\SheetsModel;
use CodeIgniter\Database\Seeder;

/**
 * Boards and edging used in the "MAGGIE" MaxCut cutting list (test job, 127 sheets).
 *
 *   php spark db:seed CuttingListMaterialsSeeder
 *
 * Sizes and grain follow the MaxCut "Job Layout-MAGGIE" report (the source of truth
 * for this test job). Safe to re-run:
 *  - Boards already in the system (matched by name) get that size and grain and
 *    their stock topped up to STOCK; price and other settings are kept.
 *  - Missing boards, edging, board types and colours are created.
 * Prices for new boards are typical Kenyan market values: adjust in admin.
 */
class CuttingListMaterialsSeeder extends Seeder
{
    /** Stock each board is topped up to (the MAGGIE job alone needs 127 sheets). */
    private const STOCK = 200;

    /** board type name => description */
    private const BOARD_TYPES = [
        'Particle board' => null,
        'MDF Boards'     => null,
        'Plywood'        => 'Plywood sheets (backs, drawer bottoms).',
        'Block Board'    => 'Block board (solid core).',
    ];

    /** colour name => [colour type, hex] */
    private const COLOURS = [
        'White'          => ['Solid', '#FFFFFF'],
        'Dunblane Grey'  => ['Solid', '#8A8D8F'],
        'Harvard Cherry' => ['Wood grain', '#8B3A2B'],
    ];

    /**
     * Boards from the cutting list. 'match' = existing board names that count as this
     * board (case-insensitive), so nothing is duplicated.
     */
    private const BOARDS = [
        [
            'name' => 'WHITE TIMSALES', 'match' => ['WHITE TIMSALES'],
            'type' => 'Particle board', 'colour' => 'White',
            'length' => 2430, 'width' => 1210, 'height' => 18, 'grain' => 'none',
            'buying_price' => 5200, 'selling_price' => 6200,
        ],
        [
            'name' => 'WHITE PLY 3MM', 'match' => ['WHITE PLY 3MM'],
            'type' => 'Plywood', 'colour' => 'White',
            'length' => 2430, 'width' => 1210, 'height' => 3, 'grain' => 'none',
            'buying_price' => 1500, 'selling_price' => 1900,
        ],
        [
            'name' => 'WHITE MDF 16MM', 'match' => ['WHITE MDF 16MM'],
            'type' => 'MDF Boards', 'colour' => 'White',
            'length' => 2730, 'width' => 1830, 'height' => 16, 'grain' => 'none',
            'buying_price' => 4300, 'selling_price' => 5200,
        ],
        [
            'name' => 'DUNBLANE GREY', 'match' => ['DUNBLANE GREY'],
            'type' => 'Particle board', 'colour' => 'Dunblane Grey',
            'length' => 2740, 'width' => 1820, 'height' => 18, 'grain' => 'none',
            'buying_price' => 7800, 'selling_price' => 9200,
        ],
        [
            'name' => 'BLOCK BOARD WHITE', 'match' => ['BLOCK BOARD WHITE'],
            'type' => 'Block Board', 'colour' => 'White',
            'length' => 2430, 'width' => 1210, 'height' => 18, 'grain' => 'none',
            'buying_price' => 5600, 'selling_price' => 6800,
        ],
        [
            'name' => 'HARVARD CHERRY', 'match' => ['HARVARD CHERRY', 'Harvard Cherry particle boards'],
            'type' => 'Particle board', 'colour' => 'Harvard Cherry',
            'length' => 2430, 'width' => 1210, 'height' => 18, 'grain' => 'length',
            'buying_price' => 5800, 'selling_price' => 6900,
        ],
    ];

    /** Edging from the cutting list: name => [thickness mm, rate per metre, discount %] */
    private const EDGING = [
        'WHITE TIMSALES 1MM' => [1, 35, 0],
        'DUNBLANE GREY'      => [1, 60, 0],
        'HARVARD CHERRY 1MM' => [1, 45, 0],
    ];

    public function run()
    {
        $boardTypes = model(BoardTypeModel::class);
        $colours    = model(ColorsModel::class);
        $sheets     = model(SheetsModel::class);
        $edging     = model(EdgingModel::class);

        // Board types
        $typeIds = [];
        foreach (self::BOARD_TYPES as $name => $description) {
            $row = $boardTypes->where('LOWER(name)', strtolower($name))->first();
            $typeIds[$name] = $row ? (int) $row['id'] : (int) $boardTypes->insert(['name' => $name, 'description' => $description]);
        }

        // Colour types + colours
        $colourIds = [];
        foreach (self::COLOURS as $name => [$typeName, $hex]) {
            $type = $this->db->table('color_types')->where('LOWER(name)', strtolower($typeName))->get()->getRowArray();
            if (!$type) {
                $this->db->table('color_types')->insert(['name' => $typeName, 'slug' => url_title($typeName, '-', true)]);
                $type = ['id' => $this->db->insertID()];
            }
            $row = $colours->where('LOWER(name)', strtolower($name))->first();
            $colourIds[$name] = $row ? (int) $row['id'] : (int) $colours->insert([
                'name' => $name, 'color_type_id' => (int) $type['id'], 'color_code' => $hex,
            ]);
        }

        // Boards
        foreach (self::BOARDS as $b) {
            $existing = $sheets->whereIn('LOWER(name)', array_map('strtolower', $b['match']))->first();

            if ($existing) {
                $sheets->builder()->where('id', $existing['id'])->update([
                    'length'          => $b['length'],
                    'width'           => $b['width'],
                    'grain_direction' => $b['grain'],
                    'grain'           => $b['grain'] === SheetsModel::GRAIN_NONE ? 0 : 1,
                    'stock'           => max((int) $existing['stock'], self::STOCK),
                ]);
                echo "  board updated : {$existing['name']} ({$b['length']} x {$b['width']}, grain {$b['grain']}, stock " . max((int) $existing['stock'], self::STOCK) . ")\n";
                continue;
            }

            $sheets->insert([
                'name'            => $b['name'],
                'board_type_id'   => $typeIds[$b['type']],
                'color_id'        => $colourIds[$b['colour']],
                'length'          => $b['length'],
                'width'           => $b['width'],
                'height'          => $b['height'],
                'grain_direction' => $b['grain'],
                'stock'           => self::STOCK,
                'buying_price'    => $b['buying_price'],
                'selling_price'   => $b['selling_price'],
                'discount'        => 0,
            ]);
            echo "  board added   : {$b['name']} ({$b['length']} x {$b['width']} x {$b['height']}mm, stock " . self::STOCK . ")\n";
        }

        // Edging
        foreach (self::EDGING as $name => [$thickness, $rate, $discount]) {
            if ($edging->where('LOWER(name)', strtolower($name))->first()) {
                echo "  edging kept   : {$name}\n";
                continue;
            }
            $edging->insert([
                'name'               => $name,
                'optimize_thickness' => $thickness,
                'display_thickness'  => $thickness,
                'rate'               => $rate,
                'discount'           => $discount,
            ]);
            echo "  edging added  : {$name} ({$thickness}mm, {$rate}/m)\n";
        }
    }
}
