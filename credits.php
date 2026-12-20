<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '';
$activePage = 'credits';
$pageTitle = 'Credits & Open Source — FlexZone';
$pageCss = 'landing';

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/public_header.php';
?>
<main class="editorial-container">
    <div class="page-header">
        <div>
            <div class="page-eyebrow">Acknowledgments</div>
            <h1 class="page-title">Credits &amp; Stack</h1>
            <p class="page-subtitle">FlexZone v2.0 Performance Lab built with modern web standards and open tooling.</p>
        </div>
    </div>

    <div class="bento-grid">
        <article class="card col-6">
            <h2 class="card-title"><i class="bx bx-code-alt" aria-hidden="true"></i> Core Architecture</h2>
            <p class="muted">PHP 8+, MySQL / MariaDB, Apache, Vanilla ES Modules, and custom Dribbble-inspired anatomical vector exercise illustrations.</p>
        </article>
        <article class="card col-6">
            <h2 class="card-title"><i class="bx bx-library" aria-hidden="true"></i> Typography &amp; Libraries</h2>
            <p class="muted">Chart.js 4 for progressive overload and body telemetry charts, Boxicons for iconography, and Barlow Condensed / Inter / JetBrains Mono typography.</p>
        </article>
    </div>
</main>
<?php
require_once __DIR__ . '/includes/public_footer.php';
require_once __DIR__ . '/includes/footer.php';
?>
