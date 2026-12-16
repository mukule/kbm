<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>

<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center">
        <h2 class="flex-grow-1"><?= esc($title); ?></h2>
    </div>

    <hr>

    <?= $this->include('partials/admin_messages'); ?>

    <div class="content bg-white p-2 rounded shadow-sm mb-5">
        <?php if (empty($users)): ?>
            <p class="text-center">No registrants found.</p>
        <?php else: ?>
            <div class="table-responsive p-2 mb-4"> 
                <table id="kbm" class="table table-hover table-striped table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Username</th>
                            <th>Company</th>
                            <th>Email</th>
                            <th>Phone</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $counter = 1; 
                        foreach ($users as $user): 
                        ?>
                        <tr>
                            <td><?= esc($counter++); ?></td>
                            <td>
                                <?= esc($user['username']); ?> <br>
                                <small class="text-muted"><?= esc($user['created_at']); ?></small>
                            </td>
                             <td><?= esc($user['company']); ?></td>
                            <td><?= esc($user['email']); ?></td>
                            <td><?= esc($user['phone'] ?? 'N/A'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection(); ?>
