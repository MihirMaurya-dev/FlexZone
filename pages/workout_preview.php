<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '../';
$activePage = 'home';
$pageTitle = 'Session Preview — FlexZone';
$bodyClass = 'app-shell';
$pageCss = 'workout';
$pageModule = 'workout_preview.js';

require_once __DIR__ . '/../includes/head.php';
requireLogin('join.php');
require_once __DIR__ . '/../includes/navbar.php';
?>
<main class="app-main">
    <div class="app-container">
        <header class="page-header">
            <div>
                <div class="page-eyebrow">Pre-Flight Check</div>
                <h1 class="page-title" id="preview-title">Building Session...</h1>
                <p class="page-subtitle" id="preview-details" aria-live="polite">Selecting exercises calibrated to your equipment and goals.</p>
            </div>
            <div class="page-actions">
                <a href="home.php" class="btn btn-secondary" id="preview-back-btn">
                    <i class="bx bx-left-arrow-alt" aria-hidden="true"></i>
                    <span>Back</span>
                </a>
                <button type="button" class="btn btn-primary btn-lg" id="start-workout-btn" disabled>
                    <i class="bx bx-play" aria-hidden="true"></i>
                    <span>Launch Live HUD</span>
                </button>
            </div>
        </header>

        <section class="bento-grid">
            <article class="card col-4">
                <div class="kpi-label">Exercises</div>
                <div class="kpi-value" id="preview-ex-count">--</div>
            </article>
            <article class="card col-4">
                <div class="kpi-label">Total Working Sets</div>
                <div class="kpi-value" id="preview-set-count">--</div>
            </article>
            <article class="card card-accent col-4">
                <div class="kpi-label">Estimated Duration</div>
                <div class="kpi-value accent-text" id="preview-est-mins">-- min</div>
            </article>

            <article class="card col-12">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-list-ul" aria-hidden="true"></i> Session Sequence</h2>
                    <button type="button" class="btn btn-ghost btn-sm" id="regenerate-btn">
                        <i class="bx bx-refresh" aria-hidden="true"></i>
                        <span>Shuffle Plan</span>
                    </button>
                </div>
                <div class="preview-list" id="preview-list">
                    <div class="empty-state">Generating your session plan...</div>
                </div>
            </article>
        </section>
    </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
