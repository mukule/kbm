<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title); ?> | <?= esc(company()->name); ?></title>
    <link rel="shortcut icon" href="<?= esc(company()->faviconUrl(), 'attr'); ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset('assets/vendor/bootstrap-5.3.3/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/auth.css'); ?>">
    <!-- Brand colours: keep last so it wins -->
    <link rel="stylesheet" href="<?= asset('assets/css/brand.css'); ?>">
</head>
<body class="d-flex justify-content-center align-items-center" style="height: 100vh; background-color: var(--kbm-surface);">
    <div class="login-container">
        <div class="header-section d-flex justify-content-center align-items-center mb-3">
            <img src="<?= esc(company()->logoUrl(), 'attr'); ?>" alt="<?= esc(company()->name, 'attr'); ?>" class="img-fluid" style="max-width: 150px;"> <!-- Set max width for logo size -->
        </div>
        <hr>
       
        <h3 class="text-center">Forget Password</h3>
        <hr>
        <?= $this->include('partials/messages'); ?>
        <form action="<?= site_url('/forgot_password') ?>" method="post">
            <?= csrf_field() ?>
            <div class="form-group">
                <input type="email" name="email" id="email" placeholder="Enter your email" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Reset</button>
            <a href="<?= site_url('/login') ?>" class="btn btn-link1">Back to Login</a>
        </form>
    </div>
</body>
</html>
