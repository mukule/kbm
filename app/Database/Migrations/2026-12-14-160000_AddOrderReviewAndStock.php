<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Staff review of paid orders, and stock that actually goes down.
 *
 * Job flow: a payment (deposit or full) makes the job "ordered" (placed, awaiting review).
 * Staff with orders.confirm then confirm it (sheets and edging are taken from stock,
 * production may start) or put it "on_hold" with a reason. Payment state stays on the invoice.
 *
 *  - jobs.status gains 'on_hold'; who/when confirmed or held, and the hold reason.
 *  - edging.stock: metres in stock (sheets already have stock, in sheets).
 *  - stock_movements: every stock change made by an order, for the record.
 *  - permission orders.confirm, given to Super Admin.
 *  - Jobs already 'confirmed' (by payment, before this review existed) go back to 'ordered':
 *    no stock was ever taken for them, so they need confirming like any new order.
 */
class AddOrderReviewAndStock extends Migration
{
    public function up()
    {
        $db = $this->db;

        $db->query("ALTER TABLE jobs MODIFY status ENUM('draft','optimized','awaiting_payment','ordered','on_hold','confirmed') NOT NULL DEFAULT 'draft'");

        $this->forge->addColumn('jobs', [
            'confirmed_at' => ['type' => 'DATETIME', 'null' => true],
            'confirmed_by' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'held_at'      => ['type' => 'DATETIME', 'null' => true],
            'held_by'      => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'hold_reason'  => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
        ]);

        $this->forge->addColumn('edging', [
            'stock' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0, 'null' => false, 'after' => 'rate'],
        ]);

        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'job_id'        => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'item_type'     => ['type' => 'ENUM', 'constraint' => ['sheet', 'edging']],
            'item_id'       => ['type' => 'INT', 'constraint' => 11],
            'quantity'      => ['type' => 'DECIMAL', 'constraint' => '12,2'], // negative = taken from stock
            'balance_after' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'reason'        => ['type' => 'VARCHAR', 'constraint' => 255],
            'created_by'    => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('job_id');
        $this->forge->addKey(['item_type', 'item_id']);
        $this->forge->createTable('stock_movements');

        $now = date('Y-m-d H:i:s');
        if (! $db->table('permissions')->where('name', 'orders.confirm')->countAllResults()) {
            $db->table('permissions')->insert([
                'name' => 'orders.confirm', 'group' => 'Orders', 'label' => 'Confirm or hold paid orders (takes stock)',
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $permId = (int) $db->table('permissions')->where('name', 'orders.confirm')->get()->getRow()->id;
        $super  = $db->table('roles')->where('name', 'superadmin')->get()->getRow();
        if ($super && ! $db->table('role_permissions')->where(['role_id' => $super->id, 'permission_id' => $permId])->countAllResults()) {
            $db->table('role_permissions')->insert(['role_id' => (int) $super->id, 'permission_id' => $permId]);
        }

        $db->table('jobs')->where('status', 'confirmed')->update(['status' => 'ordered']);
    }

    public function down()
    {
        $db = $this->db;

        $permission = $db->table('permissions')->where('name', 'orders.confirm')->get()->getRow();
        if ($permission) {
            $db->table('role_permissions')->where('permission_id', $permission->id)->delete();
            $db->table('permissions')->where('id', $permission->id)->delete();
        }

        $this->forge->dropTable('stock_movements', true);
        $this->forge->dropColumn('edging', 'stock');
        $this->forge->dropColumn('jobs', ['confirmed_at', 'confirmed_by', 'held_at', 'held_by', 'hold_reason']);

        // Without the review step, a fully paid order is 'confirmed' again.
        $db->query("UPDATE jobs j JOIN invoices i ON i.job_id = j.id AND i.status = 'paid' SET j.status = 'confirmed' WHERE j.status IN ('ordered', 'on_hold', 'confirmed')");
        $db->query("UPDATE jobs SET status = 'ordered' WHERE status = 'on_hold'");
        $db->query("ALTER TABLE jobs MODIFY status ENUM('draft','optimized','awaiting_payment','ordered','confirmed') NOT NULL DEFAULT 'draft'");
    }
}
