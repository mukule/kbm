<?= $this->extend('layout'); ?>
<?= $this->section('content'); ?>

<div class="container p-0 mt-2">
    <?= $this->include('partials/messages'); ?>

    <div class="content bg-white p-4 mb-3 rounded shadow-sm">
        <div class="row justify-content-center">
            <div class="col-md-6 mb-4 mb-md-0 border-end">
                <div class="text-center px-3">
                    <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
                    <h2 class="mt-3 fw-bold">Order Confirmed!</h2>
                    <p class="text-muted mt-2">
                        Thank you for your order. We’ve received your order, we are working on it and will update the progress and status via email.
                    </p>

                    <div class="mt-5">
                        <a href="<?= base_url('jobs'); ?>" class="btn btn-outline-primary">
                            <i class="bi bi-house-door"></i> Back to Jobs
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 px-4">
                <h5 class="mb-3">Order Summary</h5>
                <hr>
                <p><strong>Job:</strong> <?= esc($job['name'] ?? 'N/A'); ?></p>
                <p><strong>Job ID:</strong>#<?= esc($job['id'] ?? 'N/A'); ?></p>
                <p><strong>Total Boards:</strong> <?= esc($total_boards ?? 0); ?></p>

                <?php if (!empty($board_summary)): ?>
                    <ul class="list-group mb-3">
                        <?php foreach ($board_summary as $board): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?= esc($board['name']) ?>
                                <span class="badge bg-primary rounded-pill"><?= esc($board['count']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <p><strong>Order ID:</strong> <?= esc($order_id ?? 'N/A'); ?></p>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>
