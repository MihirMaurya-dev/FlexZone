<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '';
$activePage = 'privacy';
$pageTitle = 'Privacy Policy — FlexZone';
$pageCss = 'landing';

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/public_header.php';
?>
<main class="editorial-container">
    <div class="page-header">
        <div>
            <div class="page-eyebrow">Updated December 2026</div>
            <h1 class="page-title">Privacy Policy</h1>
            <p class="page-subtitle">How FlexZone collects, secures, and gives you control over your training and physique data.</p>
        </div>
    </div>

    <article class="card">
        <h2 class="card-title">1. Data We Store</h2>
        <p class="muted">We store your account credentials (passwords hashed with bcrypt), training biometrics (height, weight, DOB, goal, activity level), workout logs, progressive overload entries, body measurements, and optional private progress photos.</p>

        <h2 class="card-title" style="margin-top:10px;">2. Private Progress Photos</h2>
        <p class="muted">Uploaded progress photos are stripped of EXIF metadata, re-encoded on upload, blocked from direct public HTTP access, and served solely through authenticated ownership-verified endpoints.</p>

        <h2 class="card-title" style="margin-top:10px;">3. Leaderboard Controls &amp; Export</h2>
        <p class="muted">You can hide your profile from public leaderboards anytime inside Profile &gt; Preferences &amp; Privacy, and export your workout logs as CSV at any time.</p>
    </article>
</main>
<?php
require_once __DIR__ . '/includes/public_footer.php';
require_once __DIR__ . '/includes/footer.php';
?>
