<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<?php /** Add or edit a client (SalesController::addClient / editClient). */
$value = static fn (string $f) => esc(old($f, $client[$f] ?? ''), 'attr'); ?>
<div class="container-fluid p-0" style="max-width: 40rem; margin-left: 0;">
    <h1 class="h3 mb-3 text-gray-800"><?= esc($title); ?></h1>

    <?= $this->include('partials/admin_messages'); ?>
    <?= $this->include('partials/form_errors'); ?>

    <form method="post" action="<?= base_url($client ? 'sales/clients/' . (int) $client['id'] . '/edit' : 'sales/clients/add'); ?>" class="bg-white p-4 rounded shadow-sm mb-4">
        <?= csrf_field(); ?>
        <div class="form-group">
            <label for="company">Name or company</label>
            <input type="text" class="form-control" id="company" name="company" maxlength="100" value="<?= $value('company'); ?>" required>
        </div>
        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="tel" class="form-control" id="phone" name="phone" maxlength="15" placeholder="0712345678" value="<?= $value('phone'); ?>" required>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <?php if ($client) : ?>
                <input type="text" class="form-control" id="email" value="<?= esc($client['email'], 'attr'); ?>" readonly>
                <small class="form-text text-muted">The client logs in with this, so only they can change it.</small>
            <?php else : ?>
                <input type="email" class="form-control" id="email" name="email" maxlength="100" value="<?= $value('email'); ?>" required>
                <small class="form-text text-muted">To log in and see their own jobs, the client uses "Forgot password" with this email.</small>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label for="location">Location (optional)</label>
            <input type="text" class="form-control" id="location" name="location" maxlength="100" value="<?= $value('location'); ?>">
        </div>
        <button type="submit" class="btn btn-primary">Save</button>
        <a href="<?= base_url($client ? 'sales/clients/' . (int) $client['id'] : 'sales'); ?>" class="btn btn-outline-secondary">Cancel</a>
    </form>
</div>
<?= $this->endSection(); ?>
