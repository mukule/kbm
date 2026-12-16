<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>

<div class="container p-0 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="<?= base_url('/color-types') ?>" class="btn btn-primary">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <h2 class="text-center flex-grow-1"><?= esc($title); ?></h2>
    </div>
    <hr>
    
    <?= $this->include('partials/messages'); ?>
    <?= $this->include('partials/form_errors'); ?>
    
    <div class="content bg-white p-4 rounded shadow-sm">
        <form action="<?= base_url('/color-types/edit/' . esc($colorType['slug'])) ?>" method="post">
            <?= csrf_field(); ?>
          
            
            <div class="form-group">
                <label for="name">Color Type Name</label>
                <input type="text" name="name" class="form-control" id="name" value="<?= old('name', $colorType['name']); ?>" placeholder="Enter color type name" required>
            </div>

            <div class="form-group mt-2">
                <label for="description">Description</label>
                <textarea name="description" class="form-control" id="description" rows="4" placeholder="Enter color type description"><?= old('description', $colorType['description']); ?></textarea>
            </div>

            <div class="form-group d-flex justify-content-center mt-2">
                <button type="submit" class="btn btn-primary">
                    Update
                </button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection(); ?>
