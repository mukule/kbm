<?php /** Why a form was refused: $validation given to the view, or redirect()->back()->with('validation', $this->validator). */
$formErrors = isset($validation) ? $validation->getErrors() : (session()->has('validation') ? session('validation')->getErrors() : []); ?>
<?php if ($formErrors) : ?>
    <div class="alert alert-danger" role="alert">
        <?php foreach ($formErrors as $formError) : ?>
            <div><?= esc($formError); ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
