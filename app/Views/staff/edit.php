<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>

<div class="container p-0 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="<?= base_url('/staffs'); ?>" class="btn btn-primary">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <h2 class="text-center flex-grow-1"><?= esc($title); ?></h2>
    </div>
    <hr>
    
    <?= $this->include('partials/admin_messages'); ?>
    
    <div class="content bg-white p-4 mb-2 rounded shadow-sm">
        <form action="<?= base_url('/staffs/update/' . $staff['id']); ?>" method="post">
            <?= csrf_field(); ?>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" name="username" class="form-control" id="username" value="<?= old('username', $staff['username']); ?>" required>
            </div>

            <div class="form-group mt-2">
                <label for="email">Email</label>
                <input type="email" name="email" class="form-control" id="email" value="<?= old('email', $staff['email']); ?>" required>
            </div>

            <div class="form-group mt-2">
                <label for="phone">Phone</label>
                <input type="text" name="phone" class="form-control" id="phone" value="<?= old('phone', $staff['phone']); ?>" required>
            </div>

            <div class="form-group mt-2">
                <label for="role_id">Role</label>
                <select name="role_id" class="form-control" id="role_id" required>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= esc($role['id']); ?>" <?= old('role_id', $staff['role_id']) == $role['id'] ? 'selected' : ''; ?>>
                            <?= esc($role['label']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group mt-2">
                <label for="password">Password <small class="text-muted">(Leave blank to keep current)</small></label>
                <input type="password" name="password" class="form-control" id="password" placeholder="Enter new password (optional)" autocomplete="new-password" autocorrect="off" spellcheck="false" >
            </div>

            <div class="form-group d-flex justify-content-center mt-2">
                <button type="submit" class="btn btn-success">
                    Update
                </button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection(); ?>
