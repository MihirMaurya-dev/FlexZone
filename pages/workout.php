<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '../';
$activePage = 'home';
$pageTitle = 'Live Workout HUD — FlexZone';
$bodyClass = 'app-shell sidebar-compact hud-mode';
$pageCss = 'workout';
$pageModule = 'workout.js';

require_once __DIR__ . '/../includes/head.php';
requireLogin('join.php');
require_once __DIR__ . '/../includes/navbar.php';
?>
<main class="app-main">
    <div class="app-container hud-container">
        <header class="page-header">
            <div>
                <div class="page-eyebrow" id="hud-phase-pill">Initializing Session</div>
                <h1 class="page-title" id="hud-workout-title">Live Workout HUD</h1>
                <p class="page-subtitle" id="hud-progress-label" aria-live="polite">Preparing exercise sequence...</p>
            </div>
            <div class="page-actions">
                <span class="pill mono-num" id="hud-kcal-pill">0 kcal</span>
                <span class="pill mono-num" id="hud-elapsed-pill">00:00</span>
                <button type="button" class="btn btn-danger btn-sm" id="hud-exit-btn">
                    <i class="bx bx-x" aria-hidden="true"></i>
                    <span>Exit</span>
                </button>
            </div>
        </header>

        <div class="step-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="hud-progress-bar">
            <div class="step-progress-fill" id="hud-progress-fill" style="width:0%;"></div>
        </div>

        <section id="hud-active-stage" class="hud-layout">
            <!-- Large Primary Exercise Visual Frame -->
            <article class="hud-visual-stage">
                <div class="card-header">
                    <span class="pill pill-accent" id="hud-muscle-badge">--</span>
                    <span class="pill" id="hud-set-badge">Set 1 of 1</span>
                </div>

                <div class="hud-svg-frame" id="hud-visual-container"></div>
            </article>

            <!-- Right Stacked Panel: Top = Exercise Details, Bottom = Clock & Controls -->
            <div class="hud-side-column">
                <article class="hud-details-panel">
                    <div class="card-header">
                        <span class="kpi-label" id="hud-mode-label">Target</span>
                        <span class="muted" style="font-size:0.82rem;" id="hud-up-next">Up next: --</span>
                    </div>

                    <div>
                        <h2 class="display-title" style="font-size:2rem;line-height:1.05;" id="hud-exercise-name">Loading...</h2>
                        <p class="muted" id="hud-exercise-desc" style="font-size:0.9rem;margin-top:8px;line-height:1.45;"></p>
                    </div>

                    <!-- Optional Strength Quick-Log -->
                    <div class="hud-quicklog" id="hud-quicklog" hidden>
                        <div style="display:flex;justify-content:space-between;align-items:center;">
                            <span class="kpi-label">Optional Quick-Log (1RM Tracker)</span>
                            <span class="muted" style="font-size:0.78rem;" id="hud-quicklog-status"></span>
                        </div>
                        <div class="hud-quicklog-row">
                            <input type="number" id="quicklog-weight" class="form-input" step="0.5" min="1" placeholder="Weight (kg)" aria-label="Set weight">
                            <input type="number" id="quicklog-reps" class="form-input" step="1" min="1" max="200" placeholder="Reps" aria-label="Set reps">
                            <button type="button" class="btn btn-secondary btn-sm" id="quicklog-save-btn">Log Set</button>
                        </div>
                    </div>
                </article>

                <article class="hud-control-panel">
                    <div class="hud-timer-ring">
                        <svg viewBox="0 0 156 156" width="156" height="156" aria-hidden="true">
                            <circle class="ring-track" cx="78" cy="78" r="68"></circle>
                            <circle class="ring-fill" id="hud-ring-fill" cx="78" cy="78" r="68" stroke-dasharray="427.26" stroke-dashoffset="0"></circle>
                        </svg>
                        <div class="hud-timer-readout" aria-live="polite">
                            <div class="hud-metric-val" id="hud-main-metric">--</div>
                            <div class="kpi-label" id="hud-sub-metric" style="margin-top:4px;">Ready</div>
                        </div>
                    </div>

                    <div class="hud-actions">
                        <button type="button" class="btn btn-secondary" id="hud-prev-btn" aria-label="Previous step">
                            <i class="bx bx-skip-previous" aria-hidden="true"></i>
                            <span>Prev</span>
                        </button>
                        <button type="button" class="btn btn-secondary" id="hud-pause-btn">
                            <i class="bx bx-pause" aria-hidden="true"></i>
                            <span>Pause</span>
                        </button>
                        <button type="button" class="btn btn-secondary" id="hud-add15-btn" hidden>+15s</button>
                        <button type="button" class="btn btn-primary btn-lg" id="hud-next-btn">
                            <span>Complete</span>
                            <i class="bx bx-check" aria-hidden="true"></i>
                        </button>
                    </div>
                </article>
            </div>
        </section>

        <!-- Session Complete Summary -->
        <section id="hud-summary-stage" class="card card-accent" hidden>
            <div class="card-header">
                <span class="pill pill-accent"><i class="bx bx-trophy" aria-hidden="true"></i> Session Complete</span>
                <span class="mono-num muted" id="summary-streak">Streak: --</span>
            </div>
            <h2 class="display-title" style="font-size:2.5rem;" id="summary-headline">Workout Logged!</h2>
            <p class="muted" id="summary-sub">Saving your results to Performance Lab...</p>

            <div class="bento-grid" style="margin-top:8px;">
                <div class="card col-4">
                    <div class="kpi-label">Active Duration</div>
                    <div class="kpi-value" id="summary-duration">--</div>
                </div>
                <div class="card col-4">
                    <div class="kpi-label">Calories Burned</div>
                    <div class="kpi-value accent-text" id="summary-calories">--</div>
                </div>
                <div class="card col-4">
                    <div class="kpi-label">Total Workouts</div>
                    <div class="kpi-value" id="summary-total">--</div>
                </div>
            </div>

            <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:8px;">
                <a href="dashboard.php" class="btn btn-primary">View Analytics</a>
                <a href="history.php" class="btn btn-secondary">Workout History</a>
                <a href="home.php" class="btn btn-ghost">Back to Hub</a>
            </div>
        </section>
    </div>
</main>

<!-- Exit Confirmation Modal -->
<div class="modal-backdrop" id="exit-modal" role="dialog" aria-modal="true" aria-labelledby="exit-modal-title" hidden>
    <div class="modal-card">
        <h2 class="card-title" id="exit-modal-title"><i class="bx bx-error-circle" aria-hidden="true"></i> End Session Early?</h2>
        <p class="muted">Leaving now will discard this session unless you complete it first.</p>
        <div style="display:flex;justify-content:flex-end;gap:10px;">
            <button type="button" class="btn btn-secondary" id="exit-cancel-btn">Keep Training</button>
            <button type="button" class="btn btn-danger" id="exit-confirm-btn">End &amp; Exit</button>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
