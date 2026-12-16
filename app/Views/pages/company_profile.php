<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<?php
    $errors = session()->getFlashdata('errors') ?? [];
    $val = static fn (string $key) => old($key, $row[$key] ?? '');
    $field = static function (string $key, string $label, string $help = '', string $type = 'text', bool $required = false) use ($errors, $val) {
        $invalid = isset($errors[$key]) ? ' is-invalid' : '';
        $html = "<div class='form-group'><label for='cp-{$key}'>" . esc($label) . ($required ? ' <span class="text-danger">*</span>' : '') . '</label>'
            . "<input type='{$type}' name='{$key}' id='cp-{$key}' class='form-control{$invalid}' value='" . esc($val($key), 'attr') . "'" . ($required ? ' required' : '') . '>';
        if (isset($errors[$key])) {
            $html .= "<div class='invalid-feedback'>" . esc($errors[$key]) . '</div>';
        } elseif ($help !== '') {
            $html .= "<small class='form-text text-muted'>" . esc($help) . '</small>';
        }

        return $html . '</div>';
    };
?>
<div class="container-fluid p-0 mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0 text-gray-800"><?= esc($title); ?></h1>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success"><?= esc(session()->getFlashdata('success')); ?></div>
    <?php endif; ?>
    <?php if ($errors): ?>
        <div class="alert alert-danger">Please fix the highlighted fields.</div>
    <?php endif; ?>

    <form action="<?= base_url('company-profile'); ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field(); ?>
        <div class="row">
            <div class="col-lg-7 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Business details</h6></div>
                    <div class="card-body">
                        <?= $field('name', 'Business name', 'Shown in page titles, the login page, emails and on every document.', 'text', true); ?>
                        <?= $field('short_name', 'Short name', 'Used where space is tight, e.g. browser tabs and the email sender name.', 'text', true); ?>
                        <?= $field('address', 'Address', 'Leave empty to leave it off documents.'); ?>
                        <div class="form-row">
                            <div class="col-md-6"><?= $field('phone', 'Phone'); ?></div>
                            <div class="col-md-6"><?= $field('email', 'Email', '', 'email'); ?></div>
                        </div>
                        <?= $field('website', 'Website', 'Optional, e.g. www.example.co.ke'); ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-5 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Logo</h6></div>
                    <div class="card-body">
                        <div class="border rounded p-3 mb-3 text-center bg-white">
                            <img src="<?= esc($company->logoUrl(), 'attr'); ?>" alt="Current logo" id="cp-logo-preview" style="max-width: 100%; max-height: 140px;">
                            <div class="small text-muted mt-2"><?= $company->hasCustomLogo() ? 'Uploaded logo' : 'Built-in logo'; ?></div>
                        </div>
                        <div class="form-group">
                            <label for="cp-logo">Upload a new logo</label>
                            <input type="file" name="logo" id="cp-logo" accept="image/png,image/jpeg,image/webp"
                                   class="form-control-file<?= isset($errors['logo']) ? ' is-invalid' : ''; ?>">
                            <?php if (isset($errors['logo'])): ?>
                                <div class="invalid-feedback d-block"><?= esc($errors['logo']); ?></div>
                            <?php else: ?>
                                <small class="form-text text-muted">PNG, JPG or WebP, up to 2 MB. A wide logo on a transparent background works best. It is used on every page, in the browser tab and on documents.</small>
                            <?php endif; ?>
                        </div>
                        <?php if ($company->hasCustomLogo()): ?>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="cp-remove" name="remove_logo" value="1">
                                <label class="custom-control-label" for="cp-remove">Go back to the built-in logo</label>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">How it looks on documents</h6></div>
            <div class="card-body text-center">
                <img src="<?= esc($company->docLogoUrl(), 'attr'); ?>" alt="" style="max-height: 64px; max-width: 220px;">
                <div class="h5 font-weight-bold mt-2 mb-1" style="letter-spacing: .05em;"><?= esc(mb_strtoupper($company->name)); ?></div>
                <?php if ($company->address !== ''): ?><div class="small"><?= esc($company->address); ?></div><?php endif; ?>
                <div class="small"><?= esc($company->contacts('  ·  ')); ?></div>
                <hr style="border-top: 2px solid var(--kbm-primary, #089DD5);">
                <div class="small text-muted">Quotations, invoices and reports made after you save will use these details. Documents already sent keep what they showed.</div>
            </div>
        </div>

        <div class="text-right mb-5">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save</button>
        </div>
    </form>
</div>

<script>
document.getElementById('cp-logo').addEventListener('change', function () {
    var f = this.files && this.files[0];
    if (f && /^image\/(png|jpeg|webp)$/.test(f.type)) {
        document.getElementById('cp-logo-preview').src = URL.createObjectURL(f);
    }
});
</script>
<?= $this->endSection(); ?>
