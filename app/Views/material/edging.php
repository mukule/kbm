<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>

<div class="container p-0 mt-5">
    <div class="d-flex justify-content-between align-items-center p-4">
        <a href="<?= base_url('/dashboard') ?>" class="btn btn-primary">
            <i class="fas fa-home"></i> Home
        </a>
        <h2 class="text-center flex-grow-1"><?= esc($title); ?></h2>
        
        <div>
            <a href="<?= base_url('/edging/create') ?>" class="btn btn-primary ml-3">
                <i class="fas fa-plus"></i> Add Edging
            </a>
        </div>
    </div>

    <hr>
    <?= $this->include('partials/messages'); ?>

    <div class="content bg-white p-2 rounded shadow-sm mb-5">
       
        <?php if (empty($edgings)): ?>
            <p class="text-center">No edging found.</p>
        <?php else: ?>
            <div class="table-responsive p-2 mb-4"> 
                <table id="edgingTable" class="table table-hover table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Cutting allowance (per side)</th>
                            <th>Edging thickness</th>
                            <th>Rates(Per M)</th>
                            <th>Stock (m)</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $counter = 1; 
                        foreach ($edgings as $edge): ?>
                        <tr>
                            <td><?= esc($counter++); ?></td>
                            <td><?= esc($edge['name']); ?></td>
                            <td><?= esc($edge['optimize_thickness']); ?>  <?= esc($unit_name); ?></td>
                            <td><?= esc($edge['display_thickness']); ?>  <?= esc($unit_name); ?></td>
                            <td><?= esc($edge['rate']); ?></td>
                            <td><?= esc(number_format((float) ($edge['stock'] ?? 0), 2)); ?></td>
                           <td>
                                <div class="dropdown">
                                    <button class="btn btn-outline-primary" type="button" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <i class="fas fa-ellipsis-h"></i>
                                    </button>
                                    <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                                        <a class="dropdown-item" href="<?= base_url('/edging/edit/' . $edge['slug']); ?>">
                                            Edit
                                        </a>
                                        <a class="dropdown-item" href="<?= base_url('price-history/edging/' . (int) $edge['id']); ?>">Price history</a>
                                        <form method="post" action="<?= base_url('/edging/delete/' . $edge['id']); ?>" class="m-0" onsubmit="return confirm('Are you sure you want to delete this edging?');"><?= csrf_field(); ?><button type="submit" class="dropdown-item">Delete</button></form>
                                    </div>
                                </div>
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
