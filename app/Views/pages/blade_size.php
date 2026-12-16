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
        <form action="<?= base_url('/blade-size') ?>" method="post">
            <?= csrf_field(); ?>

            <div class="form-group">
                <label for="size">Blade Size (<?= esc($unit['name'] ?? '') ?>)</label>
                <input type="text" name="size" class="form-control <?= isset($errors['size']) ? 'is-invalid' : ''; ?>" 
                       id="size" value="<?= isset($bladeSize['size']) ? esc($bladeSize['size']) : '' ?>" 
                       placeholder="Enter blade size" required>
                <?php if (isset($errors['size'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['size']); ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group d-flex justify-content-center mt-2">
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection(); ?>
