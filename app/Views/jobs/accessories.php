<?= $this->extend('layout'); ?>

<?= $this->section('styles'); ?>
<link rel="stylesheet" href="<?= asset('assets/css/order.css'); ?>">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
/** Choose accessories for a job (AccessoriesController::job). Prices shown here are worked out again on the server. */
$typed = old('qty');
$typed = is_array($typed) ? $typed : null; // what was entered, after a refused save
$groups = [];
foreach ($items as $i) {
    $groups[$i['category']][] = $i;
}
?>
<div class="container-fluid p-2 p-md-3 mt-2 order-page">
    <form method="post" action="<?= base_url('jobs/accessories/' . esc($job['slug'], 'url')); ?>" id="accessories-form">
        <?= csrf_field(); ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
            <a href="<?= base_url($backUrl); ?>" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
            <h2 class="mb-0 order-title"><?= esc($title); ?></h2>
            <?php if ($items) : ?>
                <div class="d-flex align-items-center gap-3">
                    <span>Total: <strong>KSh <span id="acc-total">0.00</span></strong></span>
                    <button type="submit" class="btn btn-primary btn-sm">Save accessories</button>
                </div>
            <?php else : ?>
                <span></span>
            <?php endif; ?>
        </div>

        <?= $this->include('partials/messages'); ?>

        <?php if (! $items) : ?>
            <div class="order-card text-center text-muted py-5">There are no accessories on sale yet.</div>
        <?php else : ?>
            <div class="d-flex gap-2 mb-2" style="max-width: 36rem;">
                <select id="acc-category" class="form-select form-select-sm" aria-label="Category">
                    <option value="">All categories</option>
                    <?php foreach ($groups as $category => $list) : ?>
                        <option value="<?= esc($category, 'attr'); ?>"><?= esc($category); ?> (<?= count($list); ?>)</option>
                    <?php endforeach; ?>
                </select>
                <input type="search" id="acc-search" class="form-control form-control-sm" placeholder="Search, e.g. hinge or handle" aria-label="Search accessories">
            </div>
            <div class="table-responsive">
                <table class="table table-sm cl-table mb-0 bg-white">
                    <thead>
                        <tr><th>Accessory</th><th class="text-end">Price (KSh)</th><th style="width: 7rem;">Quantity</th><th class="text-end">Amount</th></tr>
                    </thead>
                    <?php foreach ($groups as $category => $list) : ?>
                        <tbody data-category="<?= esc($category, 'attr'); ?>">
                            <tr><th colspan="4" style="background: var(--kbm-surface);"><?= esc($category); ?></th></tr>
                            <?php foreach ($list as $i) :
                                $id     = (int) $i['id'];
                                $chosen = (int) $i['chosen'];
                                $off    = ! $i['active'] ? 'No longer sold' : ((float) $i['stock'] <= 0 ? 'Out of stock' : '');
                                $shown  = $typed !== null ? ($typed[$id] ?? '') : ($chosen ?: '');
                            ?>
                                <tr class="acc-row" data-search="<?= esc(mb_strtolower($i['name'] . ' ' . $category), 'attr'); ?>" data-price="<?= esc($i['selling_price'], 'attr'); ?>" data-discount="<?= esc($i['discount'], 'attr'); ?>">
                                    <td><?= esc($i['name']); ?><?= $off !== '' ? ' <span class="text-danger small">' . $off . '</span>' : ''; ?></td>
                                    <td class="text-end"><?= number_format((float) $i['selling_price'] * (1 - (float) $i['discount'] / 100), 2); ?> <small class="text-muted">per <?= esc($i['unit']); ?></small></td>
                                    <td>
                                        <input type="number" name="qty[<?= $id; ?>]" class="form-control form-control-sm" min="0" step="1" inputmode="numeric"
                                               max="<?= $off !== '' ? $chosen : \App\Libraries\JobAccessories::MAX_QUANTITY; ?>" value="<?= esc(is_string($shown) || is_int($shown) ? $shown : '', 'attr'); ?>"
                                               placeholder="0" aria-label="Quantity of <?= esc($i['name'], 'attr'); ?>" <?= $off !== '' && $chosen === 0 ? 'disabled' : ''; ?>>
                                    </td>
                                    <td class="text-end text-nowrap acc-amount">-</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    <?php endforeach; ?>
                </table>
            </div>
            <p id="acc-none" class="text-muted small mt-2" hidden>No accessories match. Try another category or search.</p>
        <?php endif; ?>
    </form>
</div>
<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script>
(function () {
    const form = document.getElementById('accessories-form');
    const rows = Array.from(form.querySelectorAll('.acc-row'));
    if (!rows.length) return;
    const money = (v) => v.toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const cents = (v) => Math.round((v + Number.EPSILON) * 100) / 100;
    const count = (row) => parseInt(row.querySelector('input').value, 10) || 0;

    function total() {
        let sum = 0;
        rows.forEach((row) => {
            const gross = cents(row.dataset.price * count(row));
            const amount = cents(gross - cents(gross * row.dataset.discount / 100));
            row.querySelector('.acc-amount').textContent = amount > 0 ? money(amount) : '-';
            sum += amount;
        });
        document.getElementById('acc-total').textContent = money(sum);
    }

    const search = document.getElementById('acc-search');
    const category = document.getElementById('acc-category');
    function filter() {
        const words = search.value.toLowerCase().split(/\s+/).filter(Boolean);
        rows.forEach((row) => {
            const inCategory = category.value === '' || row.closest('tbody').dataset.category === category.value;
            row.hidden = !inCategory || !words.every((w) => row.dataset.search.includes(w));
        });
        form.querySelectorAll('tbody').forEach((b) => { b.hidden = !b.querySelector('.acc-row:not([hidden])'); });
        document.getElementById('acc-none').hidden = rows.some((r) => !r.hidden);
    }
    search.addEventListener('input', filter);
    category.addEventListener('change', filter);
    // A wrong quantity in a filtered-out row would block saving unseen: show every row again.
    form.addEventListener('invalid', () => { search.value = ''; category.value = ''; filter(); }, true);
    search.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });

    form.addEventListener('input', total);
    // Send only what was chosen: anything not sent is taken off the job.
    form.addEventListener('submit', () => rows.forEach((row) => {
        if (count(row) === 0) row.querySelector('input').disabled = true;
    }));
    window.addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });
    total();
})();
</script>
<?= $this->endSection(); ?>
