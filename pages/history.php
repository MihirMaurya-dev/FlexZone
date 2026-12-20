<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '../';
$activePage = 'history';
$pageTitle = 'Activity History — FlexZone';
$bodyClass = 'app-shell';
$pageCss = 'analytics';
$pageModule = 'history.js';

require_once __DIR__ . '/../includes/head.php';
requireLogin('join.php');
require_once __DIR__ . '/../includes/navbar.php';
?>
<main class="app-main">
    <div class="app-container">
        <header class="page-header">
            <div>
                <div class="page-eyebrow">Training Archive</div>
                <h1 class="page-title">Activity History</h1>
                <p class="page-subtitle">Filter past sessions by day, training style, or keyword.</p>
            </div>
            <div class="page-actions">
                <a href="../php/api/user/export_history.php" class="btn btn-secondary" download>
                    <i class="bx bx-download" aria-hidden="true"></i>
                    <span>Export CSV</span>
                </a>
                <a href="custom_workout.php" class="btn btn-primary">
                    <i class="bx bx-plus" aria-hidden="true"></i>
                    <span>Build Workout</span>
                </a>
            </div>
        </header>

        <section class="bento-grid" aria-label="Training archive">
            <!-- Consistency Heatmap -->
            <article class="card col-12">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-grid-alt" aria-hidden="true"></i> 180-Day Consistency Map</h2>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span class="pill" id="heatmap-status">Click any day to filter</span>
                        <button type="button" class="btn btn-ghost btn-sm" id="clear-date-filter" hidden>Clear Date</button>
                    </div>
                </div>
                <div class="heatmap-wrap">
                    <div id="history-heatmap"></div>
                    <div class="heatmap-legend" aria-hidden="true">
                        <span>Less</span>
                        <span class="heatmap-cell" data-level="0"></span>
                        <span class="heatmap-cell" data-level="1"></span>
                        <span class="heatmap-cell" data-level="2"></span>
                        <span class="heatmap-cell" data-level="3"></span>
                        <span class="heatmap-cell" data-level="4"></span>
                        <span>More</span>
                    </div>
                </div>
            </article>

            <!-- Filters & Session Log -->
            <article class="card col-12">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-list-ul" aria-hidden="true"></i> Session Log</h2>
                    <span class="pill" id="history-total-pill">0 sessions</span>
                </div>

                <div class="form-grid-history">
                    <div class="form-field">
                        <label class="form-label" for="history-search">Search Workout</label>
                        <input id="history-search" type="search" class="form-input" placeholder="e.g. Chest, Cardio, Athletic...">
                    </div>

                    <div class="form-field">
                        <label class="form-label" for="history-type">Focus / Type</label>
                        <div class="select-wrap">
                            <select id="history-type" class="form-select">
                                <option value="">All Workouts</option>
                                <option value="Strength">Strength</option>
                                <option value="Cardio">Cardio</option>
                                <option value="Beginner">Beginner</option>
                                <option value="Intermediate">Intermediate</option>
                                <option value="Advanced">Advanced</option>
                                <option value="Custom">Custom</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-field">
                        <label class="form-label" for="filter-date">Date</label>
                        <input id="filter-date" type="date" class="form-input">
                    </div>

                    <div>
                        <button type="button" id="reset-filters" class="btn btn-ghost">Reset</button>
                    </div>
                </div>

                <div class="table-scroll">
                    <table class="data-table responsive-cards">
                        <thead>
                            <tr>
                                <th>Session</th>
                                <th>Duration</th>
                                <th>Calories</th>
                                <th>Completed</th>
                                <th>Share</th>
                            </tr>
                        </thead>
                        <tbody id="history-tbody"></tbody>
                    </table>
                </div>

                <div id="history-empty" class="empty-state" hidden>
                    No workouts match your current filter. Try clearing the date or search query.
                </div>

                <div class="card-header" id="pagination-bar" style="padding-top:8px;">
                    <button type="button" id="prev-page" class="btn btn-secondary btn-sm">
                        <i class="bx bx-chevron-left" aria-hidden="true"></i>
                        <span>Previous</span>
                    </button>
                    <span class="mono-num muted" id="page-indicator" style="font-size:0.85rem;">Page 1 of 1</span>
                    <button type="button" id="next-page" class="btn btn-secondary btn-sm">
                        <span>Next</span>
                        <i class="bx bx-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        </section>
    </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
