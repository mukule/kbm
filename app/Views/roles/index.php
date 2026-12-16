<?= $this->extend('dashboard_layout'); ?>
<?= $this->section('content'); ?>

<div class="container-fluid px-4">

    <div class="d-flex justify-content-between align-items-center mt-4 mb-3">
        <h4 class="mb-0"><?= esc($title ?? 'Manage Roles'); ?></h4>

        <?php if (can('roles.create')): ?>
            <a href="<?= base_url('roles/add'); ?>" class="btn btn-primary">
                <i class="fas fa-plus mr-1"></i> Create New Role
            </a>
        <?php endif; ?>
    </div>

    <hr>

    <?= $this->include('partials/admin_messages'); ?>

    <div class="card shadow-sm p-4 mb-4">

        <!-- HEADER: TITLE + FILTERS -->
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap">

            <!-- TITLE -->
            <div class="my-1">
                <h5 class="mb-0 font-weight-bold">System Roles &amp; Access Levels</h5>
            </div>

            <!-- FILTERS -->
            <form method="get" class="d-flex align-items-center flex-nowrap my-1">
                <input type="text"
                       name="search"
                       value="<?= esc($filters['search'] ?? ''); ?>"
                       class="form-control form-control-sm mr-2"
                       placeholder="Search roles..."
                       style="min-width: 220px;">

                <button type="submit" class="btn btn-primary btn-sm mr-2">
                    <i class="fas fa-search"></i>
                </button>

                <?php if (! empty($filters['search'])): ?>
                    <a href="<?= base_url('roles'); ?>" class="btn btn-outline-primary btn-sm">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- BODY: TABLE -->
        <div class="card-body p-0">

            <?php if (! empty($roles)): ?>

                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Role Name</th>
                                <th>Description</th>
                                <th class="text-center" style="width: 90px;">Users</th>
                                <th class="text-center" style="width: 120px;">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($roles as $index => $role): ?>
                                <tr>
                                    <td class="align-middle"><?= esc(($pagerOffset ?? 0) + $index + 1); ?></td>

                                    <td class="align-middle">
                                        <?= esc($role['label']); ?>
                                        <?php if ((int) $role['is_system']): ?>
                                            <span class="badge badge-light border ml-1" title="Built-in role: cannot be deleted">Built-in</span>
                                        <?php endif; ?>
                                        <?php if (! (int) $role['is_staff']): ?>
                                            <span class="badge badge-light border ml-1">Customer</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="align-middle">
                                        <small class="text-muted">
                                            <?= esc($role['description'] ?: 'No description provided.'); ?>
                                        </small>
                                    </td>

                                    <td class="text-center align-middle"><?= (int) $role['user_count']; ?></td>

                                    <td class="text-center align-middle text-nowrap">
                                        <?php if ($role['manageable']): ?>

                                            <?php if (can('roles.edit')): ?>
                                                <a href="<?= base_url('roles/edit/' . (int) $role['id']); ?>"
                                                   class="btn btn-sm btn-primary" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            <?php endif; ?>

                                            <?php if (can('roles.delete') && ! (int) $role['is_system']): ?>
                                                <form action="<?= base_url('roles/delete/' . (int) $role['id']); ?>" method="post" class="d-inline"
                                                      onsubmit="return confirm('Delete this role?');">
                                                    <?= csrf_field(); ?>
                                                    <button type="submit" class="btn btn-sm btn-danger"
                                                        <?= (int) $role['user_count'] > 0 ? 'disabled title="Move its users to another role first"' : 'title="Delete"'; ?>>
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                        <?php else: ?>
                                            <i class="fas fa-lock text-muted" title="This role has permissions you do not hold"></i>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>

                <div class="text-center py-5">
                    <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                    <p class="text-muted mb-0">No roles found.</p>
                </div>

            <?php endif; ?>

        </div>

        <!-- FOOTER: PAGINATION -->
        <?php if (! empty($roles)): ?>
            <div class="card-footer bg-white d-flex justify-content-end">
                <?= $pager->links('default', 'bootstrap_full'); ?>
            </div>
        <?php endif; ?>

    </div>

</div>

<?= $this->endSection(); ?>
