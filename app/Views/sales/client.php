<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<?php /** One client and their jobs (SalesController::client). */ ?>
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
        <h1 class="h3 mb-0 text-gray-800"><?= esc($title); ?></h1>
        <div>
            <a href="<?= base_url('sales'); ?>" class="btn btn-outline-secondary btn-sm">Back to clients</a>
            <a href="<?= base_url('sales/clients/' . (int) $client['id'] . '/edit'); ?>" class="btn btn-outline-secondary btn-sm">Edit details</a>
        </div>
    </div>
    <p class="small text-muted mb-3">
        <?= esc(implode(' · ', array_filter([$client['phone'], $client['email'], $client['location']]))); ?>
        <?php if (can('clients.view_all')) : ?> · Salesperson: <?= esc($client['rep_name'] ?? 'nobody'); ?><?php endif; ?>
    </p>

    <?= $this->include('partials/admin_messages'); ?>

    <form method="post" action="<?= base_url('sales/jobs'); ?>" class="form-inline mb-3">
        <?= csrf_field(); ?>
        <input type="hidden" name="client_id" value="<?= (int) $client['id']; ?>">
        <label for="job-name" class="small text-muted mr-2">New job for this client:</label>
        <input type="text" class="form-control form-control-sm mr-2" id="job-name" name="name" minlength="3" maxlength="255" placeholder="Job name" value="<?= esc(old('name') ?? '', 'attr'); ?>" required>
        <button type="submit" class="btn btn-primary btn-sm">Create job</button>
    </form>

    <?= view('sales/_jobs_table', ['jobs' => $jobs, 'showClient' => false]); ?>
</div>
<?= $this->endSection(); ?>
