<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<?php /** Material > Price history (PriceHistoryController): board, edging and accessory price changes, newest first. */
use App\Libraries\PriceHistory;
?>
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
        <h1 class="h3 mb-0 text-gray-800"><?= esc($title); ?><?= $itemName !== null ? ': ' . esc($itemName) : ''; ?></h1>
        <?php if ($itemName !== null) : ?>
            <a href="<?= base_url('price-history'); ?>" class="btn btn-outline-secondary btn-sm">All price changes</a>
        <?php endif; ?>
    </div>
    <p class="small text-muted mb-3">Changes to board, edging and accessory prices and discounts. Shows the latest 500.</p>

    <?= $this->include('partials/admin_messages'); ?>

    <div class="content bg-white p-2 rounded shadow-sm mb-4">
        <?php if (empty($changes)) : ?>
            <p class="text-center text-muted py-4 mb-0">No price changes recorded yet.</p>
        <?php else : ?>
            <div class="table-responsive p-2">
                <table id="kbm" class="table table-hover table-bordered staff-finance" data-order='[[0,"desc"]]'>
                    <thead class="thead-light">
                        <tr>
                            <th>Date</th>
                            <th>Item</th>
                            <th>Changed</th>
                            <th class="text-right">From</th>
                            <th class="text-right">To</th>
                            <th>By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($changes as $c) : ?>
                            <tr>
                                <td class="text-nowrap" data-order="<?= (int) $c['id']; ?>"><?= esc(date('j M Y H:i', strtotime((string) $c['created_at']))); ?></td>
                                <td><?= esc($c['item_name']); ?><br><small class="text-muted"><?= ['sheet' => 'Board', 'edging' => 'Edging', 'accessory' => 'Accessory'][$c['item_type']]; ?></small></td>
                                <td><?= esc(PriceHistory::FIELDS[$c['item_type']][$c['field']] ?? $c['field']); ?></td>
                                <td class="text-right text-nowrap" data-order="<?= esc($c['old_value'] ?? -1, 'attr'); ?>"><?= $c['old_value'] === null ? 'New item' : esc(PriceHistory::format((float) $c['old_value'], $c['field'])); ?></td>
                                <td class="text-right text-nowrap" data-order="<?= esc($c['new_value'], 'attr'); ?>"><?= esc(PriceHistory::format((float) $c['new_value'], $c['field'])); ?></td>
                                <td><?= esc($c['username'] ?? '-'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection(); ?>
