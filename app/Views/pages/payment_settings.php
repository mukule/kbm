<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<?php
    $errors = session()->getFlashdata('errors') ?? [];
    $mode = old('mode', $row['mode']);
    $live = $row['mode'] === 'live';
?>
<div class="container-fluid p-0 mt-4" style="max-width: 820px;">
    <h1 class="h3 mb-3 text-gray-800"><?= esc($title); ?></h1>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success"><?= esc(session()->getFlashdata('success')); ?></div>
    <?php endif; ?>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= esc($error); ?></div>
    <?php endforeach; ?>

    <div class="alert <?= $live ? 'alert-success' : 'alert-warning'; ?> d-flex align-items-center">
        <i class="fas <?= $live ? 'fa-check-circle' : 'fa-flask'; ?> fa-lg mr-3"></i>
        <div>
            <?php if ($live): ?>
                <strong>Live.</strong> Customers are charged the real invoice amount.
            <?php else: ?>
                <strong>Test mode.</strong> Every M-Pesa request is for <strong>KSh <?= (int) $row['test_amount']; ?></strong>, whatever the invoice says.
                A successful test payment counts as paying the invoice in full, so the order is placed as it would be for real (staff then confirm it).
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Payment confirmations</h6></div>
        <div class="card-body small">
            <?php if ($callback) : ?>
                <p class="mb-2"><i class="fas fa-check-circle text-success mr-1"></i>
                    Safaricom sends payment results to <code><?= esc($callback['base']); ?>/payments/notify</code>
                    <?= $callback['source'] === 'ngrok' ? '(the ngrok tunnel running on this computer)' : '(CALLBACK_BASE_URL)'; ?>.</p>
                <?php if ($callback['source'] === 'ngrok') : ?>
                    <p class="mb-0 text-muted">Keep ngrok running while testing. Its address changes each time it restarts; the app picks up the new one by itself.</p>
                <?php endif; ?>
            <?php else : ?>
                <p class="mb-2"><i class="fas fa-exclamation-triangle text-danger mr-1"></i>
                    <strong>No public address.</strong> Safaricom cannot confirm payments, so M-Pesa requests are switched off.</p>
                <p class="mb-0 text-muted">To test on this computer, run <code>start-ngrok.bat</code> in the project folder (or <code>ngrok http 8080</code>) and reload this page.
                    On a live server, set <code>CALLBACK_BASE_URL</code> in <code>.env</code> to the site&#39;s https address.</p>
            <?php endif; ?>
        </div>
    </div>

    <form action="<?= base_url('payment-settings'); ?>" method="post">
        <?= csrf_field(); ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">M-Pesa</h6></div>
            <div class="card-body">
                <label class="d-block mb-2">Payment mode</label>
                <div class="custom-control custom-radio mb-2">
                    <input type="radio" id="mode-test" name="mode" value="test" class="custom-control-input" <?= $mode === 'test' ? 'checked' : ''; ?>>
                    <label class="custom-control-label" for="mode-test"><strong>Test</strong>: charge KSh <?= (int) $row['test_amount']; ?> for every payment, which then counts as paid in full (for trying the payment flow)</label>
                </div>
                <div class="custom-control custom-radio mb-3">
                    <input type="radio" id="mode-live" name="mode" value="live" class="custom-control-input" <?= $mode === 'live' ? 'checked' : ''; ?>>
                    <label class="custom-control-label" for="mode-live"><strong>Live</strong>: charge the real amount due on the invoice</label>
                </div>

                <?php if (! $live): ?>
                    <div class="custom-control custom-checkbox mb-3 ml-4" id="confirm-live-wrap" style="<?= $mode === 'live' ? '' : 'display:none;'; ?>">
                        <input type="checkbox" class="custom-control-input" id="confirm-live" name="confirm_live" value="1">
                        <label class="custom-control-label text-danger" for="confirm-live">I understand customers will be charged the real amount.</label>
                    </div>
                <?php endif; ?>

                <div class="form-group mb-0">
                    <label for="paybill">Paybill number</label>
                    <input type="text" name="paybill" id="paybill" inputmode="numeric" class="form-control<?= isset($errors['paybill']) ? ' is-invalid' : ''; ?>"
                           value="<?= esc(old('paybill', $row['paybill'] ?? ''), 'attr'); ?>" style="max-width: 240px;">
                    <small class="form-text text-muted">Printed on invoices, with the invoice number as the account number. Leave empty to leave it off.</small>
                </div>
            </div>
        </div>
        <div class="text-right mb-5">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save</button>
        </div>
    </form>
</div>
<script>
(function () {
    var wrap = document.getElementById('confirm-live-wrap');
    if (!wrap) return;
    document.querySelectorAll('input[name="mode"]').forEach(function (r) {
        r.addEventListener('change', function () { wrap.style.display = document.getElementById('mode-live').checked ? '' : 'none'; });
    });
})();
</script>
<?= $this->endSection(); ?>
