<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>

<div class="container p-0">
    <div class="d-flex justify-content-between align-items-center">
        <a href="<?= base_url('/color-types') ?>" class="btn btn-primary">
            <i class="fas fa-home"></i> Back
        </a>
        <h2 class="text-center flex-grow-1"><?= esc($title); ?></h2>
        
        <div>
            <a href="<?= base_url('/colors/create/' . esc($colorType['slug'])); ?>" class="btn btn-primary ml-3">
                <i class="fas fa-plus"></i> Add Color
            </a>
        </div>
    </div>

    <hr>

    <?= $this->include('partials/messages'); ?>

    <div class="content bg-white p-2 rounded shadow-sm mb-5">
        <?php if (empty($colors)): ?>
            <p class="text-center">No colors found for this color type.</p>
        <?php else: ?>
            <div class="table-responsive p-2 mb-4"> 
                <table id="colorsTable" class="table table-hover table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Color Name</th>
                            <th>Color Code</th>
                            <th>Preview</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $counter = 1; 
                        foreach ($colors as $color): ?>
                        <tr>
                            <td><?= esc($counter++); ?></td>
                            <td><?= esc($color['name']); ?></td>
                            <td><?= esc($color['color_code']); ?></td>
                            <td>
                                <div style="width: 40px; height: 20px; background-color: <?= esc($color['color_code']); ?>; border: 1px solid var(--kbm-secondary);"></div>
                            </td>
                            <td>
                                <a href="<?= base_url('/colors/edit/' . $color['slug']); ?>">Edit</a>
                                |
                                <form method="post" action="<?= base_url('/colors/delete/' . $color['id']); ?>" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this color?');"><?= csrf_field(); ?><button type="submit" class="btn btn-link p-0 align-baseline">Delete</button></form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection(); ?>
