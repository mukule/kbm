<?= $this->extend('dashboard_layout') ?>

<?= $this->section('content') ?>
<?php $canChange = can('materials.manage'); // edit and delete; adding only needs boards.create ?>
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><?= esc($title); ?></h1>
    <a href="<?= base_url('/board-types/create') ?>" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
        <i class="fas fa-plus fa-sm text-white-50"></i> Add Board Type
    </a>
</div>
<hr>
<?= $this->include('partials/admin_messages'); ?>

<div class="row">
    <?php if (!empty($boardTypes)) : ?>
        <?php foreach ($boardTypes as $board) : ?>
            <div class="col-xl-4 col-md-6 mb-4">
                <div class="card border-left-primary shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                    <a href="<?= base_url('board-types/' . esc($board['slug']) . '/boards'); ?>">
                                        <?= esc($board['name']); ?>
                                    </a>
                                </div>
                            </div>
                            <?php if ($canChange) : ?>
                            <div class="col-auto">
                                <div class="dropdown">
                                    <a href="#" class="text-gray-800" id="dropdownMenu<?= $board['id']; ?>" 
                                    data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <i class="fas fa-ellipsis-v fa-lg"></i>
                                    </a>
                                    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownMenu<?= $board['id']; ?>">
                                        <a class="dropdown-item text-warning" href="<?= base_url('/board-types/edit/' . $board['slug']) ?>">
                                            <i class="fas fa-edit mr-2"></i> Edit
                                        </a>
                                        <form method="post" action="<?= base_url('/board-types/delete/' . $board['id']); ?>" class="m-0" onsubmit="return confirm('Are you sure you want to delete this board type?');"><?= csrf_field(); ?><button type="submit" class="dropdown-item text-danger"><i class="fas fa-trash mr-2"></i> Delete</button></form>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else : ?>
        <div class="col-12">
            <p class="text-center text-muted">No board types found.</p>
        </div>
    <?php endif; ?>
</div>

<div class="content bg-white p-2 rounded shadow-sm mb-5">
    <?php if (empty($sheets)): ?>
        <p class="text-center">No sheets found for this board type.</p>
    <?php else: ?>
        <table id="kbm" class="table table-hover table-striped table-bordered">
            <thead class="thead-light">
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Length</th>
                    <th>Width</th>
                    <th>Thickness</th>
                    <th>Stock</th>
                    <th>Selling Price</th>
                    <?php if ($canChange) : ?>
                    <th>Action</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sheets as $index => $sheet): ?>
                    <?php
                        // Extracting color name and color type from sheet's data
                        $colorName = isset($sheet['color_name']) ? esc($sheet['color_name']) : 'N/A';
                        $colorTypeName = isset($sheet['color_type_name']) ? esc($sheet['color_type_name']) : 'N/A';
                    ?>
                    <tr>
                        <td><?= esc($index + 1); ?></td>
                        <td>
                            <?= esc($sheet['name']); ?> 
                            <br/>
                            <small class="text-muted"><?= $colorName ?> (<?= $colorTypeName ?>)</small>
                        </td>
                        <td><?= esc($sheet['length']); ?> <?= esc($unit_name); ?></td>
                        <td><?= esc($sheet['width']); ?> <?= esc($unit_name); ?></td>
                        <td><?= esc($sheet['height']); ?> <?= esc($unit_name); ?></td>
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
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
