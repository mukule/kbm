  <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

           <a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?= base_url('home'); ?>">
                    <div class="sidebar-brand-logo">
                        <img src="<?= esc(company()->logoUrl(), 'attr'); ?>" alt="<?= esc(company()->name, 'attr'); ?>">
                    </div>
                </a>

            <hr class="sidebar-divider my-0">

            <?php
            // Which menu entry the current page belongs to.
            // An order's page belongs to Finance > Orders for finance staff, else to the dashboard.
            $navOrderPage  = url_is('admin/*');
            $navFinOrders  = url_is('finance/orders') || ($navOrderPage && ! can('dashboard.view') && can('finance.view'));
            $navReview     = url_is('orders') || ($navOrderPage && ! can('dashboard.view', 'finance.view') && can('orders.confirm'));
            $navDashboard  = url_is('home') || url_is('dashboard') || ($navOrderPage && ! $navFinOrders && ! $navReview);
            $navBoards     = url_is('board-types*') || url_is('sheets*');
            $navEdging     = url_is('edging*');
            $navColors     = url_is('color-types*') || url_is('colors*');
            $navPrices     = url_is('price-history*');
            $navAccessory  = url_is('accessories*');
            $navMaterial   = $navBoards || $navEdging || $navAccessory || $navColors || $navPrices;
            $navInvoices   = url_is('finance') || url_is('finance/mpesa') || url_is('finance/invoice/*') || url_is('invoices*');
            $navFinance    = $navInvoices || $navFinOrders;
            $navProduction = url_is('production');
            // Pieces, cutting list and invoice pages belong to Sales > Jobs for staff who work for clients.
            $navClients    = url_is('sales') || url_is('sales/clients*');
            $navSalesJobs  = url_is('sales/jobs*') || url_is('jobs*') || url_is('projects*') || (url_is('invoices*') && ! can('finance.view'));
            $navSales      = $navClients || $navSalesJobs;
            $navStockEdging  = url_is('stock/edging');
            $navStockItems   = url_is('stock/accessories');
            $navStockHistory = url_is('stock/history*');
            $navStock        = url_is('stock*');
            $navSettings   = ['units' => 'Units', 'blade-size' => 'Blade size', 'cutting-rate' => 'Cutting Rates',
                              'commission-rate' => 'Commission Rates', 'company-profile' => 'Company Profile',
                              'payment-settings' => 'Payments'];
            $navSettingsOn = false;
            foreach (array_keys($navSettings) as $navPath) {
                $navSettingsOn = $navSettingsOn || url_is($navPath);
            }
            ?>
            <li class="nav-item <?= $navDashboard ? 'active' : ''; ?>">
                <a class="nav-link" href="<?= base_url('/home'); ?>">
                    <i class="fas fa-fw fa-tachometer-alt"></i>
                    <span>Dashboard</span></a>
            </li>

            <hr class="sidebar-divider">

           <?php // Operations: the orders to confirm. With the dashboard, they are listed there.
           if (can('orders.confirm') && ! can('dashboard.view')): ?>
            <li class="nav-item <?= $navReview ? 'active' : ''; ?>">
                <a class="nav-link" href="<?= base_url('orders'); ?>">
                    <i class="fas fa-fw fa-clipboard-check"></i>
                    <span>Orders</span>
                </a>
            </li>
            <hr class="sidebar-divider">
           <?php endif; ?>

           <?php if (can('materials.manage', 'boards.create', 'colors.manage')): ?>
            <li class="nav-item <?= $navMaterial ? 'active' : ''; ?>">
                <a class="nav-link <?= $navMaterial ? '' : 'collapsed'; ?>" href="#" data-toggle="collapse" data-target="#collapseTwo"
                    aria-expanded="<?= $navMaterial ? 'true' : 'false'; ?>" aria-controls="collapseTwo">
                    <i class="fas fa-fw fa-layer-group"></i>  
                    <span>Material</span>
                </a>
                <div id="collapseTwo" class="collapse <?= $navMaterial ? 'show' : ''; ?>" aria-labelledby="headingTwo" data-parent="#accordionSidebar">
                    <div class="bg-white py-2 collapse-inner rounded">
                        <?php if (can('materials.manage', 'boards.create')): ?>
                        <a class="collapse-item <?= $navBoards ? 'active' : ''; ?>" href="<?= base_url('board-types'); ?>">Boards</a>
                        <?php endif; ?>
                        <?php if (can('materials.manage')): ?>
                        <a class="collapse-item <?= $navEdging ? 'active' : ''; ?>" href="<?= base_url('edging'); ?>">Edging</a>
                        <a class="collapse-item <?= $navAccessory ? 'active' : ''; ?>" href="<?= base_url('accessories'); ?>">Accessories</a>
                        <?php endif; ?>
                        <?php if (can('materials.manage', 'colors.manage')): ?>
                        <a class="collapse-item <?= $navColors ? 'active' : ''; ?>" href="<?= base_url('color-types'); ?>">Colors</a>
                        <?php endif; ?>
                        <?php if (can('materials.manage')): ?>
                        <a class="collapse-item <?= $navPrices ? 'active' : ''; ?>" href="<?= base_url('price-history'); ?>">Price history</a>
                        <?php endif; ?>
                    </div>
                </div>
            </li>
             <hr class="sidebar-divider">
        <?php endif; ?>

             

           
         
            <?php $isSystemActive = url_is('staffs*') || url_is('roles*'); ?>
            <?php if (can('staff.view') || can('customers.view') || can('roles.view')): ?>
            <!-- System -->
            <li class="nav-item <?= $isSystemActive ? 'active' : ''; ?>">
                <a class="nav-link <?= $isSystemActive ? '' : 'collapsed'; ?>" href="#" data-toggle="collapse" data-target="#collapseSystem"
                    aria-expanded="<?= $isSystemActive ? 'true' : 'false'; ?>" aria-controls="collapseSystem">
                    <i class="fas fa-fw fa-cogs"></i>
                    <span>System</span>
                </a>
                <div id="collapseSystem" class="collapse <?= $isSystemActive ? 'show' : ''; ?>" data-parent="#accordionSidebar">
                    <div class="bg-white py-2 collapse-inner rounded">
                        <?php if (can('staff.view')): ?>
                            <a class="collapse-item <?= (url_is('staffs') || url_is('staffs/add') || url_is('staffs/edit*')) ? 'active' : ''; ?>" href="<?= base_url('staffs'); ?>">Staffs</a>
                        <?php endif; ?>
                        <?php if (can('customers.view')): ?>
                            <a class="collapse-item <?= url_is('staffs/registrants') ? 'active' : ''; ?>" href="<?= base_url('staffs/registrants'); ?>">Registrants</a>
                        <?php endif; ?>
                        <?php if (can('roles.view')): ?>
                            <a class="collapse-item <?= url_is('roles*') ? 'active' : ''; ?>" href="<?= base_url('roles'); ?>">Manage Roles</a>
                        <?php endif; ?>
                    </div>
                </div>
            </li>

            <hr class="sidebar-divider">
            <?php endif; ?>

        <?php if (can('clients.manage')): ?>
                <li class="nav-item <?= $navSales ? 'active' : ''; ?>">
                    <a class="nav-link <?= $navSales ? '' : 'collapsed'; ?>" href="#" data-toggle="collapse" data-target="#collapseSales"
                        aria-expanded="<?= $navSales ? 'true' : 'false'; ?>" aria-controls="collapseSales">
                        <i class="fas fa-fw fa-handshake"></i>
                        <span>Sales</span>
                    </a>
                    <div id="collapseSales" class="collapse <?= $navSales ? 'show' : ''; ?>" data-parent="#accordionSidebar">
                        <div class="bg-white py-2 collapse-inner rounded">
                            <a class="collapse-item <?= $navClients ? 'active' : ''; ?>" href="<?= base_url('sales'); ?>">Clients</a>
                            <a class="collapse-item <?= $navSalesJobs ? 'active' : ''; ?>" href="<?= base_url('sales/jobs'); ?>">Jobs</a>
                        </div>
                    </div>
                </li>
                   <hr class="sidebar-divider">
            <?php endif; ?>

        <?php if (can('finance.view')): ?>
                <li class="nav-item <?= $navFinance ? 'active' : ''; ?>">
                    <a class="nav-link <?= $navFinance ? '' : 'collapsed'; ?>" href="#" data-toggle="collapse" data-target="#collapseFinance"
                        aria-expanded="<?= $navFinance ? 'true' : 'false'; ?>" aria-controls="collapseFinance">
                        <i class="fas fa-fw fa-chart-line"></i>
                        <span>Finance</span>
                    </a>
                    <div id="collapseFinance" class="collapse <?= $navFinance ? 'show' : ''; ?>" data-parent="#accordionSidebar">
                        <div class="bg-white py-2 collapse-inner rounded">
                            <a class="collapse-item <?= $navInvoices ? 'active' : ''; ?>" href="<?= base_url('finance'); ?>">Invoices</a>
                            <a class="collapse-item <?= $navFinOrders ? 'active' : ''; ?>" href="<?= base_url('finance/orders'); ?>">Orders</a>
                        </div>
                    </div>
                </li>
                   <hr class="sidebar-divider">
            <?php endif; ?>

        <?php if (can('production.view')): ?>
                <li class="nav-item <?= $navProduction ? 'active' : ''; ?>">
                    <a class="nav-link" href="<?= base_url('/production'); ?>">
                        <i class="fas fa-industry"></i>
                        <span>Production</span>
                    </a>
                </li>
                   <hr class="sidebar-divider">
            <?php endif; ?>


        <?php if (can('stock.view')): ?>
                <li class="nav-item <?= $navStock ? 'active' : ''; ?>">
                    <a class="nav-link <?= $navStock ? '' : 'collapsed'; ?>" href="#" data-toggle="collapse" data-target="#collapseStock"
                        aria-expanded="<?= $navStock ? 'true' : 'false'; ?>" aria-controls="collapseStock">
                        <i class="fas fa-fw fa-boxes"></i>
                        <span>Stock</span>
                    </a>
                    <div id="collapseStock" class="collapse <?= $navStock ? 'show' : ''; ?>" data-parent="#accordionSidebar">
                        <div class="bg-white py-2 collapse-inner rounded">
                            <a class="collapse-item <?= $navStock && ! $navStockEdging && ! $navStockItems && ! $navStockHistory ? 'active' : ''; ?>" href="<?= base_url('stock'); ?>">Boards</a>
                            <a class="collapse-item <?= $navStockEdging ? 'active' : ''; ?>" href="<?= base_url('stock/edging'); ?>">Edging</a>
                            <a class="collapse-item <?= $navStockItems ? 'active' : ''; ?>" href="<?= base_url('stock/accessories'); ?>">Accessories</a>
                            <a class="collapse-item <?= $navStockHistory ? 'active' : ''; ?>" href="<?= base_url('stock/history'); ?>">History</a>
                        </div>
                    </div>
                </li>
                   <hr class="sidebar-divider">
            <?php endif; ?>

              <?php if (can('settings.manage')): ?>
            <li class="nav-item <?= $navSettingsOn ? 'active' : ''; ?>">
                <a class="nav-link <?= $navSettingsOn ? '' : 'collapsed'; ?>" href="#" data-toggle="collapse" data-target="#collapseUtilities"
                    aria-expanded="<?= $navSettingsOn ? 'true' : 'false'; ?>" aria-controls="collapseUtilities">
                    <i class="fas fa-fw fa-cog"></i>
                    <span>Settings</span>
                </a>
                <div id="collapseUtilities" class="collapse <?= $navSettingsOn ? 'show' : ''; ?>" aria-labelledby="headingUtilities"
                    data-parent="#accordionSidebar">
                    <div class="bg-white py-2 collapse-inner rounded">
                        <?php foreach ($navSettings as $navPath => $navLabel): ?>
                            <a class="collapse-item <?= url_is($navPath) ? 'active' : ''; ?>" href="<?= base_url($navPath); ?>"><?= esc($navLabel); ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </li>

            <hr class="sidebar-divider">
                  <?php endif; ?>

            <div class="text-center d-none d-md-inline">
                <button class="rounded-circle border-0" id="sidebarToggle"></button>
            </div>

            <?php $sidebarUser = current_user(); ?>
            <?php if ($sidebarUser): ?>
            <li class="sidebar-role" title="<?= esc(($sidebarUser['role_label'] ?: 'No role') . ' · ' . $sidebarUser['username'], 'attr'); ?>">
                <i class="fas fa-user-shield sidebar-role-icon" aria-hidden="true"></i>
                <div class="sidebar-role-text">
                    <span class="sidebar-role-name"><?= esc($sidebarUser['role_label'] ?: 'No role'); ?></span>
                    <span class="sidebar-role-user"><?= esc($sidebarUser['username']); ?></span>
                </div>
            </li>
            <?php endif; ?>

           

        </ul>
