<?= $this->extend('layout'); ?>

<?= $this->section('content'); ?>

<div class="container mt-3 mb-3">
    <!-- Back Button and Title -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="<?= base_url('/jobs') ?>" class="btn btn-primary">
            <i class="bi bi-arrow-left"></i> Back
        </a>
        <h2 class="text-center flex-grow-1"><?= esc($title); ?></h2>
    </div>
    <hr>

    <?= $this->include('partials/messages'); ?>

    <!-- Profile Update Form -->
    <div class="content bg-white p-4 rounded shadow-sm">
        <form method="post" action="<?= base_url('/user/updateProfile'); ?>">
            <?= csrf_field(); ?>

            <!-- Username Field -->
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" name="username" id="username" class="form-control" value="<?= esc($user['username']); ?>" required>
            </div>

            <!-- Email Field -->
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" class="form-control" value="<?= esc($user['email']); ?>" required>
            </div>

            <!-- Phone Field -->
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="text" name="phone" id="phone" class="form-control" value="<?= esc($user['phone']); ?>" required>
            </div>

            <!-- Password Field -->
            <div class="form-group mb-2">
                <label for="password">New Password (Leave blank if you don't want to change it)</label>
                <input type="password" name="password" id="password" class="form-control" autocomplete="new-password">
            </div>

            <!-- Current Password (required to save any change) -->
            <div class="form-group mb-2">
                <label for="current_password">Current Password</label>
                <input type="password" name="current_password" id="current_password" class="form-control" autocomplete="current-password" required>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn btn-primary">Update Profile</button>
        </form>
    </div>
</div>

<?= $this->endSection(); ?>
