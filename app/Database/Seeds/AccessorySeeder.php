<?php

namespace App\Database\Seeds;

use App\Libraries\StockRoom;
use App\Models\AccessoryModel;
use CodeIgniter\Database\Seeder;

/**
 * Sample accessories. The prices and opening stock are ESTIMATES to start with, not KBM's
 * price list: check them under Material > Accessories and Stock > Accessories.
 *
 * Safe to re-run: an accessory whose name exists is left as it is.
 *
 *   php spark db:seed AccessorySeeder
 */
class AccessorySeeder extends Seeder
{
    /** category => [name, sold per, price in KSh, opening stock] */
    private const ITEMS = [
        'Hinges' => [
            ['Concealed hinge 35mm, full overlay', 'pair', 100, 200],
            ['Concealed hinge 35mm, half overlay', 'pair', 100, 100],
            ['Concealed hinge 35mm, inset', 'pair', 100, 100],
            ['Soft-close hinge 35mm, full overlay', 'pair', 250, 200],
            ['Butt hinge 3 inch, steel', 'pair', 120, 100],
            ['Piano hinge 1.8m', 'piece', 450, 20],
        ],
        'Handles' => [
            ['Bar handle 96mm, brushed steel', 'piece', 120, 150],
            ['Bar handle 128mm, brushed steel', 'piece', 150, 200],
            ['Bar handle 160mm, matt black', 'piece', 220, 150],
            ['Bow handle 128mm, chrome', 'piece', 180, 100],
            ['Profile (G) handle 3m, aluminium', 'piece', 1800, 20],
        ],
        'Knobs' => [
            ['Round knob 30mm, chrome', 'piece', 80, 100],
            ['Round knob 30mm, matt black', 'piece', 100, 100],
        ],
        'Drawer runners' => [
            ['Ball bearing runner 350mm', 'pair', 400, 60],
            ['Ball bearing runner 450mm', 'pair', 500, 80],
            ['Soft-close runner 450mm', 'pair', 950, 50],
            ['Undermount soft-close runner 500mm', 'pair', 2200, 20],
        ],
        'Locks' => [
            ['Drawer lock 22mm', 'piece', 200, 50],
            ['Magnetic door catch', 'piece', 60, 100],
        ],
        'Screws' => [
            ['Chipboard screws 4 x 16mm, pack of 100', 'pack', 150, 100],
            ['Chipboard screws 4 x 50mm, pack of 100', 'pack', 350, 100],
            ['Cam lock and dowel, set of 10', 'set', 250, 60],
        ],
        'Shelf supports' => [
            ['Shelf support pins 5mm, pack of 20', 'pack', 100, 100],
        ],
        'Legs' => [
            ['Adjustable cabinet leg 100mm', 'piece', 70, 200],
        ],
        'Wardrobe fittings' => [
            ['Wardrobe rail 25mm, chrome', 'metre', 300, 60],
        ],
    ];

    public function run()
    {
        $model = new AccessoryModel($this->db);
        $stock = new StockRoom($this->db);
        $admin = $this->db->query(
            "SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id ORDER BY r.name = 'superadmin' DESC, u.id LIMIT 1"
        )->getRowArray();
        $added = 0;

        $this->db->transException(true)->transStart();
        foreach (self::ITEMS as $category => $items) {
            foreach ($items as [$name, $unit, $price, $quantity]) {
                if ($model->where('name', $name)->countAllResults() > 0) {
                    continue;
                }
                $id = $model->insert([
                    'name' => $name, 'category' => $category, 'unit' => $unit,
                    'selling_price' => $price, 'discount' => 0, 'stock' => $quantity, 'active' => 1,
                ]);
                $stock->logOpening('accessory', (int) $id, $quantity, (int) ($admin['id'] ?? 0));
                $added++;
            }
        }
        $this->db->transComplete();

        \CodeIgniter\CLI\CLI::write("  accessories: {$added} added (sample prices and stock, please check them)");
    }
}
