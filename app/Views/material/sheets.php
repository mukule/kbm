<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<?php $canChange = can('materials.manage'); // edit and delete; adding only needs boards.create ?>

<div class="container p-0">
    <div class="d-flex justify-content-between align-items-center">
        <a href="<?= base_url('/board-types') ?>" class="btn btn-primary">
            <i class="fas fa-home"></i> Back
        </a>
        <h2 class="text-center flex-grow-1"><?= esc($title); ?></h2>
        
        <div>
            <?php if (!empty($board)): // adding a sheet needs a board type ?>
            <a href="<?= base_url('/sheets/create/' . esc($board['slug'])); ?>" class="btn btn-primary ml-3">
                <i class="fas fa-plus"></i> Add Sheet
            </a>
            <?php endif; ?>
        </div>
    </div>

    <hr>

    <?= $this->include('partials/messages'); ?>

    <div class="content bg-white p-2 rounded shadow-sm mb-5">

        <?php if (empty($sheets)): ?>
            <p class="text-center">No sheets found for this board type.</p>
        <?php else: ?>
            <div class="table-responsive p-2 mb-4"> 
                <table id="sheetsTable" class="table table-hover table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Code</th>
                            <th>Length</th>
                            <th>Width</th>
                            <th>Thickness</th>
                            <th>Grain</th>
                            <th>Stock</th>
                            <th>Selling Price</th>
                            <?php if ($canChange) : ?>
                            <th>Action</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $counter = 1; 
                        foreach ($sheets as $sheet): 
                           
                            $colorName = 'N/A'; 
                            if (isset($colors[$sheet['color_id']])) {
                                $colorName = $colors[$sheet['color_id']];
                            }
                        ?>
                        <tr>
                            <td><?= esc($counter++); ?></td>
                            <td><?= esc($sheet['name']); ?> <br/> <small class="text-muted"><?= esc($sheet['color_name']); ?></small> </td>
                            <td><?= esc($sheet['code'] ?? ''); ?></td>
                            <td><?= esc($sheet['length']); ?> <?= esc($unit_name); ?></td>
                            <td><?= esc($sheet['width']); ?> <?= esc($unit_name); ?></td>
                            <td><?= esc($sheet['height']); ?> <?= esc($unit_name); ?></td>
                            <td><?= esc(\App\Models\SheetsModel::GRAIN_LABELS[\App\Models\SheetsModel::grainDirection($sheet)]); ?></td>
                            <td><?= esc($sheet['stock']); ?></td>
                           <td>
                                <?= esc($sheet['selling_price']); ?>

                                <?php if (!empty($sheet['discount']) && $sheet['discount'] > 0): ?>
                                    <br><small class="text-danger"><?= esc($sheet['discount']); ?>% off</small>
                                <?php endif; ?>
                            </td>

                            <?php if ($canChange) : ?>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-outline-primary" type="button" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                       <i class="fas fa-ellipsis-h"></i>
                                    </button>
                                    <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                                        <a class="dropdown-item" href="<?= base_url('/sheets/edit/' . $sheet['slug']); ?>">Edit</a>
                                    <a class="dropdown-item" href="<?= base_url('price-history/sheet/' . (int) $sheet['id']); ?>">Price history</a>
                                        <form method="post" action="<?= base_url('/sheets/delete/' . $sheet['id']); ?>" class="m-0" onsubmit="return confirm('Are you sure you want to delete this sheet?');"><?= csrf_field(); ?><button type="submit" class="dropdown-item">Delete</button></form>
                                    </div>
                                </div>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection(); ?>
