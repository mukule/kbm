<?php
/**
 * Staff on a page shared with customers (pieces, cutting list, invoice): the admin sidebar and
 * a top bar around it, so staff stay in the admin. The sidebar is the admin's own, with its
 * Bootstrap 4 attributes renamed for the Bootstrap 5 these pages use. Styles: staff-shell.css.
 * Closed by staff_shell_bottom.php.
 */
$shellUser   = current_user();
$shellClient = isset($job['created_by']) && (int) $job['created_by'] !== (int) $shellUser['id']
    ? model(\App\Models\UserModel::class)->select('id, username, company')->find((int) $job['created_by']) : null;
?>
<div id="wrapper">
    <?= strtr(view('includes/sidebar'), ['data-toggle=' => 'data-bs-toggle=', 'data-target=' => 'data-bs-target=', 'data-parent=' => 'data-bs-parent=']); ?>
    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">
            <nav class="staff-topbar" aria-label="Account">
                <button id="sidebarToggleTop" type="button" class="btn btn-link d-md-none" aria-label="Menu"><i class="bi bi-list fs-4"></i></button>
                <div class="staff-topbar-client text-truncate">
                    <?php if ($shellClient) : ?>
                        Client:
                        <?php $shellName = $shellClient['company'] ?: $shellClient['username']; ?>
                        <?php if (can('clients.manage', 'clients.view_all')) : ?>
                            <a href="<?= base_url('sales/clients/' . (int) $shellClient['id']); ?>"><?= esc($shellName); ?></a>
                        <?php else : ?><?= esc($shellName); ?><?php endif; ?>
                    <?php endif; ?>
                </div>
                <div class="dropdown ms-auto">
                    <button class="btn btn-link text-decoration-none dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle"></i> <?= esc($shellUser['username']); ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow">
                        <a class="dropdown-item" href="<?= base_url('staff/profile'); ?>">Profile</a>
                        <a class="dropdown-item" href="<?= base_url('logout'); ?>">Logout</a>
                    </div>
                </div>
            </nav>
