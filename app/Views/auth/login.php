<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title); ?> | <?= esc(company()->name); ?></title>
    <link rel="shortcut icon" href="<?= esc(company()->faviconUrl(), 'attr'); ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset('assets/vendor/bootstrap-5.3.3/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?= asset('assets/vendor/bootstrap-icons-1.11.3/bootstrap-icons.min.css'); ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/auth.css'); ?>">
    <!-- Brand colours: keep last so it wins -->
    <link rel="stylesheet" href="<?= asset('assets/css/brand.css'); ?>">
</head>
<body style="height: 100vh; display: flex; align-items: center; justify-content: center;">

<div class="container justify-content-center">
    <div class="container d-flex justify-content-center align-items-center vh-100">
        <div class="row shadow-lg rounded-3 overflow-hidden bg-white" style="width: 90%; max-width: 900px;">
            
            <div class="col-md-6 p-5">
                <div class="text-center">
                    <img src="<?= esc(company()->logoUrl(), 'attr'); ?>" alt="<?= esc(company()->name, 'attr'); ?>" class="img-fluid" style="max-width: 100px;">
                </div>
                <hr>
                <h3 class="text-center">SIGN IN</h3>
                <?= $this->include('partials/messages'); ?>
                <form action="<?= base_url('/login') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="username" class="form-label">Username:</label>
                        <input type="text" name="username" id="username" placeholder="Enter username or Email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password:</label>
                        <div class="position-relative">
                            <input type="password" name="password" id="password" placeholder="Enter Password" class="form-control" required>
                            <i class="bi bi-eye-slash toggle-password" style="position: absolute; top: 50%; right: 15px; transform: translateY(-50%); cursor: pointer;"></i>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Login</button>
                    <a href="<?= base_url('/forgot_password') ?>" class="btn btn-link d-block mt-2">FORGOT PASSWORD? RESET</a>
                </form>

                <div class="mt-3 text-center d-md-none">
                    <p>New here? <a href="<?= base_url('/register') ?>">Create an account</a></p>
                </div>
            </div>

            <div class="col-md-6 right-section p-3 d-none d-md-flex">
                <div class="text-center mb-4">
                    <div class="mb-1">
                        <i class="bi bi-person" style="font-size: 50px;"></i>
                    </div>
                    <h3 class="mb-1"><?= esc(mb_strtoupper(company()->name)); ?></h3>
                    <hr class="my-3">
                    <h4 class="mb-1">New Here?</h4>
                    <p class="mb-2">Create an account with us to submit your first order.</p>
                    <a href="<?= base_url('/register') ?>" class="btn btn-secondary">Sign Up</a>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="<?= asset('assets/vendor/jquery/jquery-3.6.0.min.js'); ?>"></script>
<script src="<?= asset('assets/vendor/bootstrap-5.3.3/js/bootstrap.bundle.min.js'); ?>"></script>

<script>
    // Toggle password visibility
    $(document).ready(function() {
        $('.toggle-password').click(function() {
            const input = $(this).siblings('input');
            const type = input.attr('type') === 'password' ? 'text' : 'password';
            input.attr('type', type);
            $(this).toggleClass('bi-eye bi-eye-slash');
        });
    });
</script>

</body>
</html>