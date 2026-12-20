<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '../';
$activePage = 'home';
$pageTitle = 'Training Hub — FlexZone';
$bodyClass = 'app-shell';
$pageCss = 'workout';
$pageModule = 'home.js';

require_once __DIR__ . '/../includes/head.php';
requireLogin('join.php');
require_once __DIR__ . '/../includes/navbar.php';

$username = htmlspecialchars((string)($_SESSION['username'] ?? 'Athlete'), ENT_QUOTES, 'UTF-8');
?>
<main class="app-main">
    <div class="app-container">
        <header class="page-header">
            <div>
                <div class="page-eyebrow">Performance Hub</div>
                <h1 class="page-title">Ready To Train, <span id="home-username" class="accent-text"><?php echo $username; ?></span></h1>
                <p class="page-subtitle" id="quote-text">Consistency compounds faster than intensity alone.</p>
            </div>
            <div class="page-actions">
                <a href="custom_workout.php" class="btn btn-primary">
                    <i class="bx bx-sliders-alt" aria-hidden="true"></i>
                    <span>Custom Builder</span>
                </a>
            </div>
        </header>

        <section class="bento-grid" aria-label="Daily overview">
            <!-- Today's Recommended Session -->
            <article class="card card-accent col-7">
                <div class="card-header">
                    <span class="pill pill-accent"><i class="bx bx-bolt-circle" aria-hidden="true"></i> Today's Recommended Split</span>
                    <span class="mono-num muted" id="daily-date-label">--</span>
                </div>
                <h2 class="display-title" style="font-size:2.1rem;" id="daily-suggestion">Loading session plan...</h2>
                <p class="muted">Tailored from your recent training log and saved garage equipment.</p>
                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:auto;">
                    <button type="button" class="btn btn-primary workout-launch" data-type="intermediate">
                        <i class="bx bx-play" aria-hidden="true"></i>
                        <span>Start Recommended</span>
                    </button>
                    <a href="custom_workout.php" class="btn btn-secondary">Customize Gear &amp; Time</a>
                </div>
            </article>

            <!-- Weekly Goal Ring -->
            <article class="card col-5">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-target-lock" aria-hidden="true"></i> Weekly Goal</h2>
                    <span class="pill" id="weekly-goal-pct">0%</span>
                </div>
                <div class="ring-wrap">
                    <svg class="ring-svg" viewBox="0 0 92 92" aria-hidden="true">
                        <circle class="ring-track" cx="46" cy="46" r="38"></circle>
                        <circle class="ring-fill" id="weekly-goal-ring" cx="46" cy="46" r="38" stroke-dasharray="238.76" stroke-dashoffset="238.76"></circle>
                    </svg>
                    <div>
                        <div class="kpi-value" id="weekly-goal-count">0 / 5</div>
                        <div class="muted" style="font-size:0.88rem;margin-top:4px;">Sessions completed this week</div>
                    </div>
                </div>
            </article>

            <!-- Quick Programs -->
            <article class="card col-12">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-zap" aria-hidden="true"></i> Quick Launch Programs</h2>
                    <span class="muted" style="font-size:0.85rem;">Uses your saved My Garage equipment</span>
                </div>
                <div class="muscle-grid">
                    <button type="button" class="workout-tile featured workout-launch" data-type="beginner">
                        <i class="bx bx-walk" aria-hidden="true"></i>
                        <span class="workout-tile-title">Foundation Flow</span>
                        <span class="workout-tile-sub">Beginner &bull; ~20 min</span>
                    </button>
                    <button type="button" class="workout-tile workout-launch" data-type="intermediate">
                        <i class="bx bx-dumbbell" aria-hidden="true"></i>
                        <span class="workout-tile-title">Athletic Engine</span>
                        <span class="workout-tile-sub">Intermediate &bull; ~35 min</span>
                    </button>
                    <button type="button" class="workout-tile workout-launch" data-type="advanced">
                        <i class="bx bxs-flame" aria-hidden="true"></i>
                        <span class="workout-tile-title">Peak Output</span>
                        <span class="workout-tile-sub">Advanced &bull; ~50 min</span>
                    </button>
                    <button type="button" class="workout-tile workout-launch" data-type="custom_targeted" data-muscle="Full Body" data-duration="15">
                        <i class="bx bx-timer" aria-hidden="true"></i>
                        <span class="workout-tile-title">15-Min Express</span>
                        <span class="workout-tile-sub">Full Body &bull; Fast Reset</span>
                    </button>
                    <button type="button" class="workout-tile workout-launch" data-type="custom_targeted" data-muscle="Full Body" data-category="Cardio" data-duration="25">
                        <i class="bx bx-run" aria-hidden="true"></i>
                        <span class="workout-tile-title">Cardio Burn</span>
                        <span class="workout-tile-sub">HIIT &amp; Conditioning</span>
                    </button>
                </div>
            </article>

            <!-- Targeted Muscle Focus -->
            <article class="card col-8">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-crosshair" aria-hidden="true"></i> Targeted Muscle Splits</h2>
                    <span class="muted" style="font-size:0.85rem;">30 min focused sessions</span>
                </div>
                <div class="muscle-grid">
                    <button type="button" class="workout-tile workout-launch" data-type="custom_targeted" data-muscle="Chest" data-duration="30">
                        <i class="bx bx-shield-alt-2" aria-hidden="true"></i>
                        <span class="workout-tile-title">Chest</span>
                        <span class="workout-tile-sub">Press &amp; Push</span>
                    </button>
                    <button type="button" class="workout-tile workout-launch" data-type="custom_targeted" data-muscle="Back" data-duration="30">
                        <i class="bx bx-up-arrow-circle" aria-hidden="true"></i>
                        <span class="workout-tile-title">Back</span>
                        <span class="workout-tile-sub">Rows &amp; Pulls</span>
                    </button>
                    <button type="button" class="workout-tile workout-launch" data-type="custom_targeted" data-muscle="Legs" data-duration="30">
                        <i class="bx bx-cycling" aria-hidden="true"></i>
                        <span class="workout-tile-title">Legs</span>
                        <span class="workout-tile-sub">Squats &amp; Hinges</span>
                    </button>
                    <button type="button" class="workout-tile workout-launch" data-type="custom_targeted" data-muscle="Shoulders" data-duration="25">
                        <i class="bx bx-expand-horizontal" aria-hidden="true"></i>
                        <span class="workout-tile-title">Shoulders</span>
                        <span class="workout-tile-sub">Delts &amp; Stability</span>
                    </button>
                    <button type="button" class="workout-tile workout-launch" data-type="custom_targeted" data-muscle="Arms" data-duration="25">
                        <i class="bx bx-dumbbell" aria-hidden="true"></i>
                        <span class="workout-tile-title">Arms</span>
                        <span class="workout-tile-sub">Biceps &amp; Triceps</span>
                    </button>
                    <button type="button" class="workout-tile workout-launch" data-type="custom_targeted" data-muscle="Core" data-duration="20">
                        <i class="bx bx-grid-alt" aria-hidden="true"></i>
                        <span class="workout-tile-title">Core</span>
                        <span class="workout-tile-sub">Planks &amp; Abs</span>
                    </button>
                </div>
            </article>

            <!-- Daily Readiness: Challenge + Hydration + Last Session -->
            <div class="col-4" style="display:flex;flex-direction:column;gap:18px;">
                <article class="card">
                    <div class="card-header">
                        <h2 class="card-title"><i class="bx bx-award" aria-hidden="true"></i> Daily Challenge</h2>
                        <span class="pill pill-accent" id="challenge-status">Pending</span>
                    </div>
                    <p id="challenge-text" style="font-weight:600;">Loading today's challenge...</p>
                    <button type="button" class="btn btn-secondary btn-sm" id="challenge-complete-btn">Mark Complete</button>
                </article>

                <article class="card">
                    <div class="card-header">
                        <h2 class="card-title"><i class="bx bx-droplet" aria-hidden="true"></i> Hydration</h2>
                        <span class="mono-num" id="hydro-readout">0 / 8 cups</span>
                    </div>
                    <div class="hydration-meter" aria-hidden="true">
                        <div class="hydration-fill" id="hydro-fill"></div>
                    </div>
                    <div class="hydration-row">
                        <button type="button" class="btn btn-secondary btn-icon" id="hydro-minus" aria-label="Decrease water cups"><i class="bx bx-minus" aria-hidden="true"></i></button>
                        <span class="muted" style="font-size:0.84rem;">Daily Target: 8 cups</span>
                        <button type="button" class="btn btn-primary btn-icon" id="hydro-plus" aria-label="Increase water cups"><i class="bx bx-plus" aria-hidden="true"></i></button>
                    </div>
                </article>

                <a href="history.php" class="card" id="recent-activity-card" style="transition:border-color 0.15s ease;">
                    <div class="card-header">
                        <h2 class="card-title"><i class="bx bx-history" aria-hidden="true"></i> Last Session</h2>
                        <i class="bx bx-right-arrow-alt muted" aria-hidden="true"></i>
                    </div>
                    <div id="recent-workout-name" style="font-weight:600;">No workouts logged yet</div>
                    <div id="recent-workout-meta" class="muted" style="font-size:0.85rem;">Start your first session today.</div>
                </a>
            </div>
        </section>
    </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
