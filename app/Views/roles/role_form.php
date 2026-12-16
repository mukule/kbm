<?= $this->extend('dashboard_layout'); ?>
<?= $this->section('content'); ?>

<?php
    $isEdit    = isset($role);
    $isSystem  = $isEdit && (int) $role['is_system'] === 1;
    $oldPerms  = old('permissions', null, false);
    $checkedIds = is_array($oldPerms) ? array_map('intval', $oldPerms) : array_map('intval', $selected ?? []);
    $isStaff   = (string) old('is_staff', $isEdit ? (string) $role['is_staff'] : '1', false);
?>

<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mt-4 mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb bg-transparent p-0 mb-1">
                    <li class="breadcrumb-item"><a href="<?= base_url('home'); ?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= base_url('roles'); ?>">Roles</a></li>
                    <li class="breadcrumb-item active"><?= $isEdit ? 'Edit' : 'Add'; ?></li>
                </ol>
            </nav>
            <h1 class="h3 mb-0"><?= $isEdit ? 'Edit Role Permissions' : 'Create New Role'; ?></h1>
        </div>
        <a href="<?= base_url('roles'); ?>" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
    </div>

    <?= $this->include('partials/admin_messages'); ?>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form action="<?= base_url('roles/' . $action . ($isEdit ? '/' . (int) $role['id'] : '')); ?>" method="post">
                <?= csrf_field(); ?>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="small font-weight-bold text-uppercase text-muted">Role Name <span class="text-danger">*</span></label>
                        <input type="text" name="name"
                               value="<?= esc(old('name', $role['label'] ?? '', false)); ?>"
                               class="form-control" placeholder="e.g. Store Keeper" maxlength="100" required>
                        <small class="form-text text-muted">
                            <?php if ($isEdit): ?>
                                Display name. System key: <code><?= esc($role['name']); ?></code> (fixed).
                            <?php else: ?>
                                Unique name for the role.
                            <?php endif; ?>
                        </small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small font-weight-bold text-uppercase text-muted">Description</label>
                        <input type="text" name="description"
                               value="<?= esc(old('description', $role['description'] ?? '', false)); ?>"
                               class="form-control" placeholder="Briefly describe what this role accesses" maxlength="255">
                    </div>
                    <div class="col-md-6 mb-1">
                        <label class="small font-weight-bold text-uppercase text-muted d-block">Role Type</label>
                        <?php if ($isSystem): ?>
                            <span class="text-muted"><?= (int) $role['is_staff'] ? 'Staff (admin area)' : 'Customer'; ?> &middot; built-in, fixed</span>
                        <?php else: ?>
                            <div class="custom-control custom-radio custom-control-inline">
                                <input type="radio" id="type_staff" name="is_staff" value="1" class="custom-control-input" <?= $isStaff !== '0' ? 'checked' : ''; ?>>
                                <label class="custom-control-label" for="type_staff">Staff</label>
                            </div>
                            <div class="custom-control custom-radio custom-control-inline">
                                <input type="radio" id="type_customer" name="is_staff" value="0" class="custom-control-input" <?= $isStaff === '0' ? 'checked' : ''; ?>>
                                <label class="custom-control-label" for="type_customer">Customer</label>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <hr class="my-4">

                <div class="row align-items-center mb-3">
                    <div class="col-md-6">
                        <h5 class="mb-0 text-primary">
                            <i class="fas fa-key mr-2"></i>Assign Permissions
                        </h5>
                    </div>
                    <div class="col-md-6 text-right">
                        <div class="d-flex justify-content-end align-items-center">
                            <span class="badge bg-primary-soft text-primary border border-primary px-3 py-2 mr-2">
                                Matching: <span id="matchCount">0</span> / <?= count($permissions); ?>
                            </span>
                            <div class="input-group input-group-sm" style="max-width: 300px;">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span>
                                </div>
                                <input type="text" id="permSearch" class="form-control border-left-0" placeholder="Filter list...">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary" type="button" id="clearSearch">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($lockNote): ?>
                    <div class="alert alert-info py-2"><i class="fas fa-lock mr-1"></i> <?= esc($lockNote); ?></div>
                <?php endif; ?>

                <div class="border rounded bg-light overflow-hidden">
                    <div class="table-responsive" style="max-height: 450px; overflow-y: auto;">
                        <table class="table table-hover mb-0 bg-white" id="permTable">
                            <thead class="thead-dark">
                                <tr>
                                    <th class="text-center sticky-head" style="width: 60px;">ID</th>
                                    <th class="sticky-head">Permission Key</th>
                                    <th class="sticky-head">Description</th>
                                    <th class="text-center sticky-head" style="width: 100px;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (! empty($permissions)): ?>
                                    <?php foreach ($permissions as $perm): ?>
                                        <?php
                                            $pid      = (int) $perm['id'];
                                            $checked  = ($isEdit && $role['name'] === 'superadmin') || in_array($pid, $checkedIds, true);
                                            $disabled = $lockNote || ! in_array($perm['name'], $grantable, true);
                                        ?>
                                        <tr class="perm-row">
                                            <td class="text-center text-muted small align-middle"><?= $pid; ?></td>
                                            <td class="perm-key align-middle">
                                                <?= esc($perm['name']); ?>
                                            </td>
                                            <td class="perm-desc align-middle">
                                                <div class="small font-weight-bold"><?= esc($perm['label']); ?></div>
                                                <div class="text-muted extra-small"><?= esc($perm['group']); ?></div>
                                            </td>
                                            <td class="text-center align-middle">
                                                <div class="custom-control custom-switch d-inline-block"
                                                     <?= $disabled && ! $lockNote ? 'title="You can only grant permissions you hold"' : ''; ?>>
                                                    <input class="custom-control-input perm-check"
                                                           type="checkbox"
                                                           id="perm_<?= $pid; ?>"
                                                           name="permissions[]"
                                                           value="<?= $pid; ?>"
                                                           <?= $checked ? 'checked' : ''; ?>
                                                           <?= $disabled ? 'disabled' : ''; ?>>
                                                    <label class="custom-control-label" for="perm_<?= $pid; ?>"></label>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">No permissions found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top text-right">
                    <button type="submit" class="btn btn-primary px-5 shadow-sm">
                        <i class="fas fa-save mr-1"></i> <?= $isEdit ? 'Update Role' : 'Submit Role'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .bg-primary-soft { background-color: rgba(var(--kbm-primary-rgb), 0.1); }
    .extra-small { font-size: 0.75rem; line-height: 1.2; }
    #permTable .sticky-head { position: sticky; top: -1px; z-index: 2; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('permSearch');
    const clearBtn    = document.getElementById('clearSearch');
    const rows        = document.querySelectorAll('.perm-row');
    const matchCount  = document.getElementById('matchCount');

    function filterPermissions() {
        const filter = searchInput.value.toLowerCase();
        let count = 0;

        rows.forEach(function (row) {
            const key  = row.querySelector('.perm-key').textContent.toLowerCase();
            const desc = row.querySelector('.perm-desc').textContent.toLowerCase();

            if (key.includes(filter) || desc.includes(filter)) {
                row.style.display = '';
                count++;
            } else {
                row.style.display = 'none';
            }
        });
        matchCount.textContent = count;
    }

    searchInput.addEventListener('keyup', filterPermissions);

    clearBtn.addEventListener('click', function () {
        searchInput.value = '';
        filterPermissions();
        searchInput.focus();
    });

    matchCount.textContent = rows.length;
});
</script>

<?= $this->endSection(); ?>
