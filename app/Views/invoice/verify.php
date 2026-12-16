<?php
/**
 * Public invoice check (QuotationController::verifyInvoice). Stand-alone page: no login,
 * no client details; only what is needed to compare with the paper copy.
 */
$ksh = fn ($v) => number_format((float) $v, 2);
$c = company();
if ($invoice) {
    $paid = (float) $invoice['amount_paid'];
    $balance = max(0, round((float) $invoice['total_amount'] - $paid, 2));
    $badge = [
        'paid'           => ['Paid', 'bg-success', 'This invoice was issued by ' . $c->name . ' and has been paid in full.'],
        'partially_paid' => ['Part paid', 'bg-warning text-dark', 'This invoice was issued by ' . $c->name . '. Part of it has been paid.'],
        'cancelled'      => ['Cancelled', 'bg-danger', 'This invoice was issued by ' . $c->name . ' but has been cancelled and replaced. Do not pay it.'],
    ][$invoice['status']] ?? ['Unpaid', 'bg-secondary', 'This invoice was issued by ' . $c->name . ' and has not been paid yet.'];
} else {
    $badge = ['Not found', 'bg-danger', 'No invoice matches this link. The document may have been changed or the link mistyped.'];
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Invoice check | <?= esc($c->name); ?></title>
    <link rel="shortcut icon" href="<?= esc($c->faviconUrl(), 'attr'); ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset('assets/vendor/bootstrap-5.3.3/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/brand.css'); ?>">
</head>
<body class="bg-light">
<main class="container py-4" style="max-width: 560px;">
    <div class="text-center mb-3">
        <img src="<?= esc($c->logoUrl(), 'attr'); ?>" alt="<?= esc($c->name, 'attr'); ?>" style="height: 48px;">
    </div>
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h1 class="h5 mb-0">Invoice check</h1>
                <span class="fw-bold"><?= esc($badge[0]); ?></span>
            </div>
            <p class="small mb-3"><?= esc($badge[2]); ?></p>
            <?php if ($invoice) : ?>
                <table class="table table-sm mb-3">
                    <tr><th class="fw-normal text-muted">Invoice No</th><td class="text-end fw-semibold"><?= esc($invoice['invoice_number']); ?></td></tr>
                    <tr><th class="fw-normal text-muted">Job reference</th><td class="text-end">#<?= esc($job['ref_number'] ?? $job['id']); ?></td></tr>
                    <tr><th class="fw-normal text-muted">Issued</th><td class="text-end"><?= esc(date('j M Y', strtotime($invoice['created_at']))); ?></td></tr>
                    <tr><th class="fw-normal text-muted">Boards</th><td class="text-end"><?= $ksh($invoice['board_cost']); ?></td></tr>
                    <tr><th class="fw-normal text-muted">Cutting</th><td class="text-end"><?= $ksh($invoice['cutting_cost']); ?></td></tr>
                    <tr><th class="fw-normal text-muted">Edging</th><td class="text-end"><?= $ksh($invoice['edging_cost']); ?></td></tr>
                    <?php if ((float) $invoice['accessory_cost'] > 0) : ?><tr><th class="fw-normal text-muted">Accessories</th><td class="text-end"><?= $ksh($invoice['accessory_cost']); ?></td></tr><?php endif; ?>
                    <tr class="fs-5"><th>Total (KSh)</th><td class="text-end fw-bold" style="color: var(--kbm-primary-text);"><?= $ksh($invoice['total_amount']); ?></td></tr>
                    <tr><th class="fw-normal text-muted">Paid</th><td class="text-end"><?= $ksh($paid); ?></td></tr>
                    <tr><th class="fw-normal text-muted">Balance due</th><td class="text-end fw-semibold"><?= $ksh($balance); ?></td></tr>
                </table>
                <p class="small text-muted mb-0">Compare these figures with the printed invoice. If any differ, the copy has been changed.</p>
            <?php endif; ?>
        </div>
    </div>
    <p class="text-center small text-muted mt-3 mb-0">
        <?= esc($c->name); ?><br><?= esc($c->contactLine()); ?>
    </p>
</main>
</body>
</html>
