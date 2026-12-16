<?php
    $navUser   = current_user();
    $navName   = $navUser['username'] ?? (string) session()->get('username');
    $navEmail  = $navUser['email'] ?? '';
    $navInit   = strtoupper(mb_substr($navName !== '' ? $navName : '?', 0, 1));
    $hasOrders = has_paid_jobs();
?>
<header class="site-header sticky-top" id="siteHeader">
    <nav class="navbar navbar-light px-3 py-2" aria-label="Main">
        <div class="container-fluid px-0 px-sm-2 flex-nowrap">
            <!-- Logo -->
            <a class="navbar-brand py-0 me-2" href="<?= base_url('/jobs'); ?>" aria-label="<?= esc(company()->name, 'attr'); ?> - home">
                <img src="<?= esc(company()->logoUrl(), 'attr'); ?>" alt="<?= esc(company()->name, 'attr'); ?>" class="site-logo">
            </a>

            <div class="d-flex align-items-center gap-1 gap-sm-2 ms-auto">
                <!-- Wider screens: quick link (also inside the menu on phones) -->
                <?php if ($hasOrders): ?>
                    <a class="nav-link nav-quick d-none d-md-inline-flex" href="<?= base_url('/job-tracker'); ?>">
                        <i class="bi bi-card-checklist"></i> My Orders
                    </a>
                <?php endif; ?>

                <!-- Account menu: one button on every screen size -->
                <div class="dropdown">
                    <button class="account-btn" type="button" id="accountMenu" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" aria-label="Account menu for <?= esc($navName); ?>">
                        <span class="account-avatar" aria-hidden="true"><?= esc($navInit); ?></span>
                        <span class="account-name d-none d-sm-inline"><?= esc($navName); ?></span>
                        <i class="bi bi-chevron-down account-caret" aria-hidden="true"></i>
                    </button>

                    <div class="dropdown-menu dropdown-menu-end account-menu shadow" aria-labelledby="accountMenu">
                        <div class="account-menu-header">
                            <span class="account-avatar account-avatar-lg" aria-hidden="true"><?= esc($navInit); ?></span>
                            <div class="text-truncate">
                                <div class="account-menu-name text-truncate"><?= esc($navName); ?></div>
                                <?php if ($navEmail !== ''): ?>
                                    <div class="account-menu-email text-truncate"><?= esc($navEmail); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="<?= base_url('/jobs'); ?>"><i class="bi bi-folder2"></i> My Projects</a>
                        <?php if ($hasOrders): ?>
                            <a class="dropdown-item" href="<?= base_url('/job-tracker'); ?>"><i class="bi bi-card-checklist"></i> My Orders</a>
                        <?php endif; ?>
                        <a class="dropdown-item" href="<?= base_url('/user/profile'); ?>"><i class="bi bi-person"></i> Profile</a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item account-logout" href="<?= base_url('/logout'); ?>"><i class="bi bi-box-arrow-right"></i> Log out</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>
</header>
<script>
    // Add a shadow to the sticky navbar once the page is scrolled.
    (function () {
        var header = document.getElementById('siteHeader');
        var update = function () { header.classList.toggle('is-scrolled', window.scrollY > 4); };
        window.addEventListener('scroll', update, { passive: true });
        update();
    })();
</script>
