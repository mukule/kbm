<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>

<div class="container p-0 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="<?= base_url('/board-types/' . esc($board_type_slug) . '/boards'); ?>" class="btn btn-primary">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <h2 class="text-center flex-grow-1"><?= esc($title); ?></h2>
    </div>
    <hr>
    
    <?= $this->include('partials/messages'); ?>
    <?= $this->include('partials/form_errors'); ?>

    <div class="content bg-white p-4 rounded shadow-sm">
        <form action="<?= base_url('/sheets/edit/' . esc($sheet['slug'])) ?>" method="post">
            <?= csrf_field(); ?>

            <!-- Sheet Name -->
            <div class="form-group <?= isset($validation) && $validation->hasError('name') ? 'is-invalid' : ''; ?>">
                <label for="name">Sheet Name</label>
                <input type="text" name="name" class="form-control" id="name" 
                       value="<?= old('name', $sheet['name']); ?>" placeholder="Enter sheet name" required>
                <?php if (isset($validation) && $validation->hasError('name')) : ?>
                    <div class="invalid-feedback"><?= $validation->getError('name'); ?></div>
                <?php endif; ?>
            </div>

            <!-- Code -->
            <div class="form-group mt-2">
                <label for="code">Code</label>
                <input type="text" name="code" id="code" maxlength="10" pattern="[A-Za-z0-9]{1,10}" aria-describedby="code-help"
                       class="form-control text-uppercase <?= isset($validation) && $validation->hasError('code') ? 'is-invalid' : ''; ?>"
                       value="<?= esc(old('code', $sheet['code'] ?? '')); ?>" placeholder="e.g. WTIM">
                <?php if (isset($validation) && $validation->hasError('code')) : ?>
                    <div class="invalid-feedback"><?= esc($validation->getError('code')); ?></div>
                <?php endif; ?>
                <small id="code-help" class="form-text text-muted">Printed on cutting lists with each piece's ref (WTIM-A). Letters and digits, up to 10. Leave empty to make one from the name.</small>
            </div>

            <!-- Stock -->
            <div class="form-group">
                <label for="stock">Stock</label>
                <input type="text" class="form-control" id="stock" value="<?= esc($sheet['stock']); ?>" readonly>
                <small class="form-text text-muted">Changed under <?php if (can('stock.view')) : ?><a href="<?= base_url('stock'); ?>">Stock</a><?php else : ?>Stock<?php endif; ?>, so every change is recorded.</small>
            </div>

             <div class="form-group mt-2 <?= isset($validation) && $validation->hasError('length') ? 'is-invalid' : ''; ?>">
                <label for="length">Length</label>
                <div class="input-group">
                    <input type="number" step="0.01" name="length" class="form-control" id="length" 
                           value="<?= old('length', $sheet['length']); ?>" placeholder="Enter length" required>
                    <span class="input-group-text"><?= esc($unit_name); ?></span>
                </div>
                <?php if (isset($validation) && $validation->hasError('length')) : ?>
                    <div class="invalid-feedback"><?= $validation->getError('length'); ?></div>
                <?php endif; ?>
            </div>

            <!-- Width -->
            <div class="form-group mt-2 <?= isset($validation) && $validation->hasError('width') ? 'is-invalid' : ''; ?>">
                <label for="width">Width</label>
                <div class="input-group">
                    <input type="number" step="0.01" name="width" class="form-control" id="width" 
                           value="<?= old('width', $sheet['width']); ?>" placeholder="Enter width" required>
                    <span class="input-group-text"><?= esc($unit_name); ?></span>
                </div>
                <?php if (isset($validation) && $validation->hasError('width')) : ?>
                    <div class="invalid-feedback"><?= $validation->getError('width'); ?></div>
                <?php endif; ?>
            </div>

            <!-- Length -->
           

            <!-- Thickness (column "height") -->
            <div class="form-group mt-2 <?= isset($validation) && $validation->hasError('height') ? 'is-invalid' : ''; ?>">
                <label for="height">Thickness</label>
                <div class="input-group">
                    <input type="number" step="0.01" name="height" class="form-control" id="height" 
                           value="<?= old('height', $sheet['height']); ?>" placeholder="Enter thickness" required>
                    <span class="input-group-text"><?= esc($unit_name); ?></span>
                </div>
                <?php if (isset($validation) && $validation->hasError('height')) : ?>
                    <div class="invalid-feedback"><?= $validation->getError('height'); ?></div>
                <?php endif; ?>
            </div>

            <!-- Color Type and Color Selection -->
            <div class="form-group mt-3 <?= isset($validation) && $validation->hasError('color_type_id') ? 'is-invalid' : ''; ?>">
                <label for="color_type">Color Type</label>
                <select id="color_type" name="color_type_id" class="form-control" required>
                    <option value="">Select Color Type</option>
                    <?php foreach ($colorTypes as $colorType) : ?>
                        <option value="<?= esc($colorType['id']); ?>" <?= old('color_type_id', $colorTypeId) == $colorType['id'] ? 'selected' : ''; ?>>
                            <?= esc($colorType['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($validation) && $validation->hasError('color_type_id')) : ?>
                    <div class="invalid-feedback"><?= $validation->getError('color_type_id'); ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group mt-2 <?= isset($validation) && $validation->hasError('color_id') ? 'is-invalid' : ''; ?>">
                <label for="color">Color</label>
                <select id="color" name="color_id" class="form-control" required>
                    <option value="">Select Color</option>
                    <?php foreach ($colors as $colorGroup) : ?>
                        <?php foreach ($colorGroup as $color) : ?>
                            <option value="<?= esc($color['id']); ?>" class="color-option color-type-<?= esc($color['color_type_id']); ?>"
                                    <?= old('color_id', $sheet['color_id']) == $color['id'] ? 'selected' : ''; ?>>
                                <?= esc($color['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($validation) && $validation->hasError('color_id')) : ?>
                    <div class="invalid-feedback"><?= $validation->getError('color_id'); ?></div>
                <?php endif; ?>
            </div>

           
            <div class="form-group <?= isset($validation) && $validation->hasError('selling_price') ? 'is-invalid' : ''; ?>">
                <label for="selling_price">Selling Price (Per Board)</label>
                <div class="input-group">
                    <span class="input-group-text">Ksh.</span>
                    <input type="number" step="0.01" name="selling_price" class="form-control" id="selling_price" 
                           value="<?= old('selling_price', $sheet['selling_price']); ?>" placeholder="Enter selling price" required>
                </div>
                <?php if (isset($validation) && $validation->hasError('selling_price')) : ?>
                    <div class="invalid-feedback"><?= $validation->getError('selling_price'); ?></div>
                <?php endif; ?>
            </div>

             <div class="form-group <?= isset($validation) && $validation->hasError('discount') ? 'is-invalid' : ''; ?>">
                <label for="discount">Discount (%)</label>
                <div class="input-group">
                    <span class="input-group-text">%</span>
                    <input type="number" step="0.01" name="discount" class="form-control" id="discount" 
                           value="<?= old('discount', $sheet['discount']); ?>" placeholder="Enter discount" required>
                </div>
                <?php if (isset($validation) && $validation->hasError('discount')) : ?>
                    <div class="invalid-feedback"><?= $validation->getError('discount'); ?></div>
                <?php endif; ?>
            </div>

            <!-- Grain direction -->
            <div class="form-group mt-3">
                <?php
                    $grainValue = (string) old('grain_direction', \App\Models\SheetsModel::grainDirection($sheet));
                    $hasGrain   = (string) old('has_grain', $grainValue !== 'none' ? '1' : '0') === '1';
                    if ($grainValue === 'none') { $grainValue = 'length'; }
                ?>
                <div class="form-check">
                    <input type="hidden" name="has_grain" value="0">
                    <input type="checkbox" name="has_grain" value="1" class="form-check-input" id="has_grain" <?= $hasGrain ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="has_grain">Has grain</label>
                </div>
                <small class="form-text text-muted">Tick for woodgrain and other directional decors. Pieces on these boards are cut with their length along the grain and are never rotated.</small>

                <div class="mt-2" id="grain_direction_group" <?= $hasGrain ? '' : 'hidden'; ?>>
                    <label for="grain_direction">Grain direction</label>
                    <select name="grain_direction" id="grain_direction" class="form-control <?= isset($validation) && $validation->hasError('grain_direction') ? 'is-invalid' : ''; ?>" <?= $hasGrain ? '' : 'disabled'; ?>>
                        <option value="length" <?= $grainValue === 'length' ? 'selected' : ''; ?>>Along the length</option>
                        <option value="width" <?= $grainValue === 'width' ? 'selected' : ''; ?>>Along the width</option>
                    </select>
                    <?php if (isset($validation) && $validation->hasError('grain_direction')) : ?>
                        <div class="invalid-feedback"><?= $validation->getError('grain_direction'); ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <script>
                // Show the grain direction only when "Has grain" is ticked.
                (function () {
                    const box = document.getElementById('has_grain');
                    const group = document.getElementById('grain_direction_group');
                    const select = document.getElementById('grain_direction');
                    box.addEventListener('change', function () {
                        group.hidden = !box.checked;
                        select.disabled = !box.checked;
                    });
                })();
            </script>

            <!-- Submit Button -->
            <div class="form-group d-flex justify-content-center mt-2">
                <button type="submit" class="btn btn-primary">
                    Update
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const colorTypeSelect = document.getElementById('color_type');
        const colorSelect = document.getElementById('color');
        
        colorTypeSelect.addEventListener('change', function() {
            const selectedColorType = colorTypeSelect.value;

            const colorOptions = colorSelect.querySelectorAll('.color-option');
            colorOptions.forEach(option => {
                if (option.classList.contains('color-type-' + selectedColorType) || selectedColorType === "") {
                    option.style.display = "block";
                } else {
                    option.style.display = "none";
                }
            });

            if (selectedColorType === "") {
                colorSelect.value = "";
            }
        });

        colorTypeSelect.dispatchEvent(new Event('change'));
    });
</script>

<?= $this->endSection(); ?>
