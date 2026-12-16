<?= $this->extend('layout'); ?>

<?= $this->section('styles'); ?>
<link rel="stylesheet" href="<?= asset('assets/css/piece-preview.css'); ?>">
<link rel="stylesheet" href="<?= asset('assets/css/manage-projects.css'); ?>">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
/**
 * Pieces ("projects") of one job.
 * $rows come from the controller: saved pieces, or the user's input after a rejected save.
 * Edging columns: L1 = top, L2 = bottom, W2 = left, W1 = right (matches the preview drawing).
 */
$edgeColumns = [
    'edging_length1' => ['Top',    'Length side 1 (L1)'],
    'edging_length2' => ['Bottom', 'Length side 2 (L2)'],
    'edging_width2'  => ['Left',   'Width side 2 (W2)'],
    'edging_width1'  => ['Right',  'Width side 1 (W1)'],
];
$canEdit = ! $locked;

// Option markup, built once. Each row's selects carry only their chosen option; the full
// lists are in the <template>s below and filled in when a select is first opened
// (manage-projects.js), so a large job's page stays small (234 rows was 7 MB).
$sheetOption = static function (array $sheet, bool $selected): string {
    return '<option value="' . esc($sheet['id']) . '"'
        . ' title="' . esc($sheet['display_name']) . '"'
        . ' data-length="' . esc($sheet['length']) . '"'
        . ' data-width="' . esc($sheet['width']) . '"'
        . ' data-stock="' . (int) $sheet['stock'] . '"'
        . ' data-grain="' . esc(\App\Models\SheetsModel::grainDirection($sheet)) . '"'
        . ' data-board-type="' . esc($sheet['board_type_id']) . '"'
        . ' data-name="' . esc($sheet['display_name']) . '"'
        . ($selected ? ' selected' : '')
        . (! $sheet['in_stock'] ? ' class="out-of-stock"' : '') . '>'
        . esc($sheet['short_name']) . (! $sheet['in_stock'] ? ' (out of stock)' : '') . '</option>';
};
$sheetsById = array_column($sheets, null, 'id');
$typesById  = array_column($board_types, null, 'id');
$edgesById  = array_column($edgings, null, 'id');
?>

