<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>

<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center">
        <h2 class="flex-grow-1"><?= esc($title); ?></h2>
        
        <?php if (can('staff.create')): ?>
        <a href="<?= base_url('/staffs/add'); ?>" class="btn btn-primary">
            <i class="fas fa-user-plus"></i> Add Staff
        </a>
        <?php endif; ?>
    </div>

    <hr>

    <?= $this->include('partials/admin_messages'); ?>

    <div class="content bg-white p-2 rounded shadow-sm mb-5">
        <?php if (empty($users)): ?>
            <p class="text-center">No staff found.</p>
        <?php else: ?>
            <div class="table-responsive p-2 mb-4"> 
                <table id="kbm" class="table table-hover table-striped table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $counter = 1; 
                        foreach ($users as $user): 
                            $isActive = (int) $user['active'] === 1;
                            $actionText = $isActive ? 'Deactivate' : 'Activate';
                            $actionClass = $isActive ? 'text-danger' : 'text-success';
                            $confirmMsg = "Are you sure you want to {$actionText} this user?";

                            $encodedUserId = rtrim(strtr(base64_encode($user['id']), '+/', '-_'), '=');
                        ?>
                        <tr>
                            <td><?= esc($counter++); ?></td>
                            <td><?= esc($user['username']); ?></td>
                            <td><?= esc($user['email']); ?></td>
                            <td><?= esc($user['phone'] ?? 'N/A'); ?></td>
                            <td><?= esc($user['role_label'] ?? 'None'); ?></td>
                            <td>  
                                <div class="btn-group">
                                    <button type="button" class="btn btn-primary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        Actions
                                    </button>
                                    <div class="dropdown-menu">
                                        <?php if (can('staff.edit')): ?>
                                            <a class="dropdown-item" href="<?= base_url('/staffs/edit/' . $encodedUserId); ?>">Update User</a>
                                        <?php endif; ?>
                                        <?php if (can('staff.toggle_status')): ?>
                                            <form action="<?= base_url('/staffs/status/' . (int) $user['id']); ?>" method="post"
                                                  onsubmit="return confirm('<?= esc($confirmMsg, 'js'); ?>');">
                                                <?= csrf_field(); ?>
                                                <button type="submit" class="dropdown-item <?= $actionClass; ?>"><?= esc($actionText); ?></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection(); ?>
