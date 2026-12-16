<?= $this->extend('layout'); ?>

<?= $this->section('styles'); ?>
<link rel="stylesheet" href="<?= asset('assets/css/order.css'); ?>">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
/**
 * Order page: the job's cutting list laid out like MaxCut's (one section per material),
 * with the price of each material and the order total.
 */
$mm  = fn ($v) => \App\Libraries\LayoutSheet::num($v) . ' mm';
$ksh = fn ($v) => number_format((float) $v, 2);
$locked  = \App\Models\JobModel::isLocked($job);
$isOwner = authz()->actsFor((int) $job['created_by']); // the customer, or sales acting for them
$canPick = ! $locked && $isOwner; // accessories can still be chosen
$isSelf  = (int) $job['created_by'] === (int) session()->get('user_id');
$balance = $invoice ? max(0, round((float) $invoice['total_amount'] - (float) $invoice['amount_paid'], 2)) : 0;
?>
<div class="container-fluid p-2 p-md-3 mt-2 order-page">

    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
        <a href="<?= base_url(($materials ? 'jobs/optimizations/' : 'jobs/manage-projects/') . esc($job['slug'], 'url')); ?>" class="btn btn-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Back
        </a>
        <h2 class="mb-0 order-title"><?= $materials ? 'Cutting List &amp; Order' : 'Order'; ?></h2>
        <div class="d-flex flex-wrap gap-2">
            <?php if (! $locked) : ?>
                <a href="<?= base_url('jobs/manage-projects/' . esc($job['slug'], 'url')); ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-pencil-square"></i> Edit
                </a>
            <?php endif; ?>
            <?php if ($materials) : ?>
            <a href="<?= base_url('jobs/cutting-list/' . esc($job['slug'], 'url')); ?>" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-file-earmark-pdf"></i> Cutting List PDF
            </a>
            <?php endif; ?>
            <a href="<?= base_url('invoices/generate_quotation/' . esc($job['slug'], 'url')); ?>" class="btn btn-outline-primary btn-sm" target="_blank">
                <i class="bi bi-download"></i> Get Quotation
            </a>
        </div>
    </div>

    <?= $this->include('partials/messages'); ?>

    <!-- Job box, as at the top of the cutting list -->
    <div class="cl-box mb-3">
        <div class="cl-box-title"><?= esc($job['name']); ?></div>
        <div class="row g-0">
            <div class="col-12 col-md-6">
                <dl class="cl-dl">
                    <dt>Job Reference</dt><dd>#<?= esc($info['ref']); ?></dd>
                    <dt>Client Name</dt><dd><?= esc($info['client']); ?></dd>
                    <dt>Phone Number</dt><dd><?= esc($info['phone']); ?></dd>
                    <dt>Email</dt><dd><?= esc($info['email']); ?></dd>
                </dl>
            </div>
            <?php if ($materials) : ?>
            <div class="col-12 col-md-6">
                <dl class="cl-dl">
                    <dt>Total Sheets</dt><dd><?= (int) $plan['sheets']; ?></dd>
                    <dt>Job Panels</dt><dd><?= (int) $plan['panels']; ?></dd>
                    <dt>Job Wastage</dt><dd><?= esc($plan['waste_pct']); ?> %</dd>
                    <dt>Job Cut Length</dt><dd><?= number_format($plan['cut']); ?> mm</dd>
                </dl>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- One section per material -->
    <?php foreach ($materials as $m) : ?>
        <section class="cl-material mb-3">
            <div class="cl-material-head">
                <span class="cl-material-name"><?= esc($m['name']); ?></span>
                <?php if ($m['code'] !== '') : ?><span class="badge bg-secondary"><?= esc($m['code']); ?></span><?php endif; ?>
                <span class="cl-material-meta">
                    <?= (int) $m['sheets']; ?> sheet<?= $m['sheets'] == 1 ? '' : 's'; ?>
                    · <?= esc(\App\Libraries\LayoutSheet::num($m['length'])); ?> × <?= esc(\App\Libraries\LayoutSheet::num($m['width'])); ?> mm
                    <?= $m['thickness'] !== '' ? '· ' . esc($m['thickness']) . ' mm' : ''; ?>
                    · <?= esc($m['waste_pct']); ?>% waste
                </span>
            </div>

            <div class="table-responsive">
                <table class="table table-sm cl-table mb-0">
                    <thead>
                        <tr class="cl-group">
                            <th></th>
                            <th colspan="4" class="text-center">Actual Size</th>
                            <th colspan="3" class="text-center d-none d-lg-table-cell">Cutting Size</th>
                            <th colspan="2"></th>
                        </tr>
                        <tr>
                            <th>Code</th>
                            <th>Length</th>
                            <th>Width</th>
                            <th>Qty</th>
                            <th>Edging (L-L-W-W)</th>
                            <th class="d-none d-lg-table-cell">Length</th>
                            <th class="d-none d-lg-table-cell">Width</th>
                            <th class="d-none d-lg-table-cell">Qty</th>
                            <th>Notes</th>
                            <th class="text-end">Edging (KSh)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($m['rows'] as $r) : ?>
                            <tr>
                                <td class="text-nowrap fw-semibold"><?= esc($r['code']); ?></td>
                                <td class="text-nowrap"><?= $mm($r['length']); ?></td>
                                <td class="text-nowrap"><?= $mm($r['width']); ?></td>
                                <td><?= (int) $r['qty']; ?></td>
                                <td class="cl-edging"><?= esc($r['edging']); ?></td>
                                <td class="text-nowrap d-none d-lg-table-cell"><?= $mm($r['cut_length'] ?? $r['length']); ?></td>
                                <td class="text-nowrap d-none d-lg-table-cell"><?= $mm($r['cut_width'] ?? $r['width']); ?></td>
                                <td class="d-none d-lg-table-cell"><?= (int) $r['qty']; ?></td>
                                <td><?= esc($r['notes']); ?></td>
                                <td class="text-end text-nowrap"><?= $r['edging_cost'] > 0 ? $ksh($r['edging_cost']) : '-'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Material price -->
            <div class="cl-material-cost">
                <span>Boards: <?= (int) $m['sheets']; ?> × <?= $ksh($m['board_price']); ?><?= $m['board_discount'] > 0 ? ' less ' . esc(\App\Libraries\LayoutSheet::num($m['board_discount'])) . '% (' . $ksh($m['board_discount_amount']) . ')' : ''; ?> = <strong><?= $ksh($m['board_total']); ?></strong></span>
                <span>Cutting: <?= (int) $m['sheets']; ?> × <?= $ksh($m['cutting_rate']); ?> = <strong><?= $ksh($m['cutting_total']); ?></strong></span>
                <span>Edging: <strong><?= $ksh($m['edging_total']); ?></strong></span>
                <span class="ms-md-auto">Subtotal: <strong>KSh <?= $ksh($m['subtotal']); ?></strong></span>
            </div>
        </section>
    <?php endforeach; ?>

    <?php if ($accessories || $canPick) : ?>
        <section class="cl-material mb-3">
            <div class="cl-material-head">
                <span class="cl-material-name">Accessories</span>
                <?php if ($canPick) : ?>
                    <a href="<?= base_url('jobs/accessories/' . esc($job['slug'], 'url')); ?>" class="btn btn-outline-primary btn-sm ms-auto"><?= $accessories ? 'Change' : 'Add hinges, handles and more'; ?></a>
                <?php endif; ?>
            </div>
            <?= $accessories ? view('partials/accessory_lines', ['accessories' => $accessories]) : ''; ?>
        </section>
    <?php endif; ?>

    <!-- Order total -->
    <div class="row g-3">
        <div class="col-12 col-md-6 ms-md-auto">
            <table class="table table-sm cl-totals mb-0">
                <tr><td>Boards</td><td class="text-end"><?= $ksh($totals['boards']); ?></td></tr>
                <tr><td>Cutting</td><td class="text-end"><?= $ksh($totals['cutting']); ?></td></tr>
                <tr><td>Edging</td><td class="text-end"><?= $ksh($totals['edging']); ?></td></tr>
                <?php if ($totals['accessories'] > 0) : ?><tr><td>Accessories</td><td class="text-end"><?= $ksh($totals['accessories']); ?></td></tr><?php endif; ?>
                <tr class="cl-grand"><td>Grand Total</td><td class="text-end">KSh <?= $ksh($totals['grand']); ?></td></tr>
            </table>
        </div>
    </div>

