<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Fixes integrity problems found in the base schema:
 *
 *  - Missing foreign keys: users.role_id, sheets.color_id, projects.board_type_id,
 *    optimizations.project_id, optimizations.edging_id.
 *  - Cascades that silently deleted business/financial data:
 *      board_types -> sheets -> projects, colour types -> colours,
 *      sheets -> optimize_boards, jobs -> invoices / commissions,
 *      projects -> pesapal_transactions.
 *    These become RESTRICT (or SET NULL for payment records); the
 *    controllers check first and show a friendly message.
 *  - sheets.color_id was signed while colors.id is unsigned (FK impossible).
 *  - float/double used for discounts and sheet dimensions -> DECIMAL(10,2).
 *  - color_types used a different collation from every other table.
 *  - mpesa_payments.checkout_request_id (used for callback lookups) had no index.
 *
 * Data clean-up done first (not reverted by down()):
 *  - projects.board_type_id backfilled from the project's sheet (was always 0).
 *  - Orphaned optimizations.project_id / edging_id and sheets.color_id set to NULL.
 */
class FixSchemaIssues extends Migration
{
    public function up()
    {
        $db = $this->db;

        // --- 1. Data clean-up so the new constraints can be created -----------
        $db->query('UPDATE projects p JOIN sheets s ON s.id = p.sheet_id SET p.board_type_id = s.board_type_id');
        $db->query('UPDATE optimizations o LEFT JOIN projects p ON p.id = o.project_id
                    SET o.project_id = NULL WHERE o.project_id IS NOT NULL AND p.id IS NULL');
        $db->query('UPDATE optimizations o LEFT JOIN edging e ON e.id = o.edging_id
                    SET o.edging_id = NULL WHERE o.edging_id IS NOT NULL AND e.id IS NULL');
        $db->query('UPDATE sheets s LEFT JOIN colors c ON c.id = s.color_id
                    SET s.color_id = NULL WHERE s.color_id IS NOT NULL AND c.id IS NULL');
        $db->query('UPDATE users u LEFT JOIN roles r ON r.id = u.role_id
                    SET u.role_id = NULL WHERE u.role_id IS NOT NULL AND r.id IS NULL');
        $db->query('UPDATE sheets SET discount = 0 WHERE discount IS NULL');
        $db->query('UPDATE edging SET discount = 0 WHERE discount IS NULL');

        // --- 2. Collation / column types --------------------------------------
        $db->query('ALTER TABLE color_types CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');

        $db->query('ALTER TABLE sheets
            MODIFY `width`    DECIMAL(10,2) NULL DEFAULT NULL,
            MODIFY `length`   DECIMAL(10,2) NULL DEFAULT NULL,
            MODIFY `discount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            MODIFY `color_id` INT(10) UNSIGNED NULL DEFAULT NULL');

        $db->query('ALTER TABLE edging MODIFY `discount` DECIMAL(10,2) NOT NULL DEFAULT 0.00');

        // --- 3. Foreign keys ----------------------------------------------------
        $db->query('ALTER TABLE users
            ADD CONSTRAINT users_role_id_foreign FOREIGN KEY (role_id) REFERENCES roles (id)
            ON DELETE RESTRICT ON UPDATE CASCADE');

        $db->query('ALTER TABLE colors DROP FOREIGN KEY colors_ibfk_1');
        $db->query('ALTER TABLE colors
            ADD CONSTRAINT colors_ibfk_1 FOREIGN KEY (color_type_id) REFERENCES color_types (id)
            ON DELETE RESTRICT ON UPDATE CASCADE');

        $db->query('ALTER TABLE sheets DROP FOREIGN KEY fk_sheets_board_type');
        $db->query('ALTER TABLE sheets
            ADD CONSTRAINT fk_sheets_board_type FOREIGN KEY (board_type_id) REFERENCES board_types (id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            ADD CONSTRAINT fk_sheets_color FOREIGN KEY (color_id) REFERENCES colors (id)
                ON DELETE RESTRICT ON UPDATE CASCADE');

        $db->query('ALTER TABLE projects DROP FOREIGN KEY fk_projects_sheet');
        $db->query('ALTER TABLE projects
            ADD CONSTRAINT fk_projects_sheet FOREIGN KEY (sheet_id) REFERENCES sheets (id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            ADD CONSTRAINT fk_projects_board_type FOREIGN KEY (board_type_id) REFERENCES board_types (id)
                ON DELETE RESTRICT ON UPDATE CASCADE');

        $db->query('ALTER TABLE optimize_boards DROP FOREIGN KEY optimize_boards_fk_sheets');
        $db->query('ALTER TABLE optimize_boards
            ADD CONSTRAINT optimize_boards_fk_sheets FOREIGN KEY (board_id) REFERENCES sheets (id)
            ON DELETE RESTRICT ON UPDATE CASCADE');

        $db->query('ALTER TABLE optimizations
            ADD CONSTRAINT fk_optimizations_project FOREIGN KEY (project_id) REFERENCES projects (id)
                ON DELETE SET NULL ON UPDATE CASCADE,
            ADD CONSTRAINT fk_optimizations_edging FOREIGN KEY (edging_id) REFERENCES edging (id)
                ON DELETE SET NULL ON UPDATE CASCADE');

        $db->query('ALTER TABLE invoices DROP FOREIGN KEY fk_invoice_job');
        $db->query('ALTER TABLE invoices
            ADD CONSTRAINT fk_invoice_job FOREIGN KEY (job_id) REFERENCES jobs (id)
            ON DELETE RESTRICT ON UPDATE CASCADE');

        $db->query('ALTER TABLE commissions DROP FOREIGN KEY commissions_ibfk_1');
        $db->query('ALTER TABLE commissions
            ADD CONSTRAINT commissions_ibfk_1 FOREIGN KEY (job_id) REFERENCES jobs (id)
            ON DELETE RESTRICT ON UPDATE CASCADE');

        $db->query('ALTER TABLE pesapal_transactions DROP FOREIGN KEY pesapal_transactions_ibfk_1');
        $db->query('ALTER TABLE pesapal_transactions
            ADD CONSTRAINT pesapal_transactions_ibfk_1 FOREIGN KEY (project_id) REFERENCES projects (id)
            ON DELETE SET NULL ON UPDATE CASCADE');

        // --- 4. Indexes ---------------------------------------------------------
        $db->query('ALTER TABLE mpesa_payments ADD INDEX mpesa_payments_checkout_request_id (checkout_request_id)');
    }

    public function down()
    {
        $db = $this->db;

        $db->query('ALTER TABLE mpesa_payments DROP INDEX mpesa_payments_checkout_request_id');

        $db->query('ALTER TABLE pesapal_transactions DROP FOREIGN KEY pesapal_transactions_ibfk_1');
        $db->query('ALTER TABLE pesapal_transactions
            ADD CONSTRAINT pesapal_transactions_ibfk_1 FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE CASCADE');

        $db->query('ALTER TABLE commissions DROP FOREIGN KEY commissions_ibfk_1');
        $db->query('ALTER TABLE commissions
            ADD CONSTRAINT commissions_ibfk_1 FOREIGN KEY (job_id) REFERENCES jobs (id) ON DELETE CASCADE');

        $db->query('ALTER TABLE invoices DROP FOREIGN KEY fk_invoice_job');
        $db->query('ALTER TABLE invoices
            ADD CONSTRAINT fk_invoice_job FOREIGN KEY (job_id) REFERENCES jobs (id) ON DELETE CASCADE');

        $db->query('ALTER TABLE optimizations DROP FOREIGN KEY fk_optimizations_project, DROP FOREIGN KEY fk_optimizations_edging');
        $db->query('ALTER TABLE optimizations DROP INDEX fk_optimizations_project, DROP INDEX fk_optimizations_edging');

        $db->query('ALTER TABLE optimize_boards DROP FOREIGN KEY optimize_boards_fk_sheets');
        $db->query('ALTER TABLE optimize_boards
            ADD CONSTRAINT optimize_boards_fk_sheets FOREIGN KEY (board_id) REFERENCES sheets (id) ON DELETE CASCADE');

        $db->query('ALTER TABLE projects DROP FOREIGN KEY fk_projects_sheet, DROP FOREIGN KEY fk_projects_board_type');
        $db->query('ALTER TABLE projects DROP INDEX fk_projects_board_type');
        $db->query('ALTER TABLE projects
            ADD CONSTRAINT fk_projects_sheet FOREIGN KEY (sheet_id) REFERENCES sheets (id) ON DELETE CASCADE');

        $db->query('ALTER TABLE sheets DROP FOREIGN KEY fk_sheets_board_type, DROP FOREIGN KEY fk_sheets_color');
        $db->query('ALTER TABLE sheets DROP INDEX fk_sheets_color');
        $db->query('ALTER TABLE sheets
            ADD CONSTRAINT fk_sheets_board_type FOREIGN KEY (board_type_id) REFERENCES board_types (id) ON DELETE CASCADE');

        $db->query('ALTER TABLE colors DROP FOREIGN KEY colors_ibfk_1');
        $db->query('ALTER TABLE colors
            ADD CONSTRAINT colors_ibfk_1 FOREIGN KEY (color_type_id) REFERENCES color_types (id) ON DELETE CASCADE');

        $db->query('ALTER TABLE users DROP FOREIGN KEY users_role_id_foreign');

        $db->query('ALTER TABLE edging MODIFY `discount` FLOAT DEFAULT 0');
        $db->query('ALTER TABLE sheets
            MODIFY `width`    DOUBLE DEFAULT NULL,
            MODIFY `length`   DOUBLE DEFAULT NULL,
            MODIFY `discount` FLOAT DEFAULT 0,
            MODIFY `color_id` INT(11) DEFAULT NULL');

        $db->query('ALTER TABLE color_types CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    }
}
