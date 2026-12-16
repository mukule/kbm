<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<?php /** Sales > Jobs (SalesController::jobs): jobs of all the user's clients. */ ?>
<div class="container-fluid p-0">
    <h1 class="h3 mb-3 text-gray-800"><?= esc($title); ?></h1>

    <?= $this->include('partials/admin_messages'); ?>

    <?php if ($clients) : ?>
    <form method="post" action="<?= base_url('sales/jobs'); ?>" class="form-inline mb-3">
        <?= csrf_field(); ?>
        <label for="job-client" class="small text-muted mr-2">New job for</label>
        <select name="client_id" id="job-client" class="form-control form-control-sm mr-2" required>
            <option value="">Choose a client</option>
            <?php foreach ($clients as $c) : ?>
                <option value="<?= (int) $c['id']; ?>" <?= (int) old('client_id') === (int) $c['id'] ? 'selected' : ''; ?>><?= esc($c['company'] ?: $c['username']); ?> (<?= esc($c['username']); ?>)</option>
            <?php endforeach; ?>
        </select>
        <input type="text" class="form-control form-control-sm mr-2" name="name" minlength="3" maxlength="255" placeholder="Job name" aria-label="Job name" value="<?= esc(old('name') ?? '', 'attr'); ?>" required>
        <button type="submit" class="btn btn-primary btn-sm">Create job</button>
    </form>
    <?php else : ?>
    <p class="small text-muted">To create a job, first <a href="<?= base_url('sales/clients/add'); ?>">add a client</a>.</p>
    <?php endif; ?>

    <?= view('sales/_jobs_table', ['jobs' => $jobs, 'showClient' => true]); ?>
</div>
<?= $this->endSection(); ?>
