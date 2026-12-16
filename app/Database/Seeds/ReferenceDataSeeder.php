<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Settings the app cannot work without (Settings menu). A value is only added while its
 * table is empty, so changes made in the admin are never overwritten.
 * Company profile and payment settings are created by their migrations.
 */
class ReferenceDataSeeder extends Seeder
{
    private const DEFAULTS = [
        'units'            => ['name' => 'mm'],
        'blade_size'       => ['size' => '5'],     // mm, the saw cut between pieces
        'cutting_rates'    => ['rate' => '100.00'], // KSh per sheet
        'commission_rates' => ['rate' => '5.00'],   // percent
    ];

    public function run()
    {
        foreach (self::DEFAULTS as $table => $row) {
            $empty = $this->db->table($table)->countAllResults() === 0;
            if ($empty) {
                $this->db->table($table)->insert($row);
            }
            echo "  setting : {$table} " . ($empty ? 'set to ' . reset($row) : 'kept') . "\n";
        }
    }
}
