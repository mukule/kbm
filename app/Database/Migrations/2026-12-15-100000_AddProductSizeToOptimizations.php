<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Optimization rows keep both sizes of a piece:
 *  - product_length / product_width: the finished size the customer entered (edging included);
 *  - length / width: the cutting size the optimizer and saw use (edging allowance taken off,
 *    see App\Libraries\EdgeAllowance).
 * Rows made before this were planned with no allowance, so their product size is their size.
 */
class AddProductSizeToOptimizations extends Migration
{
    public function up()
    {
        $this->forge->addColumn('optimizations', [
            'product_length' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true, 'after' => 'width'],
            'product_width'  => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true, 'after' => 'product_length'],
        ]);
        $this->db->query('UPDATE optimizations SET product_length = length, product_width = width');
    }

    public function down()
    {
        $this->forge->dropColumn('optimizations', ['product_length', 'product_width']);
    }
}
