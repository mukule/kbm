<?php
/**
 * KBM "page not found" page. Rendered by CodeIgniter for every 404
 * (unknown route, PageNotFoundException), with or without a session,
 * so it is self-contained and uses only local assets.
 */
helper('url');
// Name and logo from Settings -> Company Profile; built-in values if that can't be read here.
$brandName = 'Koisa Board Masters Limited'; $brandShort = 'KBM';
$brandLogo = base_url('assets/images/logo.jpeg'); $brandFav = base_url('assets/images/logo.png');
try {
    if (! function_exists('company')) { helper('company'); }
    $brandName = company()->name; $brandShort = company()->shortName;
    $brandLogo = company()->logoUrl(); $brandFav = company()->faviconUrl();
} catch (\Throwable $e) {
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= htmlspecialchars($brandShort, ENT_QUOTES); ?> - Page Not Found</title>
    <link rel="shortcut icon" href="<?= htmlspecialchars($brandFav, ENT_QUOTES); ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset('assets/vendor/bootstrap-5.3.3/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?= asset('assets/vendor/bootstrap-icons-1.11.3/bootstrap-icons.min.css'); ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/brand.css'); ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/error-page.css'); ?>">
</head>
<body>
    <main class="nf-card">
        <a href="<?= base_url(); ?>">
            <img src="<?= htmlspecialchars($brandLogo, ENT_QUOTES); ?>" alt="<?= htmlspecialchars($brandName, ENT_QUOTES); ?>" class="nf-logo img-fluid">
        </a>

        <div class="nf-code">404</div>
        <div class="nf-rule"></div>

        <h1 class="h4 nf-title mb-2">Page not found</h1>
        <p class="mb-4">
            The page you are looking for doesn't exist or may have been moved.
            Check the address, or use one of the links below.
        </p>

        <?php if (ENVIRONMENT !== 'production' && ! empty($message)) : ?>
            <!-- Development only: the router's message, to help debugging -->
            <p class="nf-detail text-start mb-4"><i class="bi bi-info-circle me-1"></i><?= esc($message); ?></p>
        <?php endif; ?>

        <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center">
            <a href="<?= base_url('home'); ?>" class="btn btn-primary px-4">
                <i class="bi bi-house-door me-1"></i> Go to dashboard
            </a>
            <a href="<?= base_url(); ?>" class="btn btn-outline-secondary px-4" id="nf-back">
                <i class="bi bi-arrow-left me-1"></i> Go back
            </a>
        </div>

        <p class="nf-footer mt-4 mb-0"><?= htmlspecialchars($brandName, ENT_QUOTES); ?></p>
    </main>

    <script>
        // "Go back" returns to the previous page when there is one in this site.
        document.getElementById('nf-back').addEventListener('click', function (e) {
            if (document.referrer && document.referrer.indexOf(location.origin) === 0 && history.length > 1) {
                e.preventDefault();
                history.back();
            }
        });
    </script>
</body>
</html>
