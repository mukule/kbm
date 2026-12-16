<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<?php
/** Stock > Boards / Edging / Accessories (StockController): stock now, what waiting orders need, receive / correct. */
$whole  = $type !== 'edging'; // boards and accessories are counted, edging is measured
$names  = ['sheet' => ['Board', 'boards', 'boards leave'], 'edging' => ['Edging', 'metres', 'edging leaves'], 'accessory' => ['Accessory', 'units', 'accessories leave']][$type];
$qty    = fn ($v) => $whole ? number_format($v) : number_format($v, 2);
$manage = can('stock.manage');
$short  = count(array_filter($items, fn ($i) => $i['short'] > 0));
?>
<div class="container-fluid p-0">
    <h1 class="h3 mb-2 text-gray-800"><?= esc($title); ?></h1>
    <p class="small text-muted mb-3">Waiting orders are paid but not confirmed yet. Their <?= $names[2]; ?> the stock when the order is confirmed.</p>

    <?= $this->include('partials/admin_messages'); ?>

    <?php if ($short) : ?>
        <p class="small stock-short"><?= $short === 1 ? '1 item does' : $short . ' items do'; ?> not have enough stock for the waiting orders.</p>
    <?php endif; ?>

    <div class="content bg-white p-2 rounded shadow-sm mb-4">
        <?php if (empty($items)) : ?>
            <p class="text-center text-muted py-4 mb-0">Nothing here yet. Items are added under Material.</p>
        <?php else : ?>
            <div class="table-responsive p-2">
                <table id="kbm" class="table table-hover table-bordered staff-finance" data-order='[[<?= $whole ? 4 : 3; ?>,"desc"],[0,"asc"]]'>
                    <thead class="thead-light">
                        <tr>
                            <th><?= $names[0]; ?></th>
                            <?php if ($whole) : ?><th><?= $type === 'accessory' ? 'Category' : 'Type'; ?></th><?php endif; ?>
                            <th class="text-right">In stock<?= $whole ? '' : ' (m)'; ?></th>
                            <th class="text-right">Waiting orders need</th>
                            <th class="text-right">Short by</th>
                            <th data-orderable="false"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $i) : ?>
                            <tr>
                                <td><?= esc($i['name']); ?><?= ! empty($i['code']) ? '<br><small class="text-muted">' . ($type === 'accessory' ? 'per ' : '') . esc($i['code']) . '</small>' : ''; ?></td>
                                <?php if ($whole) : ?><td><?= esc($i['board_type'] ?? ''); ?></td><?php endif; ?>
                                <td class="text-right" data-order="<?= esc($i['stock'], 'attr'); ?>"><?= $qty($i['stock']); ?></td>
                                <td class="text-right" data-order="<?= esc($i['needed'], 'attr'); ?>"><?= $i['needed'] > 0 ? $qty($i['needed']) : '-'; ?></td>
                                <td class="text-right <?= $i['short'] > 0 ? 'stock-short' : ''; ?>" data-order="<?= esc($i['short'], 'attr'); ?>"><?= $i['short'] > 0 ? $qty($i['short']) : '-'; ?></td>
                                <td class="text-nowrap">
                                    <?php if ($manage) : ?>
                                        <?php foreach (['receive' => ['Receive', 'btn-primary'], 'count' => ['Correct count', 'btn-outline-secondary']] as $action => [$label, $class]) : ?>
                                            <button type="button" class="btn btn-sm <?= $class; ?>" data-toggle="modal" data-target="#stockModal"
                                                    data-action="<?= $action; ?>" data-id="<?= (int) $i['id']; ?>"
                                                    data-name="<?= esc($i['name'], 'attr'); ?>" data-stock="<?= esc($i['stock'], 'attr'); ?>"><?= $label; ?></button>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <a class="btn btn-outline-secondary btn-sm" href="<?= base_url("stock/history/$type/" . (int) $i['id']); ?>">History</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($manage) : ?>
<div class="modal fade" id="stockModal" tabindex="-1" role="dialog" aria-labelledby="stockModalTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form method="post" class="modal-content" id="stockForm" data-url="<?= base_url("stock/$type"); ?>">
            <?= csrf_field(); ?>
            <input type="hidden" name="action">
            <input type="hidden" name="seen">
            <div class="modal-header">
                <h5 class="modal-title" id="stockModalTitle"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="mb-3"><strong id="stockItem"></strong><br><span class="small text-muted">In stock now: <span id="stockNow"></span></span></p>
                <div class="form-group">
                    <label for="stockQty" id="stockQtyLabel"></label>
                    <input type="number" class="form-control" id="stockQty" name="quantity" required max="100000" step="<?= $whole ? '1' : '0.01'; ?>">
                </div>
                <div class="form-group mb-0">
                    <label for="stockNote" id="stockNoteLabel"></label>
                    <input type="text" class="form-control" id="stockNote" name="note" maxlength="200">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const unit = <?= json_encode($names[1]); ?>;
    const form = document.getElementById('stockForm');
    // form.action is the form's own URL attribute, so reach the hidden "action" field by selector.
    const field = (name) => form.querySelector('[name="' + name + '"]');
    const text = (id, value) => { document.getElementById(id).textContent = value; };

    $('#stockModal').on('show.bs.modal', function (event) {
        const item = event.relatedTarget.dataset;
        const counting = item.action === 'count';
        form.reset();
        form.setAttribute('action', form.dataset.url + '/' + item.id);
        field('action').value = item.action;
        field('seen').value = item.stock;
        field('quantity').min = counting ? '0' : field('quantity').step;
        field('note').required = counting;
        text('stockModalTitle', counting ? 'Correct the count' : 'Receive stock');
        text('stockItem', item.name);
        text('stockNow', Number(item.stock).toLocaleString() + ' ' + unit);
        text('stockQtyLabel', counting ? 'Counted ' + unit + ' (replaces the number above)' : 'Received ' + unit + ' (added to the stock)');
        text('stockNoteLabel', counting ? 'Reason' : 'Supplier or delivery note (optional)');
    }).on('shown.bs.modal', function () {
        field('quantity').focus();
    });
});
</script>
<?php endif; ?>
<?= $this->endSection(); ?>
