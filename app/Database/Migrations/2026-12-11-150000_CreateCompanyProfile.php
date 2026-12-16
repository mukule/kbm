<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** One-row table with the business details shown across the app and on documents (edited at /company-profile). */
class CreateCompanyProfile extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'short_name' => ['type' => 'VARCHAR', 'constraint' => 20],
            'address'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'phone'      => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'website'    => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'logo'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('company_profile');

        $c = config('Company');
        $now = date('Y-m-d H:i:s');
        $this->db->table('company_profile')->insert([
            'name' => $c->name, 'short_name' => $c->shortName, 'address' => $c->address,
            'phone' => $c->phone, 'email' => $c->email, 'website' => $c->website ?: null,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('company_profile', true);
    }
}
