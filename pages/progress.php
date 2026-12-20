<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '../';
$activePage = 'progress';
$pageTitle = 'Strength & Progress — FlexZone';
$bodyClass = 'app-shell';
$pageCss = 'analytics';
$pageModule = 'progress.js';
$loadChartJs = true;

require_once __DIR__ . '/../includes/head.php';
requireLogin('join.php');
require_once __DIR__ . '/../includes/navbar.php';
?>
<main class="app-main">
    <div class="app-container">
        <header class="page-header">
            <div>
                <div class="page-eyebrow">Hypertrophy &amp; Physique</div>
                <h1 class="page-title">Strength &amp; Body Progress</h1>
                <p class="page-subtitle">Track estimated 1RM progression alongside body measurements and private check-in photos.</p>
            </div>
            <div class="page-actions">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="bx bx-bar-chart-alt-2" aria-hidden="true"></i>
                    <span>Dashboard</span>
                </a>
            </div>
        </header>

        <section class="bento-grid" aria-label="Strength and body progress">
            <!-- Progressive Overload Tracker -->
            <article class="card col-7">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-trending-up" aria-hidden="true"></i> Progressive Overload</h2>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <span class="pill pill-accent" id="overload-pr-pill">Peak 1RM: --</span>
                        <span class="pill" id="overload-latest-pill">Latest: --</span>
                    </div>
                </div>

                <form id="overload-form" class="form-grid-overload">
                    <div class="form-field">
                        <label class="form-label" for="overload-exercise">Compound / Lift</label>
                        <div class="select-wrap">
                            <select id="overload-exercise" class="form-select">
                                <option value="Barbell Bench Press">Barbell Bench Press</option>
                                <option value="Barbell Squat">Barbell Squat</option>
                                <option value="Barbell Deadlift">Barbell Deadlift</option>
                                <option value="Barbell Military Press">Barbell Military Press</option>
                                <option value="Bent Over Rows">Bent Over Rows</option>
                                <option value="Pull-ups">Pull-ups</option>
                                <option value="Incline Dumbbell Press">Incline Dumbbell Press</option>
                                <option value="Romanian Deadlift">Romanian Deadlift</option>
                                <option value="Dumbbell Lunges">Dumbbell Lunges</option>
                                <option value="Barbell Curls">Barbell Curls</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-field">
                        <label class="form-label" for="overload-weight">Weight (<span id="overload-unit-label">kg</span>)</label>
                        <input id="overload-weight" type="number" step="0.5" min="0.5" max="2000" class="form-input" placeholder="80" required>
                    </div>

                    <div class="form-field">
                        <label class="form-label" for="overload-reps">Reps</label>
                        <input id="overload-reps" type="number" min="1" max="200" class="form-input" placeholder="5" required>
                    </div>

                    <div>
                        <button type="submit" id="overload-submit" class="btn btn-primary">Log Set</button>
                    </div>
                </form>

                <div class="chart-box">
                    <canvas id="overload-chart" aria-label="Estimated 1RM chart"></canvas>
                </div>

                <div>
                    <div class="kpi-label" style="margin-bottom:8px;">Recent Logged Sets</div>
                    <div id="overload-recent-list" class="muted" style="font-size:0.86rem;">No sets logged yet for this lift.</div>
                </div>
            </article>

            <!-- Measurements & Photos Form -->
            <article class="card col-5">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-camera" aria-hidden="true"></i> Body Check-In</h2>
                    <span class="pill">Private Vault</span>
                </div>

                <form id="progress-form" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:14px;">
                    <div class="form-grid">
                        <div class="form-field">
                            <label class="form-label" for="prog-date">Check-in Date</label>
                            <input id="prog-date" name="log_date" type="date" class="form-input" required>
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="prog-weight">Weight (<span id="prog-weight-unit">kg</span>)</label>
                            <input id="prog-weight" name="weight_kg" type="number" step="0.1" min="20" max="1100" class="form-input" placeholder="Optional">
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="prog-chest">Chest (cm)</label>
                            <input id="prog-chest" name="chest_cm" type="number" step="0.1" min="30" max="250" class="form-input" placeholder="e.g. 102">
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="prog-waist">Waist (cm)</label>
                            <input id="prog-waist" name="waist_cm" type="number" step="0.1" min="30" max="250" class="form-input" placeholder="e.g. 81">
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="prog-arms">Arms (cm)</label>
                            <input id="prog-arms" name="arms_cm" type="number" step="0.1" min="10" max="100" class="form-input" placeholder="e.g. 38">
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="prog-thighs">Thighs (cm)</label>
                            <input id="prog-thighs" name="thighs_cm" type="number" step="0.1" min="20" max="150" class="form-input" placeholder="e.g. 59">
                        </div>
                    </div>

                    <div class="form-field">
                        <label class="form-label" for="prog-notes">Check-in Notes</label>
                        <textarea id="prog-notes" name="notes" class="form-textarea" style="min-height:74px;" placeholder="Lighting, fasted state, pump, or recovery notes..."></textarea>
                    </div>

                    <fieldset style="border:none;padding:0;margin:0;">
                        <legend class="form-label" style="margin-bottom:8px;">Progress Photos (JPG / PNG / WebP)</legend>
                        <div class="photo-upload-grid">
                            <label class="photo-drop-btn" for="photo-front" id="label-photo-front" style="cursor:pointer;">
                                <i class="bx bx-image-add" style="font-size:1.4rem;" aria-hidden="true"></i>
                                <span>Front</span>
                                <span class="muted" id="name-photo-front" style="font-size:0.7rem;">Add photo</span>
                            </label>
                            <input id="photo-front" name="photo_front" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only">

                            <label class="photo-drop-btn" for="photo-side" id="label-photo-side" style="cursor:pointer;">
                                <i class="bx bx-image-add" style="font-size:1.4rem;" aria-hidden="true"></i>
                                <span>Side</span>
                                <span class="muted" id="name-photo-side" style="font-size:0.7rem;">Add photo</span>
                            </label>
                            <input id="photo-side" name="photo_side" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only">

                            <label class="photo-drop-btn" for="photo-back" id="label-photo-back" style="cursor:pointer;">
                                <i class="bx bx-image-add" style="font-size:1.4rem;" aria-hidden="true"></i>
                                <span>Back</span>
                                <span class="muted" id="name-photo-back" style="font-size:0.7rem;">Add photo</span>
                            </label>
                            <input id="photo-back" name="photo_back" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only">
                        </div>
                    </fieldset>

                    <button type="submit" id="progress-submit" class="btn btn-primary btn-block">
                        <i class="bx bx-save" aria-hidden="true"></i>
                        <span>Save Check-In</span>
                    </button>
                </form>
            </article>

            <!-- Check-In Timeline -->
            <article class="card col-12">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-images" aria-hidden="true"></i> Check-In Timeline</h2>
                    <span class="pill" id="timeline-count-pill">0 entries</span>
                </div>
                <div id="progress-timeline" class="timeline-list"></div>
                <div id="timeline-empty" class="empty-state" hidden>
                    No body check-ins recorded yet. Log your measurements or private photos above.
                </div>
            </article>
        </section>
    </div>
</main>

<!-- Private Photo Lightbox Modal -->
<div class="modal-backdrop" id="photo-lightbox-modal" role="dialog" aria-modal="true" aria-labelledby="lightbox-title" aria-hidden="true">
    <div class="modal-card" style="max-width:680px;">
        <div class="card-header">
            <h2 class="card-title" id="lightbox-title">Progress Photo</h2>
            <button type="button" class="btn btn-ghost btn-icon" id="lightbox-close" aria-label="Close preview">
                <i class="bx bx-x" style="font-size:1.3rem;" aria-hidden="true"></i>
            </button>
        </div>
        <div id="lightbox-stage"></div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
