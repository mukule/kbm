<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>

<div class="container p-0 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="<?= base_url('/colors/' . esc($colorType['slug'])) ?>" class="btn btn-primary">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <h2 class="text-center flex-grow-1">Edit Color</h2>
    </div>
    <hr>
    
    <?= $this->include('partials/messages'); ?>
    <?= $this->include('partials/form_errors'); ?>
    
    <div class="content bg-white p-4 rounded shadow-sm">
        <form action="<?= base_url('/colors/edit/' . esc($color['slug'])) ?>" method="post">
            <?= csrf_field(); ?>
            
            <div class="form-group">
                <label for="name">Color Name</label>
                <input type="text" name="name" class="form-control" id="name" value="<?= old('name', $color['name']); ?>" placeholder="Enter color name" required>
            </div>

            <div class="form-group mt-2">
                <label for="color_code">Color Code</label>
                <input type="text" name="color_code" class="form-control" id="color_code" value="<?= old('color_code', $color['color_code']); ?>" placeholder="Enter hex color code (e.g., #FF5733)" required>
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
