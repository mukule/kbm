<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Who marked each piece cut / edged, and when (staff order page, AdminController::updatePiece).
 */
class AddProductionTrackingToProjects extends Migration
{
    public function up()
    {
        $this->forge->addColumn('projects', [
            'completed_at' => ['type' => 'DATETIME', 'null' => true, 'after' => 'complete'],
            'completed_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'completed_at'],
            'edged_at'     => ['type' => 'DATETIME', 'null' => true, 'after' => 'edged'],
            'edged_by'     => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'edged_at'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('projects', ['completed_at', 'completed_by', 'edged_at', 'edged_by']);
    }
}
