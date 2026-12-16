<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<?php
/** Add or edit an accessory (AccessoriesController::form). */
$value  = static fn (string $f, $default = '') => esc(old($f, $item[$f] ?? $default), 'attr');
$unit   = old('unit', $item['unit'] ?? 'piece');
$onSale = old('name') === null ? (int) ($item['active'] ?? 1) === 1 : old('active') === '1';
?>
<div class="container-fluid p-0" style="max-width: 40rem; margin-left: 0;">
    <h1 class="h3 mb-3 text-gray-800"><?= esc($title); ?></h1>

    <?= $this->include('partials/admin_messages'); ?>
    <?= $this->include('partials/form_errors'); ?>

    <form method="post" action="<?= base_url($item ? 'accessories/edit/' . (int) $item['id'] : 'accessories/create'); ?>" class="bg-white p-4 rounded shadow-sm mb-4">
        <?= csrf_field(); ?>
        <div class="form-group">
            <label for="name">Name</label>
            <input type="text" class="form-control" id="name" name="name" minlength="3" maxlength="255" placeholder="e.g. Soft-close hinge 110°" value="<?= $value('name'); ?>" required>
        </div>
        <div class="form-row">
            <div class="form-group col-sm-7">
                <label for="category">Category</label>
                <input type="text" class="form-control" id="category" name="category" maxlength="60" list="categories" autocomplete="off" placeholder="Choose or type one" value="<?= $value('category'); ?>" required>
                <datalist id="categories"><?php foreach ($categories as $c) : ?><option value="<?= esc($c, 'attr'); ?>"><?php endforeach; ?></datalist>
            </div>
            <div class="form-group col-sm-5">
                <label for="unit">Sold per</label>
                <select class="form-control" id="unit" name="unit">
                    <?php foreach (\App\Models\AccessoryModel::UNITS as $u) : ?><option value="<?= $u; ?>" <?= $unit === $u ? 'selected' : ''; ?>><?= ucfirst($u); ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-sm-7">
                <label for="selling_price">Price (KSh)</label>
                <input type="number" class="form-control" id="selling_price" name="selling_price" min="0.01" step="0.01" value="<?= $value('selling_price'); ?>" required>
            </div>
            <div class="form-group col-sm-5">
                <label for="discount">Discount (%)</label>
                <input type="number" class="form-control" id="discount" name="discount" min="0" max="99.99" step="0.01" value="<?= $value('discount', '0'); ?>">
            </div>
        </div>
        <div class="form-group">
            <?php if ($item) : ?>
                <small class="text-muted">In stock: <?= number_format((float) $item['stock']); ?>. Change it under <a href="<?= base_url('stock/accessories'); ?>">Stock</a>.</small>
            <?php else : ?>
                <label for="stock">Opening stock</label>
                <input type="number" class="form-control" id="stock" name="stock" min="0" max="100000" step="1" value="<?= $value('stock', '0'); ?>">
            <?php endif; ?>
        </div>
        <div class="form-group form-check">
            <input type="checkbox" class="form-check-input" id="active" name="active" value="1" <?= $onSale ? 'checked' : ''; ?>>
            <label class="form-check-label" for="active">On sale (customers can choose it)</label>
        </div>
        <button type="submit" class="btn btn-primary">Save</button>
        <a href="<?= base_url('accessories'); ?>" class="btn btn-outline-secondary">Cancel</a>
    </form>
</div>
<?= $this->endSection(); ?>
