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
                <h3 class="text-center">CREATE AN ACCOUNT</h3>
                <?= $this->include('partials/messages'); ?>
                <form action="<?= site_url('/register') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <input type="text" name="username" id="username" value="<?= old('username') ?>" class="form-control" placeholder="Username" required>
                    </div>
                    <div class="mb-3">
                        <input type="email" name="email" id="email" value="<?= old('email') ?>" class="form-control" placeholder="Email" required>
                    </div>
                    <div class="mb-3">
                        <input type="text" name="phone" id="phone" value="<?= old('phone') ?>" class="form-control" placeholder="Phone" required>
                    </div>
                    <div class="mb-3">
                        <input type="text" name="company" id="company" value="<?= old('company') ?>" class="form-control" placeholder="Company Name" required>
                    </div>
                    <div class="mb-3 position-relative">
                        <input type="password" name="password" id="password" class="form-control" placeholder="Password" required>
                        <i class="bi bi-eye-slash toggle-password" data-target="#password" style="position: absolute; top: 50%; right: 15px; transform: translateY(-50%); cursor: pointer;"></i>
                    </div>
                    <div class="mb-3 position-relative">
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Confirm Password" required>
                        <i class="bi bi-eye-slash toggle-password" data-target="#confirm_password" style="position: absolute; top: 50%; right: 15px; transform: translateY(-50%); cursor: pointer;"></i>
                        <small id="passwordHelp" class="form-text text-danger d-none">Passwords do not match.</small>
                    </div>
                    <button type="submit" id="registerBtn" class="btn btn-primary w-100">Register</button>
                </form>

                <div class="mt-3 text-center d-md-none">
                    <p>Already have an account? <a href="<?= site_url('/login') ?>">Login</a></p>
                </div>
            </div>

            <div class="col-md-6 right-section p-3 d-none d-md-flex">
                <div class="text-center mb-4">
                    <div class="mb-1">
                        <i class="bi bi-person-plus" style="font-size: 50px;"></i>
                    </div>
                    <h3 class="mb-1"><?= esc(mb_strtoupper(company()->name)); ?></h3>
                    <hr class="my-3">
                    <h4 class="mb-1">Welcome Back!</h4>
                    <p class="mb-2">Already have an account? Sign in and place your order.</p>
                    <a href="<?= site_url('/login') ?>" class="btn btn-secondary">Login</a>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="<?= asset('assets/vendor/jquery/jquery-3.6.0.min.js'); ?>"></script>
<script src="<?= asset('assets/vendor/bootstrap-5.3.3/js/bootstrap.bundle.min.js'); ?>"></script>

<script>
    $(document).ready(function () {
        // Password match checker
        $('#password, #confirm_password').on('keyup', function () {
            const password = $('#password').val();
            const confirm = $('#confirm_password').val();
            if (password && confirm && password !== confirm) {
                $('#passwordHelp').removeClass('d-none');
                $('#registerBtn').prop('disabled', true);
            } else {
                $('#passwordHelp').addClass('d-none');
                $('#registerBtn').prop('disabled', false);
            }
        });

        // Toggle password visibility
        $('.toggle-password').click(function () {
            const input = $($(this).data('target'));
            const type = input.attr('type') === 'password' ? 'text' : 'password';
            input.attr('type', type);
            $(this).toggleClass('bi-eye bi-eye-slash');
        });
    });
</script>

</body>
</html>
