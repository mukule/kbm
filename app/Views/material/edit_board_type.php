<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>

<div class="container p-0 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="<?= base_url('/board-types') ?>" class="btn btn-primary">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <h2 class="text-center flex-grow-1"><?= esc($title); ?></h2>
    </div>
    <hr>
    
    <?= $this->include('partials/messages'); ?>
    <?= $this->include('partials/form_errors'); ?>
    
    <div class="content bg-white p-4 rounded shadow-sm">
        <form action="<?= isset($board) ? base_url('/board-types/edit/' . $board['slug']) : base_url('/board-types/create'); ?>" 
              method="post">
            <?= csrf_field(); ?>
            
            <div class="form-group">
                <label for="name">Board Type Name</label>
                <input type="text" name="name" class="form-control" id="name" 
                       value="<?= isset($board) ? esc($board['name']) : old('name'); ?>" 
                       placeholder="Enter board type name" required>
            </div>

            <div class="form-group mt-2">
                <label for="description">Description</label>
                <textarea name="description" class="form-control" id="description" rows="4" 
                          placeholder="Enter board type description"><?= isset($board) ? esc($board['description']) : old('description'); ?></textarea>
            </div>

            <div class="form-group d-flex justify-content-center mt-2">
                <button type="submit" class="btn btn-primary">
                    <?= isset($board) ? 'Update' : 'Submit'; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection(); ?>