<?php
    $jobStatus  = (string) ($job['status'] ?? '');
    $reviewNote = match ($jobStatus) {
        'ordered' => 'We are checking your order. It goes into production once we confirm it.',
        'on_hold' => 'Your order is on hold: ' . trim((string) ($job['hold_reason'] ?? '')) . ' We will contact you.',
        default   => '',
    };
    ?>
    <?php if (! empty($invoice) && $jobStatus === 'rejected') : ?>
    <div class="checkout-state checkout-due mt-3">
        <div>
            <div class="checkout-state-title">Order rejected</div>
            <div class="small">We could not accept this order: <?= esc(trim((string) ($job['hold_reason'] ?? ''))); ?> We will contact you about your payment.</div>
        </div>
        <a href="<?= base_url('invoices/job/' . esc($job['slug'], 'url')); ?>" class="btn btn-outline-primary btn-sm">View invoice</a>
    </div>
    <?php elseif (! empty($invoice) && $balance <= 0) : ?>
        <!-- Paid in full: the order is placed (and confirmed once staff have checked it) -->
        <div class="checkout-state checkout-paid mt-3">
            <div>
                <div class="checkout-state-title"><i class="bi bi-check-circle-fill"></i> <?= $jobStatus === 'confirmed' ? 'Order confirmed' : ($jobStatus === 'on_hold' ? 'Order on hold' : 'Order placed'); ?> · Paid</div>
                <div class="small">Invoice <strong><?= esc($invoice['invoice_number']); ?></strong> · KSh <?= $ksh($invoice['total_amount']); ?> paid in full.</div>
                <?php if ($reviewNote !== '') : ?><div class="small mt-1"><?= esc($reviewNote); ?></div><?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= base_url('invoices/job/' . esc($job['slug'], 'url')); ?>" class="btn btn-outline-primary btn-sm">View invoice</a>
                <?php if ($isOwner) : ?><a href="<?= base_url('job-tracker'); ?>" class="btn btn-primary btn-sm"><?= $isSelf ? 'Track my order' : 'Back to jobs'; ?></a><?php endif; ?>
            </div>
        </div>
    <?php elseif (! empty($invoice)) : ?>
        <!-- Checked out, waiting for (the rest of the) payment -->
        <?php $part = (float) $invoice['amount_paid'] > 0; ?>
        <div class="checkout-state checkout-due mt-3">
            <div>
                <div class="checkout-state-title"><i class="bi bi-hourglass-split"></i> <?= $part ? 'Part paid' : 'Awaiting payment'; ?> · Balance KSh <?= $ksh($balance); ?></div>
                <div class="small">
                    Invoice <strong><?= esc($invoice['invoice_number']); ?></strong> · Total KSh <?= $ksh($invoice['total_amount']); ?><?= $part ? ' · Paid KSh ' . $ksh($invoice['amount_paid']) : ''; ?>.
                    <?= $part
                        ? 'Your order is placed; please pay the balance before collection.'
                        : 'Your order is placed once payment is confirmed.'; ?>
                    <?php if ($part && $reviewNote !== '') : ?><div class="mt-1"><?= esc($reviewNote); ?></div><?php endif; ?>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= base_url('invoices/job/' . esc($job['slug'], 'url')); ?>" class="btn btn-outline-primary btn-sm">View invoice</a>
                <?php if ($isOwner) : ?>
                    <a href="<?= base_url('invoices/job/' . esc($job['slug'], 'url')); ?>#pay" class="btn btn-success">Pay now</a>
                <?php endif; ?>
            </div>
        </div>
    <?php elseif ($isOwner) : ?>
        <!-- Billing details: required for checkout, copied onto the invoice -->
        <?php
        $hasBilling = \App\Controllers\OptimizeController::billingComplete($billing);
        $bv = fn ($f) => esc(old($f, $billingForm[$f] ?? ''), 'attr');
        ?>
        <div class="p-3 border rounded bg-white mt-3" id="billing">
            <?php if ($hasBilling) : ?>
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div class="small">
                        <div class="fw-semibold mb-1">Invoice to</div>
                        <?= esc($billing['customer_name']); ?> · <?= esc($billing['phone']); ?> · <?= esc($billing['email']); ?><br>
                        <?= esc($billing['physical_address']); ?>, <?= esc($billing['postal_address']); ?>
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#billing-form">Change</button>
                </div>
            <?php else : ?>
                <div class="fw-semibold mb-1">Billing details</div>
                <p class="small text-muted mb-2">Add who the invoice is for before checking out. You only need to do this once.</p>
            <?php endif; ?>
            <form action="<?= base_url('update_address'); ?>" method="post" id="billing-form" class="<?= $hasBilling ? 'collapse mt-3' : ''; ?>">
                <?= csrf_field(); ?>
                <input type="hidden" name="job_slug" value="<?= esc($job['slug'], 'attr'); ?>">
                <div class="row g-2">
                    <div class="col-md-4"><label class="form-label small mb-1" for="b-name">Name or company</label>
                        <input type="text" name="customer_name" id="b-name" class="form-control form-control-sm" maxlength="255" value="<?= $bv('customer_name'); ?>" required></div>
                    <div class="col-md-4"><label class="form-label small mb-1" for="b-phone">Phone</label>
                        <input type="tel" name="phone" id="b-phone" class="form-control form-control-sm" maxlength="50" value="<?= $bv('phone'); ?>" required></div>
                    <div class="col-md-4"><label class="form-label small mb-1" for="b-email">Email</label>
                        <input type="email" name="email" id="b-email" class="form-control form-control-sm" maxlength="255" value="<?= $bv('email'); ?>" required></div>
                    <div class="col-md-6"><label class="form-label small mb-1" for="b-physical">Physical address</label>
                        <input type="text" name="physical_address" id="b-physical" class="form-control form-control-sm" maxlength="255" value="<?= $bv('physical_address'); ?>" required></div>
                    <div class="col-md-6"><label class="form-label small mb-1" for="b-postal">Postal address</label>
                        <input type="text" name="postal_address" id="b-postal" class="form-control form-control-sm" maxlength="255" value="<?= $bv('postal_address'); ?>" required></div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm mt-2">Save billing details</button>
            </form>
        </div>

        <!-- Checkout: the server works the prices out again; nothing priced here is sent -->
        <form action="<?= base_url('/invoices/store'); ?>" method="POST" class="mt-3" id="order-form">
            <?= csrf_field(); ?>
            <input type="hidden" name="job_slug" value="<?= esc($job['slug'], 'attr'); ?>">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 border rounded bg-white">
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="confirmOrder" name="confirm_order" value="1">
                    <label class="form-check-label" for="confirmOrder">I confirm that the above details are correct.</label>
                    <div id="confirmWarning" class="text-danger small mt-1" style="display:none;">Please confirm before proceeding.</div>
                </div>
                <button type="submit" class="btn btn-success" <?= $hasBilling ? '' : 'disabled'; ?>><i class="bi bi-cart-check"></i> Checkout</button>
            </div>
            <p class="small text-muted mt-2 mb-0"><?= $hasBilling
                ? 'Checkout gives you an invoice to pay. Your order is placed once payment is confirmed.'
                : 'Save your billing details above to check out.'; ?></p>
        </form>
    <?php else : ?>
        <div class="p-3 border rounded bg-white mt-3 small text-muted">Not checked out yet. Only the customer or their salesperson can check it out.</div>
    <?php endif; ?>
</div>

<script>
(function () {
    const form = document.getElementById('order-form');
    if (!form) return;
    form.addEventListener('submit', function (e) {
        const ok = document.getElementById('confirmOrder').checked;
        document.getElementById('confirmWarning').style.display = ok ? 'none' : 'block';
        if (!ok) { e.preventDefault(); return; }
        form.querySelector('button[type="submit"]').disabled = true; // one click, one order
        if (window.KbmLoader) window.KbmLoader.show('order');
    });
})();
</script>
<?= $this->endSection(); ?>
