<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '../';
$activePage = 'leaderboard';
$pageTitle = 'Leaderboard — FlexZone';
$bodyClass = 'app-shell';
$pageCss = 'analytics';
$pageModule = 'leaderboard.js';

require_once __DIR__ . '/../includes/head.php';
requireLogin('join.php');
require_once __DIR__ . '/../includes/navbar.php';
?>
<main class="app-main">
    <div class="app-container">
        <header class="page-header">
            <div>
                <div class="page-eyebrow">Community Standings</div>
                <h1 class="page-title">Athlete Leaderboard</h1>
                <p class="page-subtitle">Ranked by verified active training time across the community.</p>
            </div>
            <div class="page-actions">
                <div class="segmented" id="leaderboard-timeframe" role="group" aria-label="Leaderboard timeframe">
                    <button type="button" class="seg-btn active" data-timeframe="week">This Week</button>
                    <button type="button" class="seg-btn" data-timeframe="month">Month</button>
                    <button type="button" class="seg-btn" data-timeframe="year">Year</button>
                    <button type="button" class="seg-btn" data-timeframe="all_time">All Time</button>
                </div>
            </div>
        </header>

        <section class="bento-grid" aria-label="Community rankings">
            <!-- Current Athlete Banner -->
            <article class="card card-accent col-12" id="user-rank-banner">
                <div class="card-header">
                    <div>
                        <span class="kpi-label">Your Standing</span>
                        <h2 class="display-title" id="user-rank-headline" style="font-size:1.75rem;margin-top:4px;">Loading rank...</h2>
                    </div>
                    <div id="user-rank-action"></div>
                </div>
            </article>

            <!-- Top 3 Podium -->
            <div class="podium-grid col-12" id="leaderboard-podium" aria-label="Top three athletes"></div>

            <!-- Full Rankings Table -->
            <article class="card col-12">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-trophy" aria-hidden="true"></i> Standings</h2>
                    <span class="pill" id="leaderboard-count-pill">0 athletes</span>
                </div>

                <div class="table-scroll">
                    <table class="data-table responsive-cards">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Athlete</th>
                                <th>Active Time</th>
                                <th>Sessions</th>
                                <th>Calories</th>
                            </tr>
                        </thead>
                        <tbody id="leaderboard-tbody"></tbody>
                    </table>
                </div>

                <div id="leaderboard-empty" class="empty-state" hidden>
                    No sessions logged for this timeframe yet. Start a workout to claim #1!
                </div>
            </article>
        </section>
    </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
