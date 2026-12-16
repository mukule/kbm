<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>

<div class="container p-0 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="text-center flex-grow-1"><?= esc($title); ?></h2>
    </div>
    <hr>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success"><?= session()->getFlashdata('success'); ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= session()->getFlashdata('error'); ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= esc($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="content bg-white p-4 rounded shadow-sm">
        <form action="<?= base_url('/commission-rate') ?>" method="post">
            <?= csrf_field(); ?>

            <div class="form-group">
                <label for="rate">Commission Rate (%)</label>
                <input type="text" name="rate" class="form-control <?= isset($errors['rate']) ? 'is-invalid' : ''; ?>" 
                       id="rate" value="<?= isset($commissionRate['rate']) ? esc($commissionRate['rate']) : '' ?>" 
                       placeholder="Enter commission rate" required>
                <?php if (isset($errors['rate'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['rate']); ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group d-flex justify-content-center mt-2">
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection(); ?>
