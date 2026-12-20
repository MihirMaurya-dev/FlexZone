<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '../';
$activePage = 'onboarding';
$pageTitle = 'Setup Your Training Profile — FlexZone';
$pageCss = 'onboarding';
$pageModule = 'onboarding.js';

require_once __DIR__ . '/../includes/head.php';
requireLogin('join.php');
?>
<main class="onboarding-shell">
    <div class="onboarding-card">
        <div class="onboarding-top">
            <a href="home.php" class="brand-mark" style="padding-left:0;">
                <span class="brand-badge" aria-hidden="true">FZ</span>
                <span class="brand-name">FlexZone</span>
            </a>
            <div class="theme-pills" role="group" aria-label="Color Theme">
                <button type="button" class="theme-pill-btn" data-theme-set="dark" aria-label="Obsidian Dark Theme"><i class="bx bx-moon" aria-hidden="true"></i></button>
                <button type="button" class="theme-pill-btn" data-theme-set="oled" aria-label="AMOLED Pure Black Theme"><i class="bx bxs-circle" aria-hidden="true"></i></button>
                <button type="button" class="theme-pill-btn" data-theme-set="light" aria-label="Daylight Theme"><i class="bx bx-sun" aria-hidden="true"></i></button>
            </div>
        </div>

        <div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <span class="kpi-label" id="step-label">Step 1 of 4</span>
                <span class="pill pill-accent" id="step-pct">25%</span>
            </div>
            <div class="step-progress" role="progressbar" aria-valuemin="1" aria-valuemax="4" aria-valuenow="1" id="onboarding-progress">
                <div class="step-progress-fill" id="progress-fill"></div>
            </div>
        </div>

        <form id="onboarding-form" novalidate>
            <!-- Step 1: Age, Gender, Preferred Units -->
            <section class="onboarding-step" id="step1" data-step="1">
                <h1 class="display-title" style="font-size:2rem;margin-bottom:6px;">Tell Us About You</h1>
                <p class="muted" style="margin-bottom:18px;">Used to personalize MET calorie burn, BMR/TDEE, and training targets.</p>

                <div class="ruler-widget" style="margin-bottom:16px;">
                    <div class="ruler-head">
                        <label class="form-label" for="age-input">Age</label>
                        <div class="ruler-readout">
                            <span class="ruler-num" id="age-display">25</span>
                            <span class="muted">yrs</span>
                        </div>
                    </div>
                    <div class="ruler-track" id="age-ruler" role="slider" tabindex="0" aria-label="Age in years" aria-valuemin="14" aria-valuemax="100" aria-valuenow="25"></div>
                    <div class="ruler-pointer" aria-hidden="true"></div>
                    <input type="number" id="age-input" name="age" class="form-input" min="14" max="100" value="25" aria-label="Enter age directly">
                </div>

                <fieldset style="border:0;margin-bottom:16px;">
                    <legend class="form-label" style="margin-bottom:8px;">Preferred Weight Units</legend>
                    <div class="choice-grid">
                        <label class="choice-card">
                            <input type="radio" name="unit" value="kg" checked>
                            <span class="choice-face"><i class="bx bx-ruler" aria-hidden="true"></i><span><strong>Metric (kg / cm)</strong></span></span>
                        </label>
                        <label class="choice-card">
                            <input type="radio" name="unit" value="lbs">
                            <span class="choice-face"><i class="bx bx-dumbbell" aria-hidden="true"></i><span><strong>Imperial (lbs)</strong></span></span>
                        </label>
                    </div>
                </fieldset>

                <fieldset style="border:0;">
                    <legend class="form-label" style="margin-bottom:8px;">Gender</legend>
                    <div class="choice-grid cols-3">
                        <label class="choice-card">
                            <input type="radio" name="gender" value="male" required>
                            <span class="choice-face"><i class="bx bx-male-sign" aria-hidden="true"></i><span>Male</span></span>
                        </label>
                        <label class="choice-card">
                            <input type="radio" name="gender" value="female">
                            <span class="choice-face"><i class="bx bx-female-sign" aria-hidden="true"></i><span>Female</span></span>
                        </label>
                        <label class="choice-card">
                            <input type="radio" name="gender" value="other">
                            <span class="choice-face"><i class="bx bx-user" aria-hidden="true"></i><span>Other</span></span>
                        </label>
                    </div>
                </fieldset>

                <div class="step-nav" style="justify-content:flex-end;">
                    <button type="button" class="btn btn-primary btn-lg" data-next="2">Continue <i class="bx bx-right-arrow-alt" aria-hidden="true"></i></button>
                </div>
            </section>

            <!-- Step 2: Height & Weight -->
            <section class="onboarding-step" id="step2" data-step="2" hidden>
                <h2 class="display-title" style="font-size:2rem;margin-bottom:6px;">Body Metrics</h2>
                <p class="muted" style="margin-bottom:18px;">Scroll, drag, or type your measurements directly.</p>

                <div class="ruler-widget" style="margin-bottom:14px;">
                    <div class="ruler-head">
                        <label class="form-label" for="height-input">Height (cm)</label>
                        <div class="ruler-readout">
                            <span class="ruler-num" id="height-display">175</span>
                            <span class="muted">cm</span>
                        </div>
                    </div>
                    <div class="ruler-track" id="height-ruler" role="slider" tabindex="0" aria-label="Height in centimeters" aria-valuemin="120" aria-valuemax="250" aria-valuenow="175"></div>
                    <div class="ruler-pointer" aria-hidden="true"></div>
                    <input type="number" id="height-input" name="height_cm" class="form-input" min="120" max="250" step="1" value="175" aria-label="Enter height in cm">
                </div>

                <div class="ruler-widget" style="margin-bottom:14px;">
                    <div class="ruler-head">
                        <label class="form-label" for="weight-input" id="onboarding-weight-label">Weight (kg)</label>
                        <div class="ruler-readout">
                            <span class="ruler-num" id="weight-display">70</span>
                            <span class="muted" id="onboarding-weight-unit">kg</span>
                        </div>
                    </div>
                    <div class="ruler-track" id="weight-ruler" role="slider" tabindex="0" aria-label="Weight" aria-valuemin="30" aria-valuemax="200" aria-valuenow="70"></div>
                    <div class="ruler-pointer" aria-hidden="true"></div>
                    <input type="number" id="weight-input" name="weight" class="form-input" min="30" max="440" step="0.5" value="70" aria-label="Enter weight">
                </div>

                <div class="card card-accent" style="padding:14px 18px;flex-direction:row;justify-content:space-between;align-items:center;">
                    <div>
                        <div class="kpi-label">Live BMI Snapshot</div>
                        <div class="mono-num" style="font-weight:700;font-size:1.25rem;" id="bmi-live">22.9 &bull; Normal</div>
                    </div>
                    <i class="bx bx-body accent-text" style="font-size:1.7rem;" aria-hidden="true"></i>
                </div>

                <div class="step-nav">
                    <button type="button" class="btn btn-secondary" data-prev="1"><i class="bx bx-left-arrow-alt" aria-hidden="true"></i> Back</button>
                    <button type="button" class="btn btn-primary btn-lg" data-next="3">Continue <i class="bx bx-right-arrow-alt" aria-hidden="true"></i></button>
                </div>
            </section>

            <!-- Step 3: Fitness Goal -->
            <section class="onboarding-step" id="step3" data-step="3" hidden>
                <h2 class="display-title" style="font-size:2rem;margin-bottom:6px;">Primary Goal</h2>
                <p class="muted" style="margin-bottom:18px;">Shapes workout intensity, rest intervals, and daily recommendations.</p>

                <fieldset style="border:0;">
                    <legend class="sr-only">Choose your primary fitness goal</legend>
                    <div class="choice-grid">
                        <label class="choice-card">
                            <input type="radio" name="goal" value="lose_weight" required>
                            <span class="choice-face"><i class="bx bx-flame" aria-hidden="true"></i><span><strong>Lose Weight</strong><br><small class="muted">High-output fat burn &amp; conditioning</small></span></span>
                        </label>
                        <label class="choice-card">
                            <input type="radio" name="goal" value="build_muscle">
                            <span class="choice-face"><i class="bx bx-dumbbell" aria-hidden="true"></i><span><strong>Build Muscle</strong><br><small class="muted">Hypertrophy sets &amp; progressive overload</small></span></span>
                        </label>
                        <label class="choice-card">
                            <input type="radio" name="goal" value="improve_endurance">
                            <span class="choice-face"><i class="bx bx-run" aria-hidden="true"></i><span><strong>Endurance</strong><br><small class="muted">Stamina &amp; aerobic capacity</small></span></span>
                        </label>
                        <label class="choice-card">
                            <input type="radio" name="goal" value="stay_fit">
                            <span class="choice-face"><i class="bx bx-heart" aria-hidden="true"></i><span><strong>Stay Athletic</strong><br><small class="muted">Balanced strength &amp; mobility</small></span></span>
                        </label>
                    </div>
                </fieldset>

                <div class="step-nav">
                    <button type="button" class="btn btn-secondary" data-prev="2"><i class="bx bx-left-arrow-alt" aria-hidden="true"></i> Back</button>
                    <button type="button" class="btn btn-primary btn-lg" data-next="4">Continue <i class="bx bx-right-arrow-alt" aria-hidden="true"></i></button>
                </div>
            </section>

            <!-- Step 4: Activity Level -->
            <section class="onboarding-step" id="step4" data-step="4" hidden>
                <h2 class="display-title" style="font-size:2rem;margin-bottom:6px;">Weekly Activity Baseline</h2>
                <p class="muted" style="margin-bottom:18px;">Sets your weekly workout target ring and TDEE estimate.</p>

                <fieldset style="border:0;">
                    <legend class="sr-only">Choose your activity level</legend>
                    <div class="choice-grid cols-1">
                        <label class="choice-card">
                            <input type="radio" name="activity" value="sedentary" required>
                            <span class="choice-face"><i class="bx bx-chair" aria-hidden="true"></i><span><strong>Sedentary</strong> &mdash; Desk-bound, minimal planned exercise</span></span>
                        </label>
                        <label class="choice-card">
                            <input type="radio" name="activity" value="light">
                            <span class="choice-face"><i class="bx bx-walk" aria-hidden="true"></i><span><strong>Lightly Active</strong> &mdash; 1–3 light sessions per week</span></span>
                        </label>
                        <label class="choice-card">
                            <input type="radio" name="activity" value="moderate">
                            <span class="choice-face"><i class="bx bx-cycling" aria-hidden="true"></i><span><strong>Moderately Active</strong> &mdash; 3–5 solid sessions per week</span></span>
                        </label>
                        <label class="choice-card">
                            <input type="radio" name="activity" value="active">
                            <span class="choice-face"><i class="bx bx-run" aria-hidden="true"></i><span><strong>Very Active</strong> &mdash; 6 intense training days per week</span></span>
                        </label>
                        <label class="choice-card">
                            <input type="radio" name="activity" value="extra_active">
                            <span class="choice-face"><i class="bx bxs-bolt" aria-hidden="true"></i><span><strong>Athlete / Extra Active</strong> &mdash; Daily heavy training or physical job</span></span>
                        </label>
                    </div>
                </fieldset>

                <div class="step-nav">
                    <button type="button" class="btn btn-secondary" data-prev="3"><i class="bx bx-left-arrow-alt" aria-hidden="true"></i> Back</button>
                    <button type="submit" class="btn btn-primary btn-lg" id="finish-onboarding-btn">
                        <span>Launch Training Hub</span>
                        <i class="bx bx-check" aria-hidden="true"></i>
                    </button>
                </div>
            </section>
        </form>
    </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
