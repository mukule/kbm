<?php if (session()->getFlashdata()): ?>
    <?php foreach (['success' => 'success', 'error' => 'danger'] as $key => $type): ?>
        <?php if ($flashData = session()->getFlashdata($key)): ?>
            <?php $message = is_array($flashData) ? implode(', ', $flashData) : $flashData; ?>
            <div class="alert alert-<?= $type ?> alert-dismissible fade show flash-alert" role="alert">
                <div><?= esc($message); ?></div>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>

<script>
    // Close only the flash messages above, never other notices on the page (e.g. a job's lock notice).
    setTimeout(() => {
        let alerts = document.querySelectorAll('.flash-alert');
        alerts.forEach(alert => {
            let bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 7000);
</script>
