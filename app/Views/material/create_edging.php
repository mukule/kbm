<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>

<div class="container p-0 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="<?= base_url('/edging') ?>" class="btn btn-primary">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <h2 class="text-center flex-grow-1"><?= esc($title); ?></h2>
    </div>
    <hr>
    
    <?= $this->include('partials/messages'); ?>
    <?= $this->include('partials/form_errors'); ?>
    
    <div class="content bg-white p-4 rounded shadow-sm">
        <form action="<?= base_url('/edging/create') ?>" method="post">
            <?= csrf_field(); ?>
            
            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" name="name" class="form-control" id="name" value="<?= old('name'); ?>" placeholder="Enter edging name" required>
            </div>

            <div class="form-group mt-2">
                <label for="optimize_thickness">Cutting allowance per edged side</label>
                <div class="input-group">
                    <input type="number" step="0.01" name="optimize_thickness" class="form-control" id="optimize_thickness" value="<?= old('optimize_thickness'); ?>" placeholder="e.g. 0.5" required>
                    <span class="input-group-text"><?= esc($unit_name); ?></span>
                </div>
            </div>

            <small class="form-text text-muted">Taken off the piece size on each side that has this edging, to get the cutting size. Example: 0.5 on both long sides makes a 580 mm wide piece cut at 579 mm.</small>

            <div class="form-group mt-2">
                <label for="display_thickness">Edging thickness</label>
                <div class="input-group">
                    <input type="number" step="0.01" name="display_thickness" class="form-control" id="display_thickness" value="<?= old('display_thickness'); ?>" placeholder="Enter display thickness" required>
                    <span class="input-group-text"><?= esc($unit_name); ?></span>
                </div>
            </div>
            
            <!-- Add Rate Field -->
            <div class="form-group mt-2">
                <label for="rate">Rate (Per Sqr Metre)</label>
                <div class="input-group">
                    <input type="number" step="0.01" name="rate" class="form-control" id="rate" value="<?= old('rate'); ?>" placeholder="Enter selling price" required>
                    <span class="input-group-text"><?= esc($unit_name); ?></span>
                </div>
            </div>
            
            <div class="form-group mt-2">
                <label for="stock">Opening stock (metres)</label>
                <input type="number" step="0.01" min="0" name="stock" class="form-control" id="stock" value="<?= esc(old('stock') ?? '0'); ?>" placeholder="Metres in stock">
                <small class="form-text text-muted">Taken from stock when staff confirm an order that uses this edging.</small>
            </div>
            
            <div class="form-group d-flex justify-content-center mt-2">
                <button type="submit" class="btn btn-primary">
                    Submit
                </button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection(); ?>
