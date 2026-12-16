<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title); ?> | <?= esc(company()->name); ?></title>
    <link rel="shortcut icon" href="<?= esc(company()->faviconUrl(), 'attr'); ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset('assets/vendor/bootstrap-icons-1.11.3/bootstrap-icons.min.css'); ?>">
    <link rel="stylesheet" href="<?= asset('assets/vendor/bootstrap-5.3.3/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/auth.css'); ?>">
    <!-- Brand colours: keep last so it wins -->
    <link rel="stylesheet" href="<?= asset('assets/css/brand.css'); ?>">
</head>
<body class="d-flex justify-content-center align-items-center" style="height: 100vh; background-color: var(--kbm-surface);">
    <div class="login-container">
        <div class="header-section d-flex justify-content-center align-items-center mb-3">
            <img src="<?= esc(company()->logoUrl(), 'attr'); ?>" alt="<?= esc(company()->name, 'attr'); ?>" style="max-width: 150px;"> <!-- Max width for logo -->
        </div>
        <hr>
       
        <h3 class="text-center">Reset Password</h3>
        <hr>
        <?= $this->include('partials/messages'); ?>
        
        <form action="<?= site_url('/auth/update_password?token=' . esc($token)); ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= esc($token); ?>"> <!-- Ensure you pass the token -->
            
            <div class="form-group">
                <label for="new_password">New Password:</label>
                <input type="password" name="new_password" id="new_password" placeholder="Enter your new password" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password:</label>
                <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm your new password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Reset Password</button>
            <p class="text-center mt-3 mb-0">Remembered the password? <a href="<?= site_url('/login') ?>">Login</a></p>
        </form>
    </div>
<script src="<?= asset('assets/js/password-eye.js'); ?>"></script>
</body>
</html>

