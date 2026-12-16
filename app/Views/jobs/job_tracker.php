<?= $this->extend('layout'); ?>

<?= $this->section('styles'); ?>
<link rel="stylesheet" href="<?= asset('assets/css/order.css'); ?>">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
/**
 * My Orders (PaymentsController::jobTracker): the customer's placed orders (invoice part
 * paid or paid), with what is still owed and how far production has got.
 * A piece is done once it is cut and, if it has edging, edged (get_jobs_progress).
 */
$ksh  = fn ($v) => number_format((float) $v, 2);
$slug = fn ($o) => esc($o['slug'], 'url');
?>
<div class="container p-2 p-md-3 mt-2 order-page">
    <?= $this->include('partials/messages'); ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0 orders-heading">My Orders</h2>
        <a href="<?= base_url('jobs'); ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> My Jobs</a>
    </div>

    <?php if (empty($orders)) : ?>
        <div class="order-card text-center py-5">
            <i class="bi bi-card-checklist fs-2 text-muted"></i>
            <p class="mb-1 mt-2 fw-semibold">No orders yet</p>
            <p class="text-muted mb-3">An order is placed once you pay its invoice. Check out a job to get one.</p>
            <a href="<?= base_url('jobs'); ?>" class="btn btn-primary btn-sm">Go to my jobs</a>
        </div>
    <?php else : ?>
        <?php foreach ($orders as $o) :
            $p     = $o['progress'];
            $total = (int) $p['total_projects'];
            $done  = (int) $p['fully_complete_projects'];
            $pct   = (int) floor((float) $p['progress_percentage']);
            if ($o['status'] === 'on_hold') {
                $stage = 'On hold';
            } elseif ($o['status'] === 'rejected') {
                $stage = 'Rejected';
            } elseif ($o['status'] === 'ordered') {
                $stage = 'Being checked';
            } elseif ($total === 0) {
                $stage = 'Confirmed'; // accessories only: nothing to cut
            } elseif ($done >= $total) {
                $stage = 'Complete';
            } elseif ($p['completed_projects'] > 0 || $p['edged_projects'] > 0) {
                $stage = 'In production';
            } else {
                $stage = 'Queued'; // confirmed, waiting its turn in production
            }
            $owing = $o['balance'] > 0 && $o['status'] !== 'rejected';
        ?>
            <div class="order-card mb-3">
                <div class="order-card-head">
                    <div class="min-w-0">
                        <a href="<?= base_url('projects/cutting_list/' . $slug($o)); ?>" class="order-card-name"><?= esc($o['name']); ?></a>
                        <div class="order-card-meta">
                            <?php if (! empty($o['ref_number'])) : ?>Ref #<?= esc($o['ref_number']); ?> · <?php endif; ?>
                            Invoice <?= esc($o['invoice_number']); ?> · <?= esc(date('j M Y', strtotime((string) $o['invoice_date']))); ?>
                        </div>
                    </div>
                    <div class="order-card-stage <?= $stage === 'Complete' ? 'is-complete' : ''; ?>"><?= $stage; ?></div>
                </div>

                <?php if ($o['status'] === 'on_hold') : ?>
                    <p class="small mb-2">On hold: <?= esc(trim((string) ($o['hold_reason'] ?? ''))); ?> We will contact you.</p>
                <?php elseif ($o['status'] === 'rejected') : ?>
                    <p class="small mb-2">We could not accept this order: <?= esc(trim((string) ($o['hold_reason'] ?? ''))); ?> We will contact you about your payment.</p>
                <?php elseif ($o['status'] === 'ordered') : ?>
                    <p class="small text-muted mb-2">We are checking your order. It goes into production once we confirm it.</p>
                <?php elseif ($stage === 'Confirmed') : ?>
                    <p class="small text-muted mb-2">Your order is confirmed. We will contact you when it is ready.</p>
                <?php elseif ($stage === 'Queued') : ?>
                    <p class="small text-muted mb-2">Your order is confirmed and queued for production.</p>
                <?php endif; ?>

                <dl class="order-card-money">
                    <div><dt>Total</dt><dd>KSh <?= $ksh($o['total_amount']); ?></dd></div>
                    <div><dt>Paid</dt><dd>KSh <?= $ksh($o['amount_paid']); ?></dd></div>
                    <div><dt>Balance</dt><dd class="<?= $owing ? 'is-owing' : ''; ?>"><?= $owing ? 'KSh ' . $ksh($o['balance']) : ($o['status'] === 'rejected' ? '-' : 'Paid in full'); ?></dd></div>
                </dl>

                <?php if ($total > 0) : ?>
                <div class="order-card-progress">
                    <div class="d-flex justify-content-between small mb-1">
                        <span>Production: <strong><?= $done; ?> of <?= $total; ?></strong> pieces done</span>
                        <span><?= $pct; ?>%</span>
                    </div>
                    <div class="progress" style="height: 8px;" role="progressbar" aria-label="Production progress"
                         aria-valuenow="<?= $pct; ?>" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: <?= $pct; ?>%;"></div>
                    </div>
                    <div class="order-card-steps">
                        Cut <?= (int) $p['completed_projects']; ?> / <?= $total; ?>
                        <?php if ($p['needs_edging'] > 0) : ?> · Edged <?= (int) $p['edged_projects']; ?> / <?= (int) $p['needs_edging']; ?><?php endif; ?>
                    </div>
                </div>

                <?php endif; ?>
                <div class="order-card-actions">
                    <a href="<?= base_url('projects/cutting_list/' . $slug($o)); ?>" class="btn btn-outline-primary btn-sm">View order</a>
                    <a href="<?= base_url('invoices/job/' . $slug($o)); ?>" class="btn btn-outline-secondary btn-sm">Invoice</a>
                    <?php if ($owing) : ?>
                        <a href="<?= base_url('invoices/job/' . $slug($o)); ?>#pay" class="btn btn-success btn-sm">Pay balance</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?= $this->endSection(); ?>
