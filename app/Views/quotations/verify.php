<?php
/**
 * Public quotation check (QuotationController::verify). Stand-alone page: no login,
 * no client details. $status: valid | expired | superseded | unknown.
 */
$ksh = fn ($v) => number_format((float) $v, 2);
$badge = [
    'valid'      => ['Valid', 'bg-success', 'This quotation was issued by ' . esc(company()->name) . ' and its prices still hold.'],
    'expired'    => ['Expired', 'bg-secondary', 'This quotation is genuine but its prices no longer hold. Ask for a new quotation.'],
    'superseded' => ['Replaced', 'bg-warning text-dark', 'This quotation is genuine but a newer one exists for the same job (the pieces or prices changed).'],
    'unknown'    => ['Not found', 'bg-danger', 'No quotation matches this link. The document may have been changed or the link mistyped.'],
][$status];
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Quotation check | <?= esc(company()->name); ?></title>
    <link rel="shortcut icon" href="<?= esc(company()->faviconUrl(), 'attr'); ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset('assets/vendor/bootstrap-5.3.3/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/brand.css'); ?>">
</head>
<body class="bg-light">
<main class="container py-4" style="max-width: 560px;">
    <div class="text-center mb-3">
        <img src="<?= esc(company()->logoUrl(), 'attr'); ?>" alt="<?= esc(company()->name, 'attr'); ?>" style="height: 48px;">
    </div>
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h1 class="h5 mb-0">Quotation check</h1>
                <span class="fw-bold"><?= $badge[0]; ?></span>
            </div>
            <p class="small mb-3"><?= $badge[2]; ?></p>

            <?php if ($quote) : ?>
                <table class="table table-sm mb-3">
                    <tr><th class="fw-normal text-muted">Quote No</th><td class="text-end fw-semibold"><?= esc($quote['quote_number']); ?></td></tr>
                    <tr><th class="fw-normal text-muted">Job reference</th><td class="text-end">#<?= esc($job['ref_number'] ?? $job['id']); ?></td></tr>
                    <tr><th class="fw-normal text-muted">Issued</th><td class="text-end"><?= esc(date('j M Y', strtotime($quote['created_at']))); ?></td></tr>
                    <tr><th class="fw-normal text-muted">Valid until</th><td class="text-end"><?= esc(date('j M Y', strtotime($quote['valid_until']))); ?></td></tr>
                    <tr><th class="fw-normal text-muted">Sheets / panels</th><td class="text-end"><?= (int) $quote['sheets']; ?> / <?= (int) $quote['panels']; ?></td></tr>
                    <tr><th class="fw-normal text-muted">Boards</th><td class="text-end"><?= $ksh($quote['board_cost']); ?></td></tr>
                    <tr><th class="fw-normal text-muted">Cutting</th><td class="text-end"><?= $ksh($quote['cutting_cost']); ?></td></tr>
                    <tr><th class="fw-normal text-muted">Edging</th><td class="text-end"><?= $ksh($quote['edging_cost']); ?></td></tr>
                    <?php if ((float) $quote['accessory_cost'] > 0) : ?><tr><th class="fw-normal text-muted">Accessories</th><td class="text-end"><?= $ksh($quote['accessory_cost']); ?></td></tr><?php endif; ?>
                    <tr class="fs-5"><th>Total (KSh)</th><td class="text-end fw-bold" style="color: var(--kbm-primary-text);"><?= $ksh($quote['total_amount']); ?></td></tr>
                </table>
                <p class="small text-muted mb-0">Compare these figures with the printed quotation. If any differ, the copy has been changed.</p>
            <?php endif; ?>
        </div>
    </div>
    <p class="text-center small text-muted mt-3 mb-0">
        <?= esc(company()->name); ?><br><?= esc(company()->contactLine()); ?>
    </p>
</main>
</body>
</html>
