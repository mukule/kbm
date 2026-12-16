<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Every quotation issued is recorded, so a printed or forwarded quote can be checked:
 * its QR code / link opens /quotations/verify/{token}, which shows the genuine amount.
 *
 * fingerprint: hash of what was priced (sheets, prices, totals). The same job with the
 * same fingerprint, still valid, reuses its quote instead of issuing a new number.
 */
class CreateQuotationsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'quote_number'  => ['type' => 'VARCHAR', 'constraint' => 12],
            'job_id'        => ['type' => 'INT', 'constraint' => 11],
            'requested_by'  => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'board_cost'    => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'cutting_cost'  => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'edging_cost'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'total_amount'  => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'sheets'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'panels'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'fingerprint'   => ['type' => 'CHAR', 'constraint' => 64],
            'verify_token'  => ['type' => 'CHAR', 'constraint' => 32],
            'valid_until'   => ['type' => 'DATE'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('quote_number');
        $this->forge->addUniqueKey('verify_token');
        $this->forge->addKey(['job_id', 'created_at']);
        $this->forge->createTable('quotations', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('quotations', true);
    }
}
