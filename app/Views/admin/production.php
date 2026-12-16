<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
        <h1 class="h3 mb-0 text-gray-800"><?= esc($title); ?></h1>
    </div>
    <p class="small text-muted mb-3">Orders to make: click an order to tick its pieces as cut and edged. An order appears here once it is paid (in part or in full) and staff have confirmed it.</p>

    <?= $this->include('partials/admin_messages'); ?>

    <div class="content bg-white p-2 rounded shadow-sm mb-5">
        <?= $this->include('admin/_orders_table'); ?>
    </div>
</div>
<?= $this->endSection(); ?>
