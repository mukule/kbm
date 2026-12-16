<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<?php /** Stock > History (StockController::history): every stock change, newest first. */ ?>
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
        <h1 class="h3 mb-0 text-gray-800"><?= esc($title); ?><?= $itemName !== null ? ': ' . esc($itemName) : ''; ?></h1>
        <?php if ($itemName !== null) : ?>
            <a href="<?= base_url('stock/history'); ?>" class="btn btn-outline-secondary btn-sm">All history</a>
        <?php endif; ?>
    </div>
    <p class="small text-muted mb-3">Deliveries, corrected counts and confirmed orders. Shows the latest 500 changes.</p>

    <?= $this->include('partials/admin_messages'); ?>

    <div class="content bg-white p-2 rounded shadow-sm mb-4">
        <?php if (empty($movements)) : ?>
            <p class="text-center text-muted py-4 mb-0">No stock changes recorded yet.</p>
        <?php else : ?>
            <div class="table-responsive p-2">
                <table id="kbm" class="table table-hover table-bordered staff-finance" data-order='[[0,"desc"]]'>
                    <thead class="thead-light">
                        <tr>
                            <th>Date</th>
                            <th>Item</th>
                            <th class="text-right">Change</th>
                            <th class="text-right">Stock after</th>
                            <th>Reason</th>
                            <th>By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($movements as $m) :
                            $change = (float) $m['quantity'];
                        ?>
                            <tr>
                                <td class="text-nowrap" data-order="<?= (int) $m['id']; ?>"><?= esc(date('j M Y H:i', strtotime((string) $m['created_at']))); ?></td>
                                <td><?= esc($m['item_name'] ?? 'Deleted item'); ?></td>
                                <td class="text-right text-nowrap" data-order="<?= esc($change, 'attr'); ?>"><?= $change > 0 ? '+' : ''; ?><?= esc(\App\Libraries\StockRoom::format($change, $m['item_type'])); ?></td>
                                <td class="text-right text-nowrap" data-order="<?= esc($m['balance_after'], 'attr'); ?>"><?= esc(\App\Libraries\StockRoom::format((float) $m['balance_after'], $m['item_type'])); ?></td>
                                <td><?= esc($m['reason']); ?></td>
                                <td><?= esc($m['username'] ?? '-'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection(); ?>
