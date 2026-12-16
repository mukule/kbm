<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 *
 * Access control:
 *   'guest'                 only for visitors who are not logged in
 *   'auth'                  any logged-in, active user
 *   'permission:a.b,c.d'    logged in AND has at least one of the listed permissions
 *                           (permissions/roles are seeded by RolesAndPermissionsSeeder)
 */

/*
 * --------------------------------------------------------------------
 * Guest / public
 * --------------------------------------------------------------------
 */
// Safaricom's payment results: server-to-server, so no login and no CSRF (checked by a URL token).
// payments/notify is the URL we send; Daraja refuses callback URLs containing "mpesa".
$routes->post('payments/notify', 'PaymentsController::callback');
$routes->post('mpesa/callback', 'PaymentsController::callback');

$routes->group('', ['filter' => 'guest'], static function ($routes) {
    $routes->get('/', 'AuthController::login');
    $routes->get('login', 'AuthController::login');
    $routes->post('login', 'AuthController::login');
    $routes->get('register', 'AuthController::register');
    $routes->post('register', 'AuthController::register');
});

$routes->get('forgot_password', 'AuthController::forgotPassword');
$routes->post('forgot_password', 'AuthController::sendPasswordResetEmail');
$routes->get('auth/reset_password', 'AuthController::resetPassword');
$routes->post('auth/update_password', 'AuthController::resetPassword');
$routes->get('logout', 'AuthController::logout');

// Public: check a quotation from its QR code / link (unguessable token, minimal details).
$routes->get('quotations/verify/(:segment)', 'QuotationController::verify/$1');
$routes->get('invoices/verify/(:segment)', 'QuotationController::verifyInvoice/$1');

/*
 * --------------------------------------------------------------------
 * Any logged-in user (customer area + own profile)
 * --------------------------------------------------------------------
 */
$routes->group('', ['filter' => 'auth'], static function ($routes) {

    // Landing page: redirects each user to the right area for their role.
    $routes->get('home', 'Home::index');

    // Own profile (customer layout / staff layout)
    $routes->get('user/profile', 'AuthController::userProfile');
    $routes->post('user/updateProfile', 'AuthController::updateUserProfile');
    $routes->get('staff/profile', 'StaffController::staffProfile');
    $routes->post('staff/updateProfile', 'StaffController::updateProfile');

    // Payments
    $routes->post('payments/process', 'PaymentsController::initiate');
    $routes->get('payments/status/(:num)', 'PaymentsController::status/$1');
    $routes->get('mpesa/checkout-id', 'PaymentsController::getCheckoutID');
    $routes->get('job-tracker', 'PaymentsController::jobTracker');

    $routes->post('update_address', 'ProjectsController::update_address');

    // Invoices
    $routes->group('invoices', static function ($routes) {
        $routes->get('job/(:segment)', 'OptimizeController::invoicePage/$1'); // owner, or staff with jobs.view_all
        $routes->post('store', 'OptimizeController::placeOrder'); // Complete Order: priced on the server
        $routes->get('(:num)', 'InvoiceController::show/$1');
        $routes->get('generate_invoice/(:segment)', 'OptimizeController::generateInvoice/$1');
        $routes->get('generate_quotation/(:segment)', 'OptimizeController::generateQuotation/$1');
        $routes->get('api/sheets/board-type/(:num)', 'JobController::sheetsByBoardType/$1');
    });

    // Jobs
    $routes->group('jobs', static function ($routes) {
        $routes->get('/', 'JobController::index');
        $routes->match(['GET', 'POST'], 'create', 'JobController::create');
        $routes->match(['GET', 'POST'], 'edit/(:segment)', 'JobController::edit/$1');
        $routes->post('delete/(:num)', 'JobController::delete/$1');
        $routes->get('manage-projects/(:segment)', 'JobController::manageProjects/$1');
        $routes->post('save-projects', 'JobController::saveProjectsToJob');
        $routes->match(['GET', 'POST'], 'accessories/(:segment)', 'AccessoriesController::job/$1');
        $routes->get('details/(:segment)', 'JobController::details/$1');
        $routes->get('optimizations/(:segment)', 'OptimizeController::optimizations/$1');
        $routes->get('cutting-list/(:segment)', 'OptimizeController::generateCuttingList/$1');
        $routes->get('job-layout/(:segment)', 'OptimizeController::generateJobLayout/$1');
        $routes->get('download-job-layout/(:segment)', 'OptimizeController::downloadJobLayout/$1');
        $routes->get('job-summery/(:segment)', 'OptimizeController::generateJobSummary/$1');
        $routes->get('order-success/(:segment)', 'JobController::orderSuccess/$1');
    });

    $routes->get('generate_quote/(:segment)', 'OptimizeController::generateQuotation/$1'); // old link

    // Projects
    $routes->group('projects', static function ($routes) {
        $routes->get('optimize/(:segment)', 'OptimizeController::optimize/$1');
        $routes->get('cutting_list/(:segment)', 'OptimizeController::jobDetails/$1');
    });
});

