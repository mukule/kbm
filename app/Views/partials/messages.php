<?php if (session()->getFlashdata()): ?>
    <?php
        $alertTypes = [
            'success' => 'success',
            'error'   => 'danger',
            'warning' => 'warning',
            'info'    => 'info',
        ];
    ?>
    <?php foreach ($alertTypes as $key => $type): ?>
        <?php if ($flashData = session()->getFlashdata($key)): ?>
            <?php
                $message = is_array($flashData) ? implode(', ', $flashData) : $flashData;
            ?>
            <div class="alert alert-<?= $type ?> alert-dismissible fade show flash-alert" role="alert" aria-live="polite">
                <?= esc($message); ?>
                <!-- data-bs-dismiss = Bootstrap 5 (customer pages), data-dismiss = Bootstrap 4 (admin pages) -->
                <button type="button" class="btn-close" data-bs-dismiss="alert" data-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>

<script>
    // Close only the flash messages above, never other notices on the page (e.g. a job's lock notice).
    setTimeout(() => {
        const alerts = document.querySelectorAll('.flash-alert');
        alerts.forEach(alert => {
            if (typeof bootstrap !== 'undefined') {
                let bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }
        });
    }, 5000);
</script>
