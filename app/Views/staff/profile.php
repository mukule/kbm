<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>

<div class="container p-0">
    <h2><?= esc($title); ?></h2>

    <?= $this->include('partials/messages'); ?>

    <div class="content bg-white p-2 rounded shadow-sm mb-5">
        <form action="<?= base_url('/staff/updateProfile'); ?>" method="post">
            <?= csrf_field(); ?>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" class="form-control" name="username" id="username" value="<?= esc($staff['username']); ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" class="form-control" name="email" id="email" value="<?= esc($staff['email']); ?>" required>
            </div>

            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="text" class="form-control" name="phone" id="phone" value="<?= esc($staff['phone']); ?>" required>
            </div>

            <div class="form-group">
                <label for="password">New Password (optional)</label>
                <input type="password" class="form-control" name="password" id="password" placeholder="Leave blank to keep current password" autocomplete="new-password">
            </div>

            <div class="form-group">
                <label for="current_password">Current Password</label>
                <input type="password" class="form-control" name="current_password" id="current_password" autocomplete="current-password" required>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary">Update Profile</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection(); ?>
