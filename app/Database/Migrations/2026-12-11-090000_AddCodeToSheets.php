<?php

namespace App\Database\Migrations;

use App\Models\SheetsModel;
use CodeIgniter\Database\Migration;

/**
 * Boards get a short code (e.g. WTIM for WHITE TIMSALES), set in admin.
 * The cutting list shows it with each piece's ref (WTIM-A) so every row can be
 * traced to its board. Existing boards get a code made from their name.
 */
class AddCodeToSheets extends Migration
{
    public function up()
    {
        $this->forge->addColumn('sheets', [
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => true,
                'after'      => 'name',
            ],
        ]);

        $taken = [];
        foreach ($this->db->table('sheets')->select('id, name')->orderBy('id')->get()->getResultArray() as $sheet) {
            $code = SheetsModel::freeCode(SheetsModel::suggestCode((string) $sheet['name']), $taken);
            $taken[] = $code;
            $this->db->table('sheets')->where('id', $sheet['id'])->update(['code' => $code]);
        }

        $this->db->query('ALTER TABLE sheets ADD UNIQUE KEY sheets_code_unique (code)');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE sheets DROP INDEX sheets_code_unique');
        $this->forge->dropColumn('sheets', 'code');
    }
}
