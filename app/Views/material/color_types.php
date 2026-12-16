<?= $this->extend('dashboard_layout') ?>

<?= $this->section('content') ?>
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><?= esc($title); ?></h1>
    <a href="<?= base_url('/color-types/create') ?>" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
        <i class="fas fa-plus fa-sm text-white-50"></i> Add Color Type
    </a>
</div>
<hr>
<?= $this->include('partials/admin_messages'); ?>

<div class="row">
    <?php if (!empty($colorTypes)) : ?>
        <?php foreach ($colorTypes as $color) : ?>
            <div class="col-xl-4 col-md-6 mb-4">
                <div class="card border-left-primary shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                    <a href="<?= base_url('colors/' . esc($color['slug'])); ?>">
                                        <?= esc($color['name']); ?>
                                    </a>
                                </div>
                            </div>
                           <div class="col-auto">
                           <div class="dropdown">
                                <a href="#" class="text-gray-800" id="dropdownMenu<?= $color['id']; ?>" 
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fas fa-ellipsis-v fa-lg"></i>
                                </a>
                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownMenu<?= $color['id']; ?>">
                                    <a class="dropdown-item text-warning" href="<?= base_url('/color-types/edit/' . $color['slug']) ?>">
                                        <i class="fas fa-edit mr-2"></i> Edit
                                    </a>
                                    <form method="post" action="<?= base_url('/color-types/delete/' . $color['id']); ?>" class="m-0" onsubmit="return confirm('Are you sure you want to delete this color type?');"><?= csrf_field(); ?><button type="submit" class="dropdown-item text-danger"><i class="fas fa-trash mr-2"></i> Delete</button></form>
                                </div>
                            </div>

                        </div>

                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else : ?>
        <div class="col-12">
            <p class="text-center text-muted">No color types found.</p>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
