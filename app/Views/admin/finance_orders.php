<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<div class="container-fluid p-0">
    <h1 class="h3 mb-2 text-gray-800"><?= esc($title); ?></h1>
    <p class="small text-muted mb-3"><?= esc($intro); ?></p>

    <?= $this->include('partials/admin_messages'); ?>

    <div class="content bg-white p-2 rounded shadow-sm mb-5">
        <?= $this->include('admin/_orders_table'); ?>
    </div>
</div>
<?= $this->endSection(); ?>
