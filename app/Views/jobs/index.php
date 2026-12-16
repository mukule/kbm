<?= $this->extend('layout'); ?>
<?= $this->section('content'); ?>

<?php
    $nameError = session()->has('validation') ? session('validation')->getError('name') : '';

?>

<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center">
        <h2 class="mb-0"><?= esc($title); ?></h2>
        <?php if (! empty($jobs)): ?>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createJobModal">
                <i class="bi bi-plus-circle"></i> New Project
            </button>
        <?php endif; ?>
    </div>

    <hr>
    <?= $this->include('partials/messages'); ?>

    <div class="row">
        <div class="col-md-12">
            <div class="content bg-white p-3 mb-3 rounded shadow-sm">
                <?php if (empty($jobs)): ?>
                    <!-- Empty state -->
                    <div class="text-center py-5 px-3">
                        <i class="bi bi-folder-plus" style="font-size: 4.5rem; color: var(--kbm-primary);"></i>
                        <h4 class="mt-3 mb-2" style="color: var(--kbm-secondary);">No projects yet</h4>
                        <p class="text-muted mb-4">
                            Create a project, add the boards and pieces you need, and we'll optimise the cutting for you.
                        </p>
                        <button class="btn btn-primary btn-lg px-4" data-bs-toggle="modal" data-bs-target="#createJobModal">
                            <i class="bi bi-plus-circle me-1"></i> Create your first project
                        </button>
                    </div>

                <?php else: ?>
                    <div class="table-responsive p-2 mb-4">
                        <table id="kbm" class="table table-hover table-striped table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Project Name</th>
                                    <th>Status</th>
                                    <th>Reference Number</th>
                                    <th>Last Updated</th>
                                    <th>Parts</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($jobs as $index => $job): ?>
                                    <?php
                                        $status  = (string) $job['status'];
                                        $changed = $job['updated_at'] ?: $job['created_at']; // updated_at is NULL until first edit
                                    ?>
                                    <tr>
                                        <td><?= $index + 1; ?></td>
                                        <td><?= esc($job['name']); ?></td>
                                        <td><?= job_status_badge($status); ?></td>
                                        <td><?= $job['ref_number'] ? '#' . esc($job['ref_number']) : '<span class="text-muted">&mdash;</span>'; ?></td>
                                        <td data-order="<?= esc($changed ? strtotime($changed) : 0); ?>">
                                            <?= $changed ? esc(date('d M Y, H:i', strtotime($changed))) : '<span class="text-muted">&mdash;</span>'; ?>
                                        </td>
                                        <td><?= esc($job['project_count']); ?></td>
                                        <td>
                                            <a href="<?= base_url('/jobs/manage-projects/' . $job['slug']); ?>" class="btn btn-sm btn-primary">
                                                <i class="bi bi-eye"></i> Open
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- New project modal -->
<div class="modal fade" id="createJobModal" tabindex="-1" aria-labelledby="createJobModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="createJobModalLabel">New Project</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="<?= base_url('/jobs/create') ?>" method="post">
                    <?= csrf_field(); ?>
                    <div class="mb-3">
                        <label for="jobName" class="form-label">Project Name</label>
                        <input type="text" class="form-control <?= $nameError ? 'is-invalid' : ''; ?>" id="jobName" name="name"
                               placeholder="e.g. Kitchen cabinets" required minlength="3" maxlength="255" value="<?= old('name') ?>">
                        <?php if ($nameError): ?>
                            <div class="invalid-feedback"><?= esc($nameError); ?></div>
                        <?php endif; ?>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Create Project</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script>
    (function () {
        var modalEl = document.getElementById('createJobModal');

        // Focus the name field when the modal opens.
        modalEl.addEventListener('shown.bs.modal', function () {
            document.getElementById('jobName').focus();
        });

        <?php if ($nameError): ?>
        // The form was rejected: reopen the modal so the error is visible.
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
        <?php endif; ?>
    })();
</script>
<?= $this->endSection(); ?>
