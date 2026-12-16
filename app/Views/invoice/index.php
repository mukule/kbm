<?= $this->extend('layout'); ?>

<?= $this->section('styles'); ?>
<link rel="stylesheet" href="<?= asset('assets/css/order.css'); ?>">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
/**
 * Invoice page (OptimizeController::invoicePage). Amounts are the ones saved when the order
 * was placed. Only the job's owner can pay or change the billing address. Finance uses its own
 * page (admin/finance_invoice), where manual payments are recorded.
 */
$ksh     = fn ($v) => number_format((float) $v, 2);
$num     = fn ($v) => \App\Libraries\LayoutSheet::num($v);
$status  = \App\Models\InvoiceModel::statusLabel($invoice['status']);
$live    = ($payments['mode'] ?? 'test') === 'live';
$paybill = trim((string) ($payments['paybill'] ?? ''));
$maxPay  = (int) ceil($balance);
$isSelf  = (int) $job['created_by'] === (int) session()->get('user_id'); // else sales, acting for the customer
$canEditBill = $isOwner && \App\Models\InvoiceModel::billingEditable($invoice);
// Pay now was refused because the invoice has no billing details yet: show the form errors.
$billErr = $needsBilling && session()->getFlashdata('billing_required');
?>
<div class="container-fluid p-2 p-md-3 mt-2 order-page">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
        <a href="<?= base_url('projects/cutting_list/' . esc($job['slug'], 'url')); ?>" class="btn btn-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Order
        </a>
        <h2 class="mb-0 order-title">Invoice <?= esc($invoice['invoice_number']); ?> <span class="inv-status-text">· <?= esc($status); ?></span></h2>
        <a href="<?= base_url('invoices/generate_invoice/' . esc($job['slug'], 'url')); ?>" class="btn btn-outline-primary btn-sm" target="_blank">
            <i class="bi bi-file-earmark-pdf"></i> Download Invoice
        </a>
    </div>

    <?= $this->include('partials/messages'); ?>

    <?php if (! $live && $isOwner && $balance > 0) : ?>
        <div class="alert alert-warning py-2 small"><i class="bi bi-cone-striped me-1"></i>
            Payments are in <strong>test mode</strong>: M-Pesa will ask for <strong>KSh <?= (int) $payments['test_amount']; ?></strong>, and that payment settles the invoice in full.</div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="cl-box mb-3">
                <div class="cl-box-title"><?= esc($job['name']); ?></div>
                <div class="row g-0">
                    <div class="col-12 col-md-6">
                        <dl class="cl-dl">
                            <dt>Invoice No</dt><dd><?= esc($invoice['invoice_number']); ?></dd>
                            <dt>Date</dt><dd><?= esc(date('j M Y', strtotime($invoice['created_at']))); ?></dd>
                            <dt>Status</dt><dd><?= esc($status); ?></dd>
                            <dt>Job Reference</dt><dd>#<?= esc($info['ref']); ?></dd>
                        </dl>
                    </div>
                    <div class="col-12 col-md-6">
                        <dl class="cl-dl">
                            <dt>Bill To</dt><dd><?= esc($billTo['name']); ?></dd>
                            <dt>Phone</dt><dd><?= esc($billTo['phone']); ?></dd>
                            <dt>Email</dt><dd><?= esc($billTo['email']); ?></dd>
                            <dt>Address</dt><dd><?= esc($billTo['address'] !== '' ? $billTo['address'] : '-'); ?></dd>
                        </dl>
                    </div>
                </div>
            </div>

            <?php if ($materials) : ?>
                <div class="table-responsive mb-2">
                    <table class="table table-sm cl-table mb-0 bg-white">
                        <thead>
                            <tr>
                                <th>Material</th>
                                <th class="text-end">Sheets</th>
                                <th class="text-end">Price / Sheet</th>
                                <th class="text-end d-none d-md-table-cell">Discount</th>
                                <th class="text-end d-none d-md-table-cell">Boards</th>
                                <th class="text-end d-none d-md-table-cell">Cutting</th>
                                <th class="text-end d-none d-md-table-cell">Edging</th>
                                <th class="text-end">Amount (KSh)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($materials as $m) : ?>
                                <tr>
                                    <td>
                                        <span class="fw-semibold"><?= esc($m['name']); ?></span>
                                        <?php if ($m['code'] !== '') : ?><span class="badge bg-secondary"><?= esc($m['code']); ?></span><?php endif; ?>
                                        <div class="text-muted small"><?= esc($num($m['length'])); ?> × <?= esc($num($m['width'])); ?> mm<?= $m['thickness'] !== '' ? ', ' . esc($m['thickness']) . ' mm' : ''; ?></div>
                                    </td>
                                    <td class="text-end"><?= (int) $m['sheets']; ?></td>
                                    <td class="text-end"><?= $ksh($m['board_price']); ?></td>
                                    <td class="text-end d-none d-md-table-cell"><?= $m['board_discount'] > 0 ? esc($num($m['board_discount'])) . '% (' . $ksh($m['board_discount_amount']) . ')' : '-'; ?></td>
                                    <td class="text-end d-none d-md-table-cell"><?= $ksh($m['board_total']); ?></td>
                                    <td class="text-end d-none d-md-table-cell"><?= $ksh($m['cutting_total']); ?></td>
                                    <td class="text-end d-none d-md-table-cell"><?= $ksh($m['edging_total']); ?></td>
                                    <td class="text-end fw-semibold"><?= $ksh($m['subtotal']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="small text-muted mb-3">Full piece list: <a href="<?= base_url('projects/cutting_list/' . esc($job['slug'], 'url')); ?>">order page</a>. Every sheet used is charged in full; offcuts belong to the customer.</p>
            <?php endif; ?>

            <?php if ($accessories) : ?><div class="mb-3"><?= view('partials/accessory_lines', ['accessories' => $accessories]); ?></div><?php endif; ?>

            <div class="row">
                <div class="col-12 col-md-7 ms-md-auto">
                    <table class="table table-sm cl-totals mb-2">
                        <tr><td>Boards</td><td class="text-end"><?= $ksh($totals['boards']); ?></td></tr>
                        <tr><td>Cutting</td><td class="text-end"><?= $ksh($totals['cutting']); ?></td></tr>
                        <tr><td>Edging</td><td class="text-end"><?= $ksh($totals['edging']); ?></td></tr>
                        <?php if ($totals['accessories'] > 0) : ?><tr><td>Accessories</td><td class="text-end"><?= $ksh($totals['accessories']); ?></td></tr><?php endif; ?>
                        <tr class="cl-grand"><td>Total</td><td class="text-end">KSh <?= $ksh($totals['grand']); ?></td></tr>
                        <tr><td>Paid</td><td class="text-end"><?= $ksh($paid); ?></td></tr>
                        <tr class="fw-bold"><td>Balance due</td><td class="text-end <?= $balance > 0 ? 'text-danger' : ''; ?>">KSh <?= $ksh($balance); ?></td></tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <?php if (($job['status'] ?? '') === 'rejected') : ?>
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <h3 class="h6 mb-1">Order rejected</h3>
                        <p class="small mb-0">We could not accept this order: <?= esc(trim((string) ($job['hold_reason'] ?? ''))); ?> We will contact you about your payment.</p>
                    </div>
                </div>
            <?php elseif ($balance <= 0) : ?>
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body text-center">
                        <i class="bi bi-check-circle-fill text-success fs-2"></i>
                        <h3 class="h6 mt-2 mb-1">Paid in full</h3>
                        <p class="small text-muted mb-2"><?= match ($job['status'] ?? '') {
                            'confirmed' => 'Thank you. Your order is confirmed.',
                            'on_hold'   => 'Thank you. Your order is on hold: ' . esc(trim((string) ($job['hold_reason'] ?? ''))) . ' We will contact you.',
                            default     => 'Thank you. Your order is placed; we will confirm it once we have checked it.',
                        }; ?></p>
                        <?php if ($isOwner) : ?><a href="<?= base_url('job-tracker'); ?>" class="btn btn-primary btn-sm"><?= $isSelf ? 'Track my orders' : 'Back to jobs'; ?></a><?php endif; ?>
                    </div>
                </div>
            <?php elseif ($isOwner) : ?>
                <div class="card border-0 shadow-sm mb-3" id="pay">
                    <div class="card-body">
                        <h3 class="h6 fw-semibold mb-2">Pay with M-Pesa</h3>
                        <p class="small text-muted mb-2">Your order is placed once payment is confirmed.</p>
                        <?php if ($paybill !== '') : ?>
                            <ol class="small ps-3 mb-3">
                                <li>Paybill <strong><?= esc($paybill); ?></strong></li>
                                <li>Account number <strong><?= esc($invoice['invoice_number']); ?></strong></li>
                                <li>Amount <strong>KSh <?= $ksh($balance); ?></strong></li>
                            </ol>
                            <p class="small text-muted mb-2">Or get a payment request on your phone:</p>
                        <?php endif; ?>
                        <?php if ($payPending) : ?>
                            <div class="alert alert-info small py-2 d-flex align-items-center gap-2" id="pay-waiting" role="status"
                                 data-url="<?= base_url('payments/status/' . (int) $invoice['id']); ?>">
                                <span class="spinner-border spinner-border-sm flex-shrink-0" aria-hidden="true"></span>
                                <span>Waiting for M-Pesa. <?= $isSelf ? 'Enter your PIN on your phone' : 'The client enters their PIN on their phone'; ?>; this page updates when the payment is confirmed.</span>
                            </div>
                        <?php elseif ($payFailed) : ?>
                            <div class="alert alert-warning small py-2" role="status">
                                Your last M-Pesa request didn't go through: <?= esc(rtrim($payFailed, '. ')); ?>. You can try again below.
                            </div>
                        <?php endif; ?>
                        <form action="<?= base_url('payments/process'); ?>" method="post" id="pay-form" novalidate<?= $needsBilling ? ' data-needs-billing="1"' : ''; ?>>
                            <?= csrf_field(); ?>
                            <input type="hidden" name="invoice_id" value="<?= (int) $invoice['id']; ?>">
                            <div class="mb-2">
                                <label for="phone" class="form-label small mb-1">M-Pesa phone number</label>
                                <input type="tel" name="phone" id="phone" class="form-control form-control-sm" placeholder="e.g. 0712 345 678"
                                       pattern="^(?:\+?254|0)?[17]\d{8}$" value="<?= esc(old('phone', $payPhone), 'attr'); ?>" autocomplete="tel" required>
                                <div class="invalid-feedback">Enter a valid Safaricom number.</div>
                                <?php if ($payPhone !== '' && old('phone') === null) : ?>
                                    <div class="form-text"><?= $isSelf ? 'From your profile.' : 'The client\'s number: the request goes to their phone.'; ?> Change it to pay from another number.</div>
                                <?php endif; ?>
                            </div>
                            <div class="mb-3">
                                <label for="amount" class="form-label small mb-1">Amount (KSh)</label>
                                <?php if ($live) : ?>
                                    <input type="number" name="amount" id="amount" class="form-control form-control-sm" min="1" max="<?= $maxPay; ?>" step="1" value="<?= $maxPay; ?>" required>
                                    <div class="form-text">Whole shillings. Pay the full balance or part of it.</div>
                                <?php else : ?>
                                    <input type="text" id="amount" class="form-control form-control-sm" value="<?= (int) $payments['test_amount']; ?> (test mode)" readonly>
                                <?php endif; ?>
                            </div>
                            <button type="submit" class="btn btn-success btn-sm w-100">Pay now via M-Pesa</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm mb-3" id="billing">
                <div class="card-body">
                    <h3 class="h6 fw-semibold mb-2">Billing details</h3>
                    <?php if ($isOwner) : ?>
                        <?php if ($canEditBill) : ?>
                            <p class="small text-muted mb-2">Saving also updates this invoice.</p>
                        <?php else : ?>
                            <p class="small text-muted mb-2">This invoice has a payment on it, so it keeps the details shown above. Changes you save here go on your next invoices.</p>
                        <?php endif; ?>
                        <div class="alert alert-danger small py-2<?= $billErr ? '' : ' d-none'; ?>" id="billing-alert" role="alert">
                            Add your billing details and save them before paying: they go on your invoice.
                        </div>
                        <form action="<?= base_url('update_address'); ?>" method="post" id="billing-form" novalidate<?= $billErr ? ' data-show-errors="1"' : ''; ?>>
                            <?= csrf_field(); ?>
                            <input type="hidden" name="job_slug" value="<?= esc($job['slug'], 'attr'); ?>">
                            <div class="mb-2">
                                <label class="form-label small mb-1" for="b-name">Name</label>
                                <input type="text" name="customer_name" id="b-name" class="form-control form-control-sm" value="<?= esc($billingForm['customer_name'] ?? '', 'attr'); ?>" required>
                                <div class="invalid-feedback">Enter the name or company the invoice is for.</div>
                            </div>
                            <div class="row g-2">
                                <div class="col-sm-6 mb-2">
                                    <label class="form-label small mb-1" for="b-phone">Phone</label>
                                    <input type="text" name="phone" id="b-phone" class="form-control form-control-sm" value="<?= esc($billingForm['phone'] ?? '', 'attr'); ?>" required>
                                    <div class="invalid-feedback">Enter a phone number.</div>
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <label class="form-label small mb-1" for="b-email">Email</label>
                                    <input type="email" name="email" id="b-email" class="form-control form-control-sm" value="<?= esc($billingForm['email'] ?? '', 'attr'); ?>" required>
                                    <div class="invalid-feedback">Enter a valid email address.</div>
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <label class="form-label small mb-1" for="b-postal">Postal address</label>
                                    <input type="text" name="postal_address" id="b-postal" class="form-control form-control-sm" value="<?= esc($billingForm['postal_address'] ?? '', 'attr'); ?>" required>
                                    <div class="invalid-feedback">Enter a postal address.</div>
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <label class="form-label small mb-1" for="b-physical">Physical address</label>
                                    <input type="text" name="physical_address" id="b-physical" class="form-control form-control-sm" value="<?= esc($billingForm['physical_address'] ?? '', 'attr'); ?>" required>
                                    <div class="invalid-feedback">Enter a physical address.</div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-outline-primary btn-sm w-100">Save billing details</button>
                        </form>
                    <?php else : ?>
                        <p class="small mb-0"><?= esc($billTo['name']); ?><br><?= esc($billTo['address'] !== '' ? $billTo['address'] : 'No address given'); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <p class="small text-muted"><i class="bi bi-qr-code me-1"></i>The PDF has a QR code anyone can scan to check this invoice's amount and payment status.</p>
        </div>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('pay-form');
    var bill = document.getElementById('billing-form');

    // Billing form: mark only the fields with a problem (no green ticks), and clear each as it is fixed.
    function markBilling() {
        bill.querySelectorAll('input:not([type=hidden])').forEach(function (i) {
            i.classList.toggle('is-invalid', !i.checkValidity());
        });
        return bill.checkValidity();
    }
    if (bill) {
        bill.addEventListener('submit', function (e) { if (!markBilling()) e.preventDefault(); });
        bill.addEventListener('input', function (e) {
            if (e.target.classList.contains('is-invalid')) e.target.classList.toggle('is-invalid', !e.target.checkValidity());
        });
        if (bill.dataset.showErrors) markBilling(); // Pay now was refused by the server
    }

    if (!form) return;
    form.addEventListener('submit', function (e) {
        // The invoice needs saved billing details before it can be paid.
        if (form.dataset.needsBilling && bill) {
            e.preventDefault();
            markBilling();
            document.getElementById('billing-alert').classList.remove('d-none');
            document.getElementById('billing').scrollIntoView({ behavior: 'smooth', block: 'start' });
            var first = bill.querySelector(':invalid') || bill.querySelector('button[type="submit"]');
            setTimeout(function () { first.focus({ preventScroll: true }); }, 400);
            return;
        }
        var phone = document.getElementById('phone');
        phone.value = phone.value.replace(/[\s-]+/g, ''); // "0712 345 678" is fine too
        phone.classList.toggle('is-invalid', !phone.checkValidity());
        if (!form.checkValidity()) { e.preventDefault(); return; }
        form.querySelector('button[type="submit"]').disabled = true;
    });
})();

// After "Pay now": wait (up to 3 minutes) for Safaricom's confirmation, then reload.
(function () {
    var box = document.getElementById('pay-waiting');
    if (!box) return;
    var tries = 0, text = box.querySelector('span:last-child');
    var timer = setInterval(function () {
        if (++tries > 45) { // ~3 minutes
            clearInterval(timer);
            box.classList.replace('alert-info', 'alert-warning');
            box.querySelector('.spinner-border').remove();
            text.textContent = 'No confirmation yet. If you paid, it will show here shortly; otherwise try again.';
            return;
        }
        fetch(box.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d || d.status === 'pending' || d.status === 'processing') return;
                clearInterval(timer);
                location.reload();
            })
            .catch(function () {});
    }, 4000);
})();
</script>
<?= $this->endSection(); ?>
