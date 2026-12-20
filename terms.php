<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '';
$activePage = 'terms';
$pageTitle = 'Terms of Service — FlexZone';
$pageCss = 'landing';

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/public_header.php';
?>
<main class="editorial-container">
    <div class="page-header">
        <div>
            <div class="page-eyebrow">Updated December 2026</div>
            <h1 class="page-title">Terms of Service</h1>
            <p class="page-subtitle">Guidelines for using the FlexZone training platform safely and responsibly.</p>
        </div>
    </div>

    <article class="card">
        <h2 class="card-title">1. Fitness &amp; Medical Disclaimer</h2>
        <p class="muted">FlexZone provides structured workout plans and telemetry estimates for informational and fitness-tracking purposes only. Always consult a qualified healthcare professional before beginning an intense exercise regimen.</p>

        <h2 class="card-title" style="margin-top:10px;">2. Account Responsibility</h2>
        <p class="muted">You are responsible for safeguarding your account password and ensuring uploaded content complies with applicable laws and community standards.</p>

        <h2 class="card-title" style="margin-top:10px;">3. Service Availability</h2>
        <p class="muted">We continually improve FlexZone v2.0 and reserve the right to update features, exercise libraries, and security controls to protect user data.</p>
    </article>
</main>
<?php
require_once __DIR__ . '/includes/public_footer.php';
require_once __DIR__ . '/includes/footer.php';
?>
