<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>

<div class="container p-0 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="<?= base_url('/board-types/' . esc($slug) . '/boards'); ?>" class="btn btn-primary">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <h2 class="text-center flex-grow-1"><?= esc($title); ?></h2>
    </div>
    <hr>
    
    <?= $this->include('partials/messages'); ?>
    <?= $this->include('partials/form_errors'); ?>
    
    <div class="content bg-white p-4 rounded shadow-sm">
        <form action="<?= base_url('/sheets/create/' . esc($slug)); ?>" method="post">
            <?= csrf_field(); ?>

            <div class="form-group">
                <label for="name">Board Name</label>
                <input type="text" name="name" class="form-control" id="name" value="<?= old('name'); ?>" placeholder="Enter Board name" required>
            </div>

            <div class="form-group mt-2">
                <label for="code">Code</label>
                <input type="text" name="code" class="form-control text-uppercase" id="code" maxlength="10"
                       value="<?= esc(old('code')); ?>" placeholder="e.g. WTIM" pattern="[A-Za-z0-9]{1,10}" aria-describedby="code-help">
                <small id="code-help" class="form-text text-muted">Short code printed on cutting lists with each piece's ref (WTIM-A). Letters and digits, up to 10. Leave empty to make one from the name.</small>
            </div>

           

            <div class="form-group mt-2">
                <label for="length">Length</label>
                <div class="input-group">
                    <input type="number" step="0.01" name="length" class="form-control" id="length" value="<?= old('length'); ?>" placeholder="Enter length" required>
                    <span class="input-group-text"><?= esc($unit_name); ?></span>
                </div>
            </div>
             <div class="form-group mt-2">
                <label for="width">Width</label>
                <div class="input-group">
                    <input type="number" step="0.01" name="width" class="form-control" id="width" value="<?= old('width'); ?>" placeholder="Enter width" required>
                    <span class="input-group-text"><?= esc($unit_name); ?></span>
                </div>
            </div>

            <div class="form-group mt-2">
                <label for="height">Thickness</label>
                <div class="input-group">
                    <input type="number" step="0.01" name="height" class="form-control" id="height" value="<?= old('height'); ?>" placeholder="Enter Thickness" required>
                    <span class="input-group-text"><?= esc($unit_name); ?></span>
                </div>
            </div>

            <!-- Color Type and Color Selection -->
            <div class="form-group mt-3">
                <label for="color_type">Color Type</label>
                <select id="color_type" name="color_type_id" class="form-control" required>
                    <option value="">Select Color Type</option>
                    <?php foreach ($colorTypes as $colorType) : ?>
                        <option value="<?= esc($colorType['id']); ?>" <?= old('color_type_id') == $colorType['id'] ? 'selected' : ''; ?>>
                            <?= esc($colorType['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group mt-2">
                <label for="color">Color</label>
                <select id="color" name="color_id" class="form-control" required>
                    <option value="">Select Color</option>
                    <?php foreach ($colors as $colorList) : ?>
                        <?php foreach ($colorList as $color) : ?>
                            <option value="<?= esc($color['id']); ?>" class="color-option color-type-<?= esc($color['color_type_id']); ?>" 
                                    <?= old('color_id') == $color['id'] ? 'selected' : ''; ?>>
                                <?= esc($color['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Stock and Selling Price -->
            <div class="form-group mt-2">
                <label for="stock">Opening stock</label>
                <input type="number" min="0" step="1" name="stock" class="form-control" id="stock" value="<?= old('stock'); ?>" placeholder="Enter stock" required>
            </div>

            <div class="form-group mt-2">
                <label for="selling_price">Selling Price (Per Board)</label>
                <input type="number" step="0.01" name="selling_price" class="form-control" id="selling_price" value="<?= old('selling_price'); ?>" placeholder="Enter selling price" required>
            </div>
            <div class="form-group mt-2">
            <label for="discount">Discount (%)</label>
            <input type="number" step="0.01" name="discount" class="form-control" id="discount" 
                value="<?= old('discount'); ?>" placeholder="Enter discount percentage (e.g., 10)" min="0" max="100">
        </div>

            <div class="form-group mt-3">
                <?php
                    $grainValue = (string) old('grain_direction', 'none');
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
            
            <div class="form-group d-flex justify-content-center mt-2">
                <button type="submit" class="btn btn-primary">
                    Submit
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
