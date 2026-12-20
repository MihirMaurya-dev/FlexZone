<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '../';
$activePage = 'custom_workout';
$pageTitle = 'Custom Workout Builder — FlexZone';
$bodyClass = 'app-shell';
$pageCss = 'workout';
$pageModule = 'custom_workout.js';

require_once __DIR__ . '/../includes/head.php';
requireLogin('join.php');
require_once __DIR__ . '/../includes/navbar.php';
?>
<main class="app-main">
    <div class="app-container">
        <header class="page-header">
            <div>
                <div class="page-eyebrow">Session Architect</div>
                <h1 class="page-title">Custom Workout Builder</h1>
                <p class="page-subtitle">Automatically pre-loaded with your saved My Garage gear.</p>
            </div>
            <div class="page-actions">
                <a href="home.php" class="btn btn-secondary"><i class="bx bx-left-arrow-alt" aria-hidden="true"></i> Back to Hub</a>
            </div>
        </header>

        <form id="custom-workout-form" class="bento-grid">
            <section class="card col-5">
                <h2 class="card-title"><i class="bx bx-sliders-alt" aria-hidden="true"></i> Session Parameters</h2>

                <div class="form-field">
                    <label class="form-label" for="muscle-group">Target Muscle Group</label>
                    <div class="select-wrap">
                        <select id="muscle-group" name="muscle" class="form-select">
                            <option value="Full Body">Full Body</option>
                            <option value="Chest">Chest</option>
                            <option value="Back">Back</option>
                            <option value="Legs">Legs</option>
                            <option value="Shoulders">Shoulders</option>
                            <option value="Arms">Arms</option>
                            <option value="Core">Core</option>
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-field">
                        <label class="form-label" for="category-select">Training Focus</label>
                        <div class="select-wrap">
                            <select id="category-select" name="category" class="form-select">
                                <option value="">Strength + Cardio</option>
                                <option value="Strength">Strength Only</option>
                                <option value="Cardio">Cardio Only</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-field">
                        <label class="form-label" for="duration-input">Duration (5–120 mins)</label>
                        <input type="number" id="duration-input" name="duration" class="form-input" min="5" max="120" value="30" required>
                    </div>
                </div>

                <fieldset style="border:0;">
                    <legend class="form-label" style="margin-bottom:8px;">Difficulty</legend>
                    <div class="segmented" style="width:100%;justify-content:space-between;">
                        <label style="flex:1;text-align:center;">
                            <input type="radio" name="difficulty" value="beginner" class="sr-only">
                            <span class="seg-btn" style="display:block;cursor:pointer;" data-diff-pill="beginner">Beginner</span>
                        </label>
                        <label style="flex:1;text-align:center;">
                            <input type="radio" name="difficulty" value="intermediate" class="sr-only" checked>
                            <span class="seg-btn active" style="display:block;cursor:pointer;" data-diff-pill="intermediate">Intermediate</span>
                        </label>
                        <label style="flex:1;text-align:center;">
                            <input type="radio" name="difficulty" value="advanced" class="sr-only">
                            <span class="seg-btn" style="display:block;cursor:pointer;" data-diff-pill="advanced">Advanced</span>
                        </label>
                    </div>
                </fieldset>
            </section>

            <section class="card col-7">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-dumbbell" aria-hidden="true"></i> Available Equipment</h2>
                    <button type="button" class="btn btn-ghost btn-sm" id="clear-equip-btn">Bodyweight Only</button>
                </div>
                <p class="muted" style="font-size:0.88rem;">Bodyweight movements are always included. Pre-checked items reflect your Profile Garage.</p>

                <fieldset style="border:0;">
                    <legend class="sr-only">Select available gym equipment</legend>
                    <div class="equip-grid" id="builder-equip-grid"></div>
                </fieldset>

                <div style="margin-top:auto;padding-top:12px;">
                    <button type="submit" class="btn btn-primary btn-lg btn-block">
                        <span>Generate Session Preview</span>
                        <i class="bx bx-right-arrow-alt" aria-hidden="true"></i>
                    </button>
                </div>
            </section>
        </form>
    </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
