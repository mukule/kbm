<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Accessories (hinges, handles, ...): the catalogue, and what each job takes.
 * job_accessories.name / unit / unit_price / discount are empty until checkout, when they are
 * copied from the catalogue so the invoice never changes afterwards.
 */
class CreateAccessories extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'auto_increment' => true],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 255],
            'category'      => ['type' => 'VARCHAR', 'constraint' => 60],
            'unit'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'piece'],
            'selling_price' => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'discount'      => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'stock'         => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('name');
        $this->forge->createTable('accessories', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'           => ['type' => 'INT', 'auto_increment' => true],
            'job_id'       => ['type' => 'INT'],
            'accessory_id' => ['type' => 'INT'],
            'quantity'     => ['type' => 'INT'],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'unit'         => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'unit_price'   => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true],
            'discount'     => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['job_id', 'accessory_id']);
        $this->forge->addForeignKey('job_id', 'jobs', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('accessory_id', 'accessories', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('job_accessories', true, ['ENGINE' => 'InnoDB']);

        foreach (['invoices' => '10,2', 'quotations' => '12,2'] as $table => $size) {
            if (! $this->db->fieldExists('accessory_cost', $table)) {
                $this->forge->addColumn($table, ['accessory_cost' => [
                    'type' => 'DECIMAL', 'constraint' => $size, 'null' => false, 'default' => 0, 'after' => 'edging_cost',
                ]]);
            }
        }
        $this->db->query("ALTER TABLE stock_movements MODIFY item_type ENUM('sheet','edging','accessory') NOT NULL");
        $this->db->query("ALTER TABLE price_changes MODIFY item_type ENUM('sheet','edging','accessory') NOT NULL");
        $this->db->table('permissions')->where('name', 'materials.manage')->update(['label' => 'Manage boards, edging, accessories and colors']);
    }

    public function down()
    {
        $this->db->table('stock_movements')->where('item_type', 'accessory')->delete();
        $this->db->table('price_changes')->where('item_type', 'accessory')->delete();
        $this->db->query("ALTER TABLE stock_movements MODIFY item_type ENUM('sheet','edging') NOT NULL");
        $this->db->query("ALTER TABLE price_changes MODIFY item_type ENUM('sheet','edging') NOT NULL");
        $this->forge->dropColumn('invoices', 'accessory_cost');
        $this->forge->dropColumn('quotations', 'accessory_cost');
        $this->forge->dropTable('job_accessories', true);
        $this->forge->dropTable('accessories', true);
    }
}