/*
 * --------------------------------------------------------------------
 * Staff areas, by permission
 * --------------------------------------------------------------------
 */
$routes->get('dashboard', 'Home::admin', ['filter' => 'permission:dashboard.view']);
$routes->get('orders/data', 'Home::ordersData', ['filter' => 'permission:dashboard.view,production.view,finance.view,orders.confirm']);

// Finance
$routes->get('finance', 'Home::finance', ['filter' => 'permission:finance.view']); // Invoices
$routes->get('finance/orders', 'Home::financeOrders', ['filter' => 'permission:finance.view']);
$routes->get('finance/mpesa', 'Home::financeMpesa', ['filter' => 'permission:finance.view']);
$routes->get('finance/invoice/(:segment)', 'OptimizeController::financeInvoice/$1', ['filter' => 'permission:finance.view,invoices.record_payment']);
$routes->get('finance/find-invoice', 'Home::findInvoice', ['filter' => 'permission:invoices.record_payment']);
$routes->post('invoices/(:num)/payment', 'InvoiceController::recordPayment/$1', ['filter' => 'permission:invoices.record_payment']);

// Production
$routes->get('production', 'Home::production', ['filter' => 'permission:production.view']);
$routes->post('projects/update-piece', 'AdminController::updatePiece', ['filter' => 'permission:production.update']);

// Order review (Operations): confirm (takes stock), hold or reject a paid order
$routes->get('orders', 'Home::reviewOrders', ['filter' => 'permission:orders.confirm']);
$routes->post('admin/orders/(:segment)/confirm', 'AdminController::confirmOrder/$1', ['filter' => 'permission:orders.confirm']);
$routes->post('admin/orders/(:segment)/hold', 'AdminController::holdOrder/$1', ['filter' => 'permission:orders.confirm']);
$routes->post('admin/orders/(:segment)/reject', 'AdminController::rejectOrder/$1', ['filter' => 'permission:orders.confirm']);
$routes->post('admin/orders/(:segment)/reopen', 'AdminController::reopenOrder/$1', ['filter' => 'permission:orders.confirm']);

// Opti Export: parts list for the JAI OptiCut beam saw (confirmed orders)
$routes->get('admin/opti_export/(:segment)', 'AdminController::optiExport/$1', ['filter' => 'permission:production.view']);

// Any customer job (read-only)
$routes->group('admin', ['filter' => 'permission:jobs.view_all'], static function ($routes) {
    $routes->get('job_details/(:segment)', 'Home::job_detail/$1');
    $routes->get('job_pieces/(:segment)', 'Home::jobPiecesData/$1');
    $routes->get('cutting_list/(:segment)', 'ReportsController::cuttingList/$1');
});

// Staff management
$routes->group('staffs', static function ($routes) {
    $routes->get('/', 'StaffController::index', ['filter' => 'permission:staff.view']);
    $routes->get('registrants', 'StaffController::registrants', ['filter' => 'permission:customers.view']);
    $routes->get('add', 'StaffController::create', ['filter' => 'permission:staff.create']);
    $routes->post('store', 'StaffController::store', ['filter' => 'permission:staff.create']);
    $routes->get('edit/(:any)', 'StaffController::edit/$1', ['filter' => 'permission:staff.edit']);
    $routes->post('update/(:num)', 'StaffController::update/$1', ['filter' => 'permission:staff.edit']);
    $routes->post('status/(:num)', 'StaffController::status/$1', ['filter' => 'permission:staff.toggle_status']);
});

// Roles & permissions
$routes->group('roles', static function ($routes) {
    $routes->get('/', 'RoleController::index', ['filter' => 'permission:roles.view']);
    $routes->match(['GET', 'POST'], 'add', 'RoleController::add', ['filter' => 'permission:roles.create']);
    $routes->match(['GET', 'POST'], 'edit/(:num)', 'RoleController::edit/$1', ['filter' => 'permission:roles.edit']);
    $routes->post('delete/(:num)', 'RoleController::delete/$1', ['filter' => 'permission:roles.delete']);
});

// Sales: clients and jobs on their behalf
$routes->group('sales', ['filter' => 'permission:clients.manage'], static function ($routes) {
    $routes->get('/', 'SalesController::clients');
    $routes->match(['GET', 'POST'], 'clients/add', 'SalesController::addClient');
    $routes->get('clients/(:num)', 'SalesController::client/$1');
    $routes->match(['GET', 'POST'], 'clients/(:num)/edit', 'SalesController::editClient/$1');
    $routes->get('jobs', 'SalesController::jobs');
    $routes->post('jobs', 'SalesController::createJob');
});
$routes->post('sales/clients/(:num)/assign', 'SalesController::assign/$1', ['filter' => 'permission:clients.view_all']);

