<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Grain becomes a direction instead of yes/no:
 *
 *   none   - plain decor, pieces may be rotated to fit
 *   length - grain runs along the board's length (the usual case)
 *   width  - grain runs across the board (along its width)
 *
 * Existing boards marked "has grain" are taken to run along the length.
 * The old `grain` flag is kept (and kept in sync by SheetsModel) so anything
 * still reading it keeps working.
 */
class AddGrainDirectionToSheets extends Migration
{
    public function up()
    {
        $this->forge->addColumn('sheets', [
            'grain_direction' => [
                'type'       => 'ENUM',
                'constraint' => ['none', 'length', 'width'],
                'default'    => 'none',
                'null'       => false,
                'after'      => 'grain',
            ],
        ]);

        $this->db->query("UPDATE sheets SET grain_direction = IF(grain = 1, 'length', 'none')");
    }

    public function down()
    {
        $this->db->query("UPDATE sheets SET grain = IF(grain_direction = 'none', 0, 1)");
        $this->forge->dropColumn('sheets', 'grain_direction');
    }
}
