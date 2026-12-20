<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '';
$activePage = 'landing';
$pageTitle = 'FlexZone — Performance Lab & Training System';
$bodyClass = 'landing-shell';
$pageCss = 'landing';
$pageModule = 'landing.js';

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/public_header.php';
?>
<main>
    <section class="hero-section">
        <div class="hero-stage">
            <img src="assets/hero/hero_athlete.jpg" alt="" class="hero-bg-photo" loading="eager" fetchpriority="high">
            <div class="hero-scrim" aria-hidden="true"></div>

            <div class="hero-copy">
                <span class="pill pill-accent" style="align-self:flex-start;">
                    <i class="bx bx-bolt-circle" aria-hidden="true"></i>
                    FlexZone v2.0 Performance Lab
                </span>

                <h1 class="hero-headline">
                    Train With <span>Precision.</span><br>
                    Track Every Rep.
                </h1>

                <p class="hero-lead">
                    Adaptive workouts built around your garage equipment, a distraction-free multi-set live HUD, and progressive overload 1RM analytics—all in one performance workspace.
                </p>

                <div class="hero-cta-row">
                    <?php if (isLoggedIn()): ?>
                        <a href="pages/home.php" class="btn btn-primary btn-lg">
                            <span>Enter Training Hub</span>
                            <i class="bx bx-right-arrow-alt" aria-hidden="true"></i>
                        </a>
                    <?php else: ?>
                        <a href="pages/join.php?action=register" class="btn btn-primary btn-lg">
                            <span>Start Free Account</span>
                            <i class="bx bx-right-arrow-alt" aria-hidden="true"></i>
                        </a>
                        <a href="pages/join.php" class="btn btn-secondary btn-lg">Member Sign In</a>
                    <?php endif; ?>
                </div>

                <div class="hero-metrics">
                    <div>
                        <div class="hero-metric-val mono-num">71</div>
                        <div class="hero-metric-lbl">Anatomical Drills</div>
                    </div>
                    <div>
                        <div class="hero-metric-val mono-num">1RM</div>
                        <div class="hero-metric-lbl">Epley Overload Curves</div>
                    </div>
                    <div>
                        <div class="hero-metric-val mono-num">100%</div>
                        <div class="hero-metric-lbl">Garage Aware</div>
                    </div>
                </div>
            </div>

            <div class="hero-hud-card" aria-label="Live workout preview mockup">
                <div class="card-header">
                    <div>
                        <div class="kpi-label">Live Session HUD</div>
                        <div style="font-weight:700;font-size:1.05rem;">Barbell Deadlift &bull; Set 2 of 3</div>
                    </div>
                    <span class="pill pill-accent mono-num">00:45</span>
                </div>

                <div class="hud-preview-svg" id="hero-svg-preview"></div>

                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <div class="kpi-label">Weekly Output</div>
                        <div class="mono-num" style="font-weight:700;font-size:1.2rem;">214 mins</div>
                    </div>
                    <div class="pill">MET 6.0 &bull; Back &amp; Posterior</div>
                </div>

                <div class="hud-preview-bars" aria-hidden="true">
                    <div class="hud-bar" style="--h:38%;"></div>
                    <div class="hud-bar" style="--h:64%;"></div>
                    <div class="hud-bar active" style="--h:88%;"></div>
                    <div class="hud-bar" style="--h:52%;"></div>
                    <div class="hud-bar active" style="--h:94%;"></div>
                    <div class="hud-bar" style="--h:44%;"></div>
                    <div class="hud-bar active" style="--h:76%;"></div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-wrap" id="system">
        <div class="section-header">
            <div>
                <div class="page-eyebrow">Built For Consistency</div>
                <h2 class="page-title">Everything In One Training OS</h2>
            </div>
            <p class="muted" style="max-width:420px;">
                Zero bloat. Every session flows from your saved equipment into guided sets, rest timers, and measurable strength curves.
            </p>
        </div>

        <div class="bento-grid">
            <article class="card feature-photo-card col-7">
                <img src="assets/hero/bento_strength.jpg" alt="Barbell grip in dark gym" loading="lazy">
                <div class="feature-scrim" aria-hidden="true"></div>
                <div class="feature-content">
                    <span class="pill pill-accent" style="margin-bottom:10px;">Multi-Set HUD</span>
                    <h3 class="display-title" style="font-size:1.9rem;">Adaptive Sessions From Your Garage</h3>
                    <p style="color:#B4BCCF;max-width:480px;margin-top:6px;">
                        Save your dumbbells, barbell, kettlebells, bands, or cardio machines once. FlexZone budgets warm-ups, working sets, rest timers, and cooldowns to fit your exact window.
                    </p>
                </div>
            </article>

            <article class="card card-accent col-5">
                <span class="pill pill-accent" style="align-self:flex-start;">Strength Telemetry</span>
                <h3 class="display-title" style="font-size:1.75rem;">Progressive Overload &amp; 1RM Tracking</h3>
                <p class="muted">
                    Log working sets right inside the live workout HUD or in the Progress Lab. Track estimated 1RM trajectories, body measurements, and private physique timelines secured behind session auth.
                </p>
                <div style="margin-top:auto;padding-top:12px;border-top:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
                    <span class="mono-num muted" style="font-size:0.82rem;">kg / lbs auto-sync</span>
                    <i class="bx bx-trending-up accent-text" style="font-size:1.5rem;" aria-hidden="true"></i>
                </div>
            </article>

            <article class="card col-4">
                <i class="bx bx-calendar-check accent-text" style="font-size:1.7rem;" aria-hidden="true"></i>
                <h3 class="card-title">Activity Heatmaps &amp; Streaks</h3>
                <p class="muted">Visualize every session across a 180-day consistency grid, unlock milestone badges, and export clean CSV logs anytime.</p>
            </article>

            <article class="card col-4">
                <i class="bx bx-trophy accent-text" style="font-size:1.7rem;" aria-hidden="true"></i>
                <h3 class="card-title">Privacy-First Leaderboards</h3>
                <p class="muted">Compete on weekly, monthly, or all-time training volume—or toggle off leaderboard visibility anytime in your profile.</p>
            </article>

            <article class="card col-4">
                <i class="bx bx-palette accent-text" style="font-size:1.7rem;" aria-hidden="true"></i>
                <h3 class="card-title">Obsidian, AMOLED &amp; Light</h3>
                <p class="muted">Engineered for dark gym floors with pure black OLED power savings and a crisp high-contrast daylight mode.</p>
            </article>
        </div>
    </section>
</main>
<?php
require_once __DIR__ . '/includes/public_footer.php';
require_once __DIR__ . '/includes/footer.php';
?>
