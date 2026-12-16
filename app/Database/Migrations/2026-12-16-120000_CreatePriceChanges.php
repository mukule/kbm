<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Who changed which board or edging price, when, and from what to what (App\Libraries\PriceHistory). */
class CreatePriceChanges extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'item_type'  => ['type' => 'ENUM', 'constraint' => ['sheet', 'edging']],
            'item_id'    => ['type' => 'INT'],
            'item_name'  => ['type' => 'VARCHAR', 'constraint' => 255], // kept, so deleted items still read well
            'field'      => ['type' => 'VARCHAR', 'constraint' => 30],
            'old_value'  => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true], // null = the item was added
            'new_value'  => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'changed_by' => ['type' => 'INT', 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['item_type', 'item_id']);
        $this->forge->createTable('price_changes', true);
    }

    public function down()
    {
        $this->forge->dropTable('price_changes', true);
    }
}
