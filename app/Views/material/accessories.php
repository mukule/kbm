<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<?php /** Material > Accessories (AccessoriesController::index). */ ?>
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
        <h1 class="h3 mb-0 text-gray-800"><?= esc($title); ?></h1>
        <a href="<?= base_url('accessories/create'); ?>" class="btn btn-primary btn-sm">Add accessory</a>
    </div>
    <p class="small text-muted mb-3">Hinges, handles and other items customers can add to a job or buy on their own.</p>

    <?= $this->include('partials/admin_messages'); ?>

    <div class="content bg-white p-2 rounded shadow-sm mb-4">
        <?php if (empty($items)) : ?>
            <p class="text-center text-muted py-4 mb-0">No accessories yet.</p>
        <?php else : ?>
            <div class="table-responsive p-2">
                <table id="kbm" class="table table-hover table-bordered staff-finance">
                    <thead class="thead-light">
                        <tr>
                            <th>Accessory</th>
                            <th>Category</th>
                            <th class="text-right">Price (KSh)</th>
                            <th class="text-right">Discount</th>
                            <th class="text-right">In stock</th>
                            <th>On sale</th>
                            <th data-orderable="false"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $i) : ?>
                            <tr>
                                <td><?= esc($i['name']); ?></td>
                                <td><?= esc($i['category']); ?></td>
                                <td class="text-right" data-order="<?= esc($i['selling_price'], 'attr'); ?>"><?= number_format((float) $i['selling_price'], 2); ?> <small class="text-muted">per <?= esc($i['unit']); ?></small></td>
                                <td class="text-right" data-order="<?= esc($i['discount'], 'attr'); ?>"><?= (float) $i['discount'] > 0 ? esc($i['discount']) . '%' : '-'; ?></td>
                                <td class="text-right <?= (float) $i['stock'] <= 0 ? 'stock-short' : ''; ?>" data-order="<?= esc($i['stock'], 'attr'); ?>"><?= number_format((float) $i['stock']); ?></td>
                                <td><?= $i['active'] ? 'Yes' : 'No'; ?></td>
                                <td class="text-nowrap">
                                    <a class="btn btn-primary btn-sm" href="<?= base_url('accessories/edit/' . (int) $i['id']); ?>">Edit</a>
                                    <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('price-history/accessory/' . (int) $i['id']); ?>">Price history</a>
                                    <form method="post" action="<?= base_url('accessories/delete/' . (int) $i['id']); ?>" class="d-inline" onsubmit="return confirm('Delete this accessory?');">
                                        <?= csrf_field(); ?>
                                        <button type="submit" class="btn btn-outline-secondary btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection(); ?>
