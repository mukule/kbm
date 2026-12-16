<?php
/**
 * KBM error page shown in production for every error except 404
 * (500, 403, 503, ...). CodeIgniter passes $code (HTTP status).
 *
 * Something has already gone wrong when this renders, so it must not
 * depend on the database, session or anything that could fail again:
 * URL helpers are wrapped, and only local static assets are used.
 * The exception message is never shown here (it is in writable/logs).
 */
$code = isset($code) && is_int($code) && $code >= 400 ? $code : 500;

$url = static function (string $path = ''): string {
    try {
        if (! function_exists('base_url')) {
            helper('url');
        }
        if (function_exists('asset') && $path !== '' && preg_match('/\.(css|js)$/', $path)) {
            return asset($path);
        }
        return base_url($path);
    } catch (Throwable $e) {
        return '/' . ltrim($path, '/');
    }
};

$copy = [
    400 => ['Bad request', 'The request could not be understood. Please check what you entered and try again.'],
    401 => ['Please sign in', 'You need to be signed in to view this page.'],
    403 => ['Access denied', "You don't have permission to view this page. If you think this is a mistake, contact an administrator."],
    405 => ['Action not allowed', "That action can't be done from this page. Go back and try again."],
    429 => ['Too many requests', 'Please wait a moment before trying again.'],
    503 => ['Temporarily unavailable', "We're doing some maintenance. Please try again in a few minutes."],
];
[$heading, $text] = $copy[$code] ?? [
    'Something went wrong',
    "We hit an unexpected problem while loading this page. It has been logged and we'll look into it. Please try again in a moment.",
];
// Name and logo from Settings -> Company Profile; built-in values if that can't be read here.
$brandName = 'Koisa Board Masters Limited'; $brandShort = 'KBM';
$brandLogo = $url('assets/images/logo.jpeg'); $brandFav = $url('assets/images/logo.png');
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
    <title><?= htmlspecialchars($brandShort, ENT_QUOTES); ?> - <?= htmlspecialchars($heading, ENT_QUOTES); ?></title>
    <link rel="shortcut icon" href="<?= htmlspecialchars($brandFav, ENT_QUOTES); ?>" type="image/png">
    <link rel="stylesheet" href="<?= $url('assets/vendor/bootstrap-5.3.3/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?= $url('assets/vendor/bootstrap-icons-1.11.3/bootstrap-icons.min.css'); ?>">
    <link rel="stylesheet" href="<?= $url('assets/css/brand.css'); ?>">
    <link rel="stylesheet" href="<?= $url('assets/css/error-page.css'); ?>">
</head>
<body>
    <main class="nf-card <?= $code >= 500 ? 'is-error' : ''; ?>">
        <a href="<?= $url(); ?>">
            <img src="<?= htmlspecialchars($brandLogo, ENT_QUOTES); ?>" alt="<?= htmlspecialchars($brandName, ENT_QUOTES); ?>" class="nf-logo img-fluid">
        </a>

        <div class="nf-code"><?= $code; ?></div>
        <div class="nf-rule"></div>

        <h1 class="h4 nf-title mb-2"><?= htmlspecialchars($heading, ENT_QUOTES); ?></h1>
        <p class="mb-4"><?= htmlspecialchars($text, ENT_QUOTES); ?></p>

        <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center">
            <?php if ($code >= 500) : ?>
                <a href="" class="btn btn-primary px-4" onclick="location.reload(); return false;">
                    <i class="bi bi-arrow-clockwise me-1"></i> Try again
                </a>
            <?php else : ?>
                <a href="<?= $url('home'); ?>" class="btn btn-primary px-4">
                    <i class="bi bi-house-door me-1"></i> Go to dashboard
                </a>
            <?php endif; ?>
            <a href="<?= $url(); ?>" class="btn btn-outline-secondary px-4" id="nf-back">
                <i class="bi bi-arrow-left me-1"></i> Go back
            </a>
        </div>

        <p class="nf-footer mt-4 mb-0"><?= htmlspecialchars($brandName, ENT_QUOTES); ?></p>
    </main>

    <script>
        document.getElementById('nf-back').addEventListener('click', function (e) {
            if (document.referrer && document.referrer.indexOf(location.origin) === 0 && history.length > 1) {
                e.preventDefault();
                history.back();
            }
        });
    </script>
</body>
</html>
