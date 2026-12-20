<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '../';
$activePage = 'dashboard';
$pageTitle = 'Analytics Dashboard — FlexZone';
$bodyClass = 'app-shell';
$pageCss = 'analytics';
$pageModule = 'dashboard.js';
$loadChartJs = true;

require_once __DIR__ . '/../includes/head.php';
requireLogin('join.php');
require_once __DIR__ . '/../includes/navbar.php';
?>
<main class="app-main">
    <div class="app-container">
        <header class="page-header">
            <div>
                <div class="page-eyebrow">Telemetry &amp; Trends</div>
                <h1 class="page-title">Performance Dashboard</h1>
                <p class="page-subtitle">Track training volume, caloric output, and body composition over time.</p>
            </div>
            <div class="page-actions">
                <div class="segmented" id="dashboard-time-filter" role="group" aria-label="KPI summary timeframe">
                    <button type="button" class="seg-btn active" data-filter="all">All Time</button>
                    <button type="button" class="seg-btn" data-filter="30">30 Days</button>
                    <button type="button" class="seg-btn" data-filter="7">7 Days</button>
                </div>
                <a href="custom_workout.php" class="btn btn-primary">
                    <i class="bx bx-plus" aria-hidden="true"></i>
                    <span>New Session</span>
                </a>
            </div>
        </header>

        <section class="bento-grid" aria-label="Performance metrics">
            <article class="card col-3">
                <div class="card-header">
                    <span class="kpi-label">Total Workouts</span>
                    <i class="bx bx-dumbbell accent-text" aria-hidden="true"></i>
                </div>
                <div class="kpi-value" id="kpi-workouts">0</div>
                <span class="muted" id="kpi-filter-note" style="font-size:0.82rem;">Filtered totals</span>
            </article>

            <article class="card col-3">
                <div class="card-header">
                    <span class="kpi-label">Active Time</span>
                    <i class="bx bx-time-five accent-text" aria-hidden="true"></i>
                </div>
                <div class="kpi-value" id="kpi-duration">0m</div>
                <span class="muted" style="font-size:0.82rem;">Logged training time</span>
            </article>

            <article class="card col-3">
                <div class="card-header">
                    <span class="kpi-label">Energy Burned</span>
                    <i class="bx bxs-flame accent-text" aria-hidden="true"></i>
                </div>
                <div class="kpi-value" id="kpi-calories">0 kcal</div>
                <span class="muted" style="font-size:0.82rem;">MET-adjusted output</span>
            </article>

            <article class="card card-accent col-3">
                <div class="card-header">
                    <span class="kpi-label">This Week</span>
                    <span class="pill pill-accent" id="kpi-weekly-pct">0%</span>
                </div>
                <div class="kpi-value" id="kpi-weekly">0 / 5</div>
                <span class="muted" style="font-size:0.82rem;">Current week target</span>
            </article>

            <article class="card col-7">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-bar-chart-alt-2" aria-hidden="true"></i> Training Volume</h2>
                    <div class="segmented" id="activity-chart-toggles" role="group" aria-label="Activity chart range">
                        <button type="button" class="seg-btn active" data-range="7">7D</button>
                        <button type="button" class="seg-btn" data-range="30">30D</button>
                        <button type="button" class="seg-btn" data-range="90">90D</button>
                    </div>
                </div>
                <div class="chart-box">
                    <canvas id="activity-chart" aria-label="Training duration chart"></canvas>
                </div>
            </article>

            <article class="card col-5">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-line-chart" aria-hidden="true"></i> Weight Trend</h2>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span class="pill" id="weight-unit-badge">kg</span>
                        <a href="profile.php#weight-section" class="btn btn-ghost btn-sm">Log</a>
                    </div>
                </div>
                <div class="chart-box">
                    <canvas id="weight-chart" aria-label="Body weight trend chart"></canvas>
                </div>
            </article>

            <article class="card col-12">
                <div class="card-header">
                    <div>
                        <h2 class="card-title"><i class="bx bx-compass" aria-hidden="true"></i> Next Telemetry Actions</h2>
                        <p class="muted" style="font-size:0.88rem;margin-top:4px;">Inspect individual session logs or record progressive overload sets.</p>
                    </div>
                    <div class="page-actions">
                        <a href="history.php" class="btn btn-secondary">
                            <i class="bx bx-history" aria-hidden="true"></i>
                            <span>View Activity Log</span>
                        </a>
                        <a href="progress.php" class="btn btn-secondary">
                            <i class="bx bx-trending-up" aria-hidden="true"></i>
                            <span>Overload &amp; Photos</span>
                        </a>
                    </div>
                </div>
            </article>
        </section>
    </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
