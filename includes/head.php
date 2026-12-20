<?php
declare(strict_types=1);

if (!defined('FLEXZONE_APP')) {
    define('FLEXZONE_APP', true);
}
require_once __DIR__ . '/../php/core/bootstrap.php';
require_once __DIR__ . '/../php/core/auth.php';

$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$basePath = $basePath ?? '';
$activePage = $activePage ?? '';
$pageTitle = $pageTitle ?? 'FlexZone — Performance Lab & Training';
$pageDescription = $pageDescription ?? 'FlexZone Performance Lab — adaptive garage workouts, live multi-set training HUD, 100 animated exercises, and progressive overload 1RM analytics.';
$bodyClass = $bodyClass ?? '';
$pageCss = $pageCss ?? '';
$loadChartJs = $loadChartJs ?? false;

$ver = static function (string $relPath): string {
    $full = FLEXZONE_ROOT . '/' . ltrim($relPath, '/');
    return is_file($full) ? (string)filemtime($full) : '2';
};

$scriptDir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
$levelsUp = substr_count($basePath, '../');
while ($levelsUp > 0 && $scriptDir !== '') {
    $scriptDir = rtrim(str_replace('\\', '/', dirname($scriptDir)), '/');
    $levelsUp--;
}
$appWebRoot = ($scriptDir === '' ? '' : $scriptDir) . '/';

$sharedModules = [
    'js/core/api.js',
    'js/core/dom.js',
    'js/core/state.js',
    'js/core/theme.js',
    'js/exercises/svg_library.js',
];
$importMapEntries = [];
foreach ($sharedModules as $mod) {
    $absMod = $appWebRoot . $mod;
    $importMapEntries[$absMod] = $absMod . '?v=' . $ver($mod);
}
$importMapJson = json_encode(['imports' => $importMapEntries], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo $e($pageDescription); ?>">
    <meta name="csrf-token" content="<?php echo $e($csrfToken); ?>">
    <meta name="app-base" content="<?php echo $e($basePath); ?>">
    <meta name="theme-color" content="#0A0B0F">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="FlexZone">
    <title><?php echo $e($pageTitle); ?></title>
    <link rel="icon" type="image/png" href="<?php echo $e($basePath); ?>icon.png?v=<?php echo $ver('icon.png'); ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?php echo $e($basePath); ?>assets/icons/icon-192.png?v=<?php echo $ver('assets/icons/icon-192.png'); ?>">
    <link rel="shortcut icon" href="<?php echo $e($basePath); ?>favicon.ico?v=<?php echo $ver('favicon.ico'); ?>">
    <link rel="apple-touch-icon" href="<?php echo $e($basePath); ?>assets/icons/apple-touch-icon.png?v=<?php echo $ver('assets/icons/apple-touch-icon.png'); ?>">
    <link rel="manifest" href="<?php echo $e($basePath); ?>manifest.webmanifest?v=<?php echo $ver('manifest.webmanifest'); ?>" crossorigin="use-credentials">
    <?php if (is_string($importMapJson)): ?>
    <script type="importmap"><?php echo $importMapJson; ?></script>
    <?php endif; ?>

    <script>
        (function () {
            try {
                var t = localStorage.getItem('fz_theme') || 'dark';
                var root = document.documentElement;
                root.classList.remove('theme-light', 'theme-oled');
                var metaTheme = document.querySelector('meta[name="theme-color"]');
                if (t === 'light') {
                    root.classList.add('theme-light');
                    if (metaTheme) metaTheme.setAttribute('content', '#F3F5F8');
                } else if (t === 'oled') {
                    root.classList.add('theme-oled');
                    if (metaTheme) metaTheme.setAttribute('content', '#000000');
                } else if (metaTheme) {
                    metaTheme.setAttribute('content', '#0A0B0F');
                }
                <?php if (strpos($bodyClass, 'hud-mode') === false): ?>
                if (localStorage.getItem('fz_sidebar_compact') === '1') {
                    root.classList.add('sidebar-compact');
                }
                <?php endif; ?>
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">

    <link rel="stylesheet" href="<?php echo $e($basePath); ?>css/tokens.css?v=<?php echo $ver('css/tokens.css'); ?>">
    <link rel="stylesheet" href="<?php echo $e($basePath); ?>css/base.css?v=<?php echo $ver('css/base.css'); ?>">
    <link rel="stylesheet" href="<?php echo $e($basePath); ?>css/layout.css?v=<?php echo $ver('css/layout.css'); ?>">
    <link rel="stylesheet" href="<?php echo $e($basePath); ?>css/components.css?v=<?php echo $ver('css/components.css'); ?>">
    <?php if ($pageCss !== ''): ?>
        <link rel="stylesheet" href="<?php echo $e($basePath); ?>css/pages/<?php echo $e($pageCss); ?>.css?v=<?php echo $ver("css/pages/{$pageCss}.css"); ?>">
    <?php endif; ?>

    <?php if ($loadChartJs): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" defer></script>
    <?php endif; ?>
</head>
<body class="<?php echo $e($bodyClass); ?>">