<div class="container-fluid py-4">
    <div class="card shadow-sm border-0">

        <!-- Header: name, status, reference and actions -->
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h3 class="mb-1"><?= esc($job['name']); ?></h3>
                <div class="small text-muted d-flex flex-wrap align-items-center gap-2">
                    <?= job_status_badge($job['status']); ?>
                    <?php if (! empty($job['ref_number'])): ?>
                        <span>Ref #<?= esc($job['ref_number']); ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= base_url('/jobs'); ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
                <?php if ($job['status'] === 'optimized'): ?>
                    <a href="<?= base_url('/jobs/optimizations/' . $job['slug']); ?>" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-grid-3x3"></i> View cutting plan
                    </a>
                <?php endif; ?>
                <?php if ($canEdit && authz()->actsFor((int) $job['created_by'])): ?>
                    <a href="<?= base_url('jobs/accessories/' . esc($job['slug'], 'url')); ?>" class="btn btn-outline-primary btn-sm" title="Hinges, handles and more; also without any boards">
                        <i class="bi bi-tools"></i> Accessories
                    </a>
                <?php endif; ?>
                <?php if ($canEdit): ?>
                    <button type="submit" form="projects-form" class="btn btn-outline-primary btn-sm" data-loader="save">
                        <i class="bi bi-save"></i> Save
                    </button>
                    <?php if ($job['status'] === 'optimized'): ?>
                        <button type="submit" form="projects-form" name="action" value="optimize" class="btn btn-primary btn-sm" data-loader="reoptimize"
                                title="Save your changes and work out a new cutting plan; it replaces the current one">
                            <i class="bi bi-arrow-repeat"></i> Save &amp; Re-optimize
                        </button>
                    <?php else: ?>
                        <button type="submit" form="projects-form" name="action" value="optimize" class="btn btn-primary btn-sm" data-loader="optimize">
                            <i class="bi bi-lightning-charge"></i> Save &amp; Optimize
                        </button>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="<?= base_url('/invoices/job/' . $job['slug']); ?>" class="btn btn-primary btn-sm">
                        <i class="bi bi-receipt"></i> View Order
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body">
            <?= $this->include('partials/messages'); ?>

            <?php if ($rowErrors): ?>
                <div class="alert alert-danger small" role="alert">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($rowErrors as $rowNo => $messages): ?>
                            <?php foreach ($messages as $message): ?>
                                <li><strong>Row <?= (int) $rowNo; ?>:</strong> <?= esc($message); ?></li>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($locked): ?>
                <div class="alert alert-info small" role="status">
                    <i class="bi bi-lock"></i> <?= esc(\App\Models\JobModel::lockedMessage($job)); ?>
                    <?php if ($job['status'] === 'awaiting_payment'): ?>
                        <a href="<?= base_url('invoices/job/' . esc($job['slug'], 'url')); ?>#pay" class="alert-link ms-1">Pay now</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Preview of the active row, drawn to scale on its board -->
            <div class="mp-panel mb-3">
                <div class="d-flex justify-content-between align-items-baseline mb-2">
                    <span class="mp-panel-title">Preview</span>
                    <span id="preview-caption" class="small text-muted">Click a row to preview it</span>
                </div>
                <svg id="preview-svg" class="piece-preview" viewBox="0 0 640 260" role="img" aria-label="Piece preview, drawn to scale on its board"></svg>
                <div id="preview-board" class="small text-muted text-center mt-1"></div>
            </div>

            <form id="projects-form" action="<?= base_url('/jobs/save-projects') ?>" method="post" data-locked="<?= $locked ? '1' : '0'; ?>" novalidate>
                <?= csrf_field(); ?>
                <input type="hidden" name="job_slug" value="<?= esc($job['slug']); ?>">
                <input type="hidden" name="rows_json" id="rows-json" value="">

                <fieldset <?= $locked ? 'disabled' : ''; ?>>
                    <div class="table-responsive mp-table-wrap">
                        <table class="table table-bordered table-hover project-table mb-0">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="row-index-col">#</th>
                                    <th rowspan="2" class="col-type">Board Type</th>
                                    <th rowspan="2" class="col-board">Board</th>
                                    <th rowspan="2" class="col-num">Length (mm)</th>
                                    <th rowspan="2" class="col-num">Width (mm)</th>
                                    <th rowspan="2" class="col-qty">Qty</th>
                                    <th colspan="4" class="text-center">Edging</th>
                                    <th rowspan="2" class="col-notes">Notes</th>
                                    <th rowspan="2" class="remove-col"><span class="visually-hidden">Remove</span></th>
                                </tr>
                                <tr>
                                    <?php foreach ($edgeColumns as [$label, $hint]): ?>
                                        <th class="col-edge" title="<?= esc($hint); ?>"><?= esc($label); ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>

                            <tbody id="project-container">
                                <?php ob_start(); // rows are collapsed below: a large job has hundreds ?>
                                <?php foreach ($rows as $i => $row): ?>
                                    <?php $rowNo = $i + 1; $hasError = isset($rowErrors[$rowNo]); ?>
                                    <tr class="project-row <?= $hasError ? 'row-invalid' : ''; ?>"
                                        data-original-sheet="<?= esc($row['original_sheet']); ?>"
                                        <?= $hasError ? 'title="' . esc(implode(' ', $rowErrors[$rowNo])) . '"' : ''; ?>>
                                        <td class="row-index" data-label="Row">
                                            <span class="row-number"><?= $rowNo; ?></span>
                                            <span class="preview-row-btn" role="button" tabindex="0" title="Preview this row" aria-label="Preview this row"><i class="bi bi-eye"></i></span>
                                            <input type="hidden" name="project_id[]" value="<?= esc($row['id']); ?>">
                                        </td>
                                        <td class="cell-type" data-label="Board type">
                                            <!-- Filter only; not submitted (the board decides the type) -->
                                            <select class="form-select form-select-sm board-type-select" aria-label="Board type">
                                                <option value="">All types</option>
                                                <?php if (isset($typesById[$row['board_type_id']])): ?>
                                                    <option value="<?= esc($row['board_type_id']); ?>" selected><?= esc($typesById[$row['board_type_id']]['name']); ?></option>
                                                <?php endif; ?>
                                            </select>
                                        </td>
                                        <td class="cell-board" data-label="Board">
                                            <select name="sheet_id[]" class="form-select form-select-sm sheet-select" aria-label="Board">
                                                <!-- Board is required: the placeholder can't be chosen again once a board is picked -->
                                                <option value="" disabled hidden <?= isset($sheetsById[$row['sheet_id']]) ? '' : 'selected'; ?>>Select board</option>
                                                <?= isset($sheetsById[$row['sheet_id']]) ? $sheetOption($sheetsById[$row['sheet_id']], true) : ''; ?>
                                            </select>
                                        </td>
                                        <td class="cell-num" data-label="Length (mm)"><input type="number" name="sheet_length[]" class="form-control form-control-sm" min="1" step="any" placeholder="mm" value="<?= esc($row['sheet_length']); ?>" aria-label="Length in mm"></td>
                                        <td class="cell-num" data-label="Width (mm)"><input type="number" name="sheet_width[]" class="form-control form-control-sm" min="1" step="any" placeholder="mm" value="<?= esc($row['sheet_width']); ?>" aria-label="Width in mm"></td>
                                        <td class="cell-num" data-label="Qty"><input type="number" name="quantity[]" class="form-control form-control-sm" min="1" max="1000" step="1" value="<?= esc($row['quantity']); ?>" aria-label="Quantity"></td>

                                        <?php foreach ($edgeColumns as $field => [$label, $hint]): ?>
                                            <td class="cell-edge" data-label="<?= esc($label); ?> edging">
                                                <select name="<?= $field; ?>[]" class="form-select form-select-sm edge-select" data-edge="<?= $field; ?>" aria-label="<?= esc($label . ' edging'); ?>">
                                                    <option value="">None</option>
                                                    <?php if (isset($edgesById[$row[$field]])): ?>
                                                        <option value="<?= esc($row[$field]); ?>" selected><?= esc($edgesById[$row[$field]]['name']); ?></option>
                                                    <?php endif; ?>
                                                </select>
                                            </td>
                                        <?php endforeach; ?>

                                        <td class="cell-notes" data-label="Notes"><textarea name="other_details[]" class="form-control form-control-sm" rows="1" maxlength="500" aria-label="Notes"><?= esc($row['other_details']); ?></textarea></td>
                                        <td class="remove-col">
                                            <button type="button" class="remove-row-btn btn btn-outline-danger btn-sm py-0 px-2" aria-label="Remove row">
                                                <i class="bi bi-x"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php
                                // Same rendering, a fraction of the bytes: whitespace between tags becomes one space.
                                echo preg_replace(['/>\s+</', '/<!--(?!\[).*?-->/s'], ['> <', ''], ob_get_clean());
                                ?>
                            </tbody>
                        </table>
                    </div>
                </fieldset>

                <?php if ($canEdit): ?>
                    <div class="d-flex flex-wrap justify-content-end align-items-center gap-2 mt-3">
                        <div class="d-flex gap-2">
                            <button type="button" id="add-row-btn" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-plus-lg"></i> Add Row
                            </button>
                            <button type="submit" class="btn btn-primary btn-sm px-4" data-loader="save">
                                <i class="bi bi-save"></i> Save
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </form>

            <?php if ($canEdit): ?>
                <!-- Full option lists, copied into a row's select when it is first opened -->
                <template id="opts-board-type"><option value="">All types</option><?php foreach ($board_types as $type): ?><option value="<?= esc($type['id']); ?>"><?= esc($type['name']); ?></option><?php endforeach; ?></template>
                <template id="opts-sheet"><option value="" disabled hidden>Select board</option><?php foreach ($sheets as $sheet): ?><?= $sheetOption($sheet, false); ?><?php endforeach; ?></template>
                <template id="opts-edge"><option value="">None</option><?php foreach ($edgings as $edging): ?><option value="<?= esc($edging['id']); ?>"><?= esc($edging['name']); ?></option><?php endforeach; ?></template>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script src="<?= asset('assets/js/piece-preview.js'); ?>"></script>
<script src="<?= asset('assets/js/manage-projects.js'); ?>"></script>
<?= $this->endSection(); ?>