// Stock (inventory): quantities only; items and their prices are under Materials
$routes->group('stock', ['filter' => 'permission:stock.view'], static function ($routes) {
    $routes->get('/', 'StockController::boards');
    $routes->get('edging', 'StockController::edging');
    $routes->get('accessories', 'StockController::accessories');
    $routes->get('history', 'StockController::history');
    $routes->get('history/(sheet|edging|accessory)/(:num)', 'StockController::history/$1/$2');
});
$routes->post('stock/(sheet|edging|accessory)/(:num)', 'StockController::update/$1/$2', ['filter' => 'permission:stock.manage']);

// Materials: see and add boards and board types (also the stock manager)
$routes->group('', ['filter' => 'permission:materials.manage,boards.create'], static function ($routes) {
    $routes->get('board-types', 'BoardTypeController::index');
    $routes->match(['GET', 'POST'], 'board-types/create', 'BoardTypeController::create');
    $routes->get('board-types/(:segment)/boards', 'BoardTypeController::boards/$1');
    $routes->match(['GET', 'POST'], 'sheets/create/(:segment)', 'SheetsController::create/$1');
});

// Materials: colors (also the stock manager)
$routes->group('', ['filter' => 'permission:materials.manage,colors.manage'], static function ($routes) {
    $routes->group('color-types', static function ($routes) {
        $routes->get('/', 'ColorTypeController::index');
        $routes->match(['GET', 'POST'], 'create', 'ColorTypeController::create');
        $routes->match(['GET', 'POST'], 'edit/(:segment)', 'ColorTypeController::edit/$1');
        $routes->get('(:segment)/colors', 'ColorTypeController::colors/$1');
        $routes->post('delete/(:num)', 'ColorTypeController::delete/$1');
    });

    $routes->group('colors', static function ($routes) {
        $routes->get('(:segment)', 'ColorsController::index/$1');
        $routes->match(['GET', 'POST'], 'create/(:segment)', 'ColorsController::create/$1');
        $routes->match(['GET', 'POST'], 'edit/(:segment)', 'ColorsController::edit/$1');
        $routes->post('delete/(:num)', 'ColorsController::delete/$1');
    });
});

// Materials: everything else, including prices, changing and deleting
$routes->group('', ['filter' => 'permission:materials.manage'], static function ($routes) {
    $routes->get('price-history', 'PriceHistoryController::index');
    $routes->get('price-history/(sheet|edging|accessory)/(:num)', 'PriceHistoryController::index/$1/$2');

    $routes->group('sheets', static function ($routes) {
        $routes->get('/', 'SheetsController::index');
        $routes->match(['GET', 'POST'], 'edit/(:segment)', 'SheetsController::edit/$1');
        $routes->post('delete/(:num)', 'SheetsController::delete/$1');
    });

    $routes->group('accessories', static function ($routes) {
        $routes->get('/', 'AccessoriesController::index');
        $routes->match(['GET', 'POST'], 'create', 'AccessoriesController::create');
        $routes->match(['GET', 'POST'], 'edit/(:num)', 'AccessoriesController::edit/$1');
        $routes->post('delete/(:num)', 'AccessoriesController::delete/$1');
    });

    $routes->group('edging', static function ($routes) {
        $routes->get('/', 'EdgingController::index');
        $routes->match(['GET', 'POST'], 'create', 'EdgingController::create');
        $routes->match(['GET', 'POST'], 'edit/(:segment)', 'EdgingController::edit/$1');
        $routes->post('delete/(:num)', 'EdgingController::delete/$1');
    });

    $routes->group('board-types', static function ($routes) {
        $routes->match(['GET', 'POST'], 'edit/(:segment)', 'BoardTypeController::edit/$1');
        $routes->post('delete/(:num)', 'BoardTypeController::delete/$1');
    });
});

// Settings
$routes->group('', ['filter' => 'permission:settings.manage'], static function ($routes) {
    $routes->match(['GET', 'POST'], 'units', 'Units::index');
    $routes->match(['GET', 'POST'], 'blade-size', 'BladeSize::index');
    $routes->match(['GET', 'POST'], 'cutting-rate', 'CuttingRates::index');
    $routes->match(['GET', 'POST'], 'commission-rate', 'CommissionRates::index');
    $routes->match(['GET', 'POST'], 'company-profile', 'CompanyProfileController::index');
    $routes->match(['GET', 'POST'], 'payment-settings', 'PaymentSettingsController::index');
});
