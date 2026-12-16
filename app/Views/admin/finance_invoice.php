<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<?php
/**
 * One invoice for finance (OptimizeController::financeInvoice): amounts, customer, and
 * "Record a payment" for cash / bank payments. Customers pay on invoice/index.
 */
$ksh = fn ($v) => number_format((float) $v, 2);
$num = fn ($v) => \App\Libraries\LayoutSheet::num($v);
$placed = in_array($job['status'], \App\Libraries\OrderReview::PLACED, true);
$toReview = in_array($job['status'], \App\Libraries\OrderReview::REVIEWABLE, true) && can('orders.confirm');
?>
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0 text-gray-800"><?= esc($title); ?></h1>
        <div>
            <a href="<?= base_url('finance'); ?>" class="btn btn-outline-secondary btn-sm">Back to invoices</a>
            <a href="<?= base_url('invoices/generate_invoice/' . esc($job['slug'], 'url')); ?>" class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener">PDF</a>
            <?php if (can('jobs.view_all')) : ?>
                <a href="<?= base_url('admin/job_details/' . esc($job['slug'], 'url')); ?>" class="btn btn-primary btn-sm"><?= $toReview ? 'Review order' : 'Open order'; ?></a>
            <?php endif; ?>
        </div>
    </div>

    <?= $this->include('partials/admin_messages'); ?>

    <div class="row mb-2">
        <div class="col-sm-4 mb-2"><div class="staff-stat h-100"><div class="label">Total</div><div class="value">KSh <?= $ksh($totals['grand']); ?></div></div></div>
        <div class="col-sm-4 mb-2"><div class="staff-stat h-100"><div class="label">Paid</div><div class="value">KSh <?= $ksh($paid); ?></div></div></div>
        <div class="col-sm-4 mb-2"><div class="staff-stat h-100"><div class="label">Balance</div><div class="value <?= $balance > 0 ? 'is-owing' : ''; ?>">KSh <?= $ksh($balance); ?></div></div></div>
    </div>

    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="staff-stat h-100">
                <div class="label">Customer</div>
                <div class="font-weight-bold"><?= esc($billTo['name']); ?></div>
                <?php foreach (['phone', 'email', 'address'] as $f) : if (trim((string) $billTo[$f]) !== '') : ?>
                    <div class="small"><?= esc($billTo[$f]); ?></div>
                <?php endif; endforeach; ?>
                <div class="small text-muted mt-2">
                    <?= esc($job['name']); ?> · Ref #<?= esc($info['ref']); ?> · <?= esc(date('j M Y', strtotime((string) $invoice['created_at']))); ?>
                </div>
                <div class="small">Order: <?= $placed
                    ? '<span class="order-review is-' . esc($job['status'], 'attr') . '">' . esc(\App\Libraries\OrderReview::label($job['status'])) . '</span>'
                    : 'Not placed yet (waiting for payment)'; ?></div>
                <?php if ($job['status'] === 'rejected') : ?>
                    <div class="small">Reason: <?= esc($job['hold_reason'] ?? ''); ?></div>
                    <div class="small staff-owing">Refund KSh <?= $ksh($paid); ?> to the customer.</div>
                <?php endif; ?>
            </div>
        </div>
        <?php if (can('invoices.record_payment')) : ?>
        <div class="col-lg-6 mb-3">
            <div class="staff-stat h-100">
                <div class="label mb-2">Record a cash or bank payment</div>
                <?php if ($job['status'] === 'rejected') : ?>
                        <p class="small mb-0">This order was rejected, so no more payments can be recorded.</p>
                    <?php elseif ($balance > 0) : ?>
                <form action="<?= base_url('invoices/' . (int) $invoice['id'] . '/payment'); ?>" method="post">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="seen_paid" value="<?= esc($invoice['amount_paid'], 'attr'); ?>">
                    <div class="form-row">
                        <div class="col-sm-6 mb-2">
                            <label class="small mb-1" for="pay-method">Paid by</label>
                            <select name="method" id="pay-method" class="form-control form-control-sm" required>
                                <?php foreach (\App\Models\InvoiceModel::MANUAL_METHODS as $method) : ?>
                                    <option <?= old('method') === $method ? 'selected' : ''; ?>><?= esc($method); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-6 mb-2">
                            <label class="small mb-1" for="pay-ref">Reference (optional)</label>
                            <input type="text" name="reference" id="pay-ref" class="form-control form-control-sm" maxlength="100" value="<?= esc((string) old('reference'), 'attr'); ?>" placeholder="Receipt or slip number">
                        </div>
                    </div>
                    <label class="small mb-1" for="pay-amount">Amount received</label>
                    <div class="input-group input-group-sm">
                        <div class="input-group-prepend"><span class="input-group-text">KSh</span></div>
                        <input type="number" name="amount" id="pay-amount" class="form-control" min="0.01" max="<?= esc($balance, 'attr'); ?>" step="0.01" required>
                        <div class="input-group-append"><button type="submit" class="btn btn-primary">Record payment</button></div>
                    </div>
                </form>
                <?php else : ?>
                    <p class="small mb-0">Paid in full. Nothing left to record.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($received || $paid > 0) : ?>
    <div class="content bg-white p-3 rounded shadow-sm mb-3">
        <?php if ($received) : ?>
        <div class="table-responsive">
            <table class="table table-sm table-bordered staff-finance mb-0">
                <thead class="thead-light"><tr><th>Payments</th><th>Paid by</th><th>Reference</th><th>Recorded by</th><th class="text-right">Amount (KSh)</th></tr></thead>
                <tbody>
                    <?php foreach ($received as $p) : ?>
                    <tr>
                        <td class="text-nowrap"><?= esc(date('j M Y, H:i', strtotime((string) $p['created_at']))); ?></td>
                        <td><?= esc($p['method']); ?></td>
                        <td><?= esc($p['reference'] ?? '-'); ?></td>
                        <td><?= esc($p['by'] ?? '-'); ?></td>
                        <td class="text-right"><?= $ksh($p['amount']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else : ?>
            <p class="small text-muted mb-0">KSh <?= $ksh($paid); ?> was paid before payments were listed here, so there are no details of it.</p>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="content bg-white p-3 rounded shadow-sm mb-5">
        <div class="table-responsive">
            <table class="table table-sm table-bordered staff-finance mb-0">
                <thead class="thead-light">
                    <tr><th>Material</th><th class="text-right">Sheets</th><th class="text-right">Boards</th><th class="text-right">Cutting</th><th class="text-right">Edging</th><th class="text-right">Amount (KSh)</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($materials as $m) : ?>
                    <tr>
                        <td><?= esc($m['name']); ?> <small class="text-muted"><?= esc($num($m['length'])); ?> × <?= esc($num($m['width'])); ?> mm</small></td>
                        <td class="text-right"><?= (int) $m['sheets']; ?></td>
                        <td class="text-right"><?= $ksh($m['board_total']); ?></td>
                        <td class="text-right"><?= $ksh($m['cutting_total']); ?></td>
                        <td class="text-right"><?= $ksh($m['edging_total']); ?></td>
                        <td class="text-right"><?= $ksh($m['subtotal']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if ($totals['accessories'] > 0) : ?>
                    <tr><td colspan="5">Accessories</td><td class="text-right"><?= $ksh($totals['accessories']); ?></td></tr>
                    <?php endif; ?>
                    <tr class="font-weight-bold">
                        <td colspan="2">Total</td>
                        <td class="text-right"><?= $ksh($totals['boards']); ?></td>
                        <td class="text-right"><?= $ksh($totals['cutting']); ?></td>
                        <td class="text-right"><?= $ksh($totals['edging']); ?></td>
                        <td class="text-right"><?= $ksh($totals['grand']); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php if ($accessories) : ?><div class="mt-3"><?= view('partials/accessory_lines', ['accessories' => $accessories, 'accClass' => 'table-bordered staff-finance']); ?></div><?php endif; ?>
    </div>
</div>
<?= $this->endSection(); ?>
