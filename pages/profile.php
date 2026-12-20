<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '../';
$activePage = 'profile';
$pageTitle = 'Athlete Profile & Settings — FlexZone';
$bodyClass = 'app-shell';
$pageCss = 'analytics';
$pageModule = 'profile.js';

require_once __DIR__ . '/../includes/head.php';
requireLogin('join.php');
require_once __DIR__ . '/../includes/navbar.php';

$username = htmlspecialchars((string)($_SESSION['username'] ?? 'Athlete'), ENT_QUOTES, 'UTF-8');
?>
<main class="app-main">
    <div class="app-container">
        <header class="page-header">
            <div>
                <div class="page-eyebrow">Athlete Command Center</div>
                <h1 class="page-title">Profile &amp; Preferences</h1>
                <p class="page-subtitle">Manage your biometrics, My Garage equipment, badges, and privacy controls.</p>
            </div>
            <div class="page-actions">
                <a href="../php/api/user/export_history.php" class="btn btn-secondary" download>
                    <i class="bx bx-download" aria-hidden="true"></i>
                    <span>Export CSV</span>
                </a>
                <button type="button" id="profile-logout-btn" class="btn btn-danger">
                    <i class="bx bx-log-out" aria-hidden="true"></i>
                    <span>Sign Out</span>
                </button>
            </div>
        </header>

        <section class="bento-grid" aria-label="Athlete profile">
            <!-- Identity Banner -->
            <article class="card card-accent col-12">
                <div class="profile-header-card">
                    <div class="profile-identity">
                        <div class="avatar-wrap">
                            <img id="profile-avatar-img" src="../assets/default_avatar.png" alt="<?php echo $username; ?> profile avatar" class="avatar-img">
                            <label for="avatar-file-input" class="avatar-edit-btn" title="Change avatar" style="cursor:pointer;">
                                <i class="bx bx-camera" aria-hidden="true"></i>
                                <span class="sr-only">Upload profile avatar</span>
                            </label>
                            <input id="avatar-file-input" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only">
                        </div>
                        <div>
                            <h2 class="display-title" id="profile-username" style="font-size:1.9rem;"><?php echo $username; ?></h2>
                            <p class="muted" id="profile-email" style="font-size:0.88rem;">--</p>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
                                <span class="pill pill-accent" id="profile-streak-pill">0d Streak</span>
                                <span class="pill" id="profile-best-streak-pill">Best: 0d</span>
                                <span class="pill" id="profile-workouts-pill">0 Workouts</span>
                            </div>
                        </div>
                    </div>

                    <nav class="profile-anchor-nav" aria-label="Profile sections">
                        <a href="#overview-section" class="btn btn-ghost btn-sm">Overview</a>
                        <a href="#health-section" class="btn btn-ghost btn-sm">Health &amp; TDEE</a>
                        <a href="#weight-section" class="btn btn-ghost btn-sm">Weight Log</a>
                        <a href="#garage-section" class="btn btn-ghost btn-sm">My Garage</a>
                        <a href="#badges-section" class="btn btn-ghost btn-sm">Badges</a>
                        <a href="#settings-section" class="btn btn-ghost btn-sm">Privacy &amp; App</a>
                    </nav>
                </div>
            </article>

            <!-- Activity Overview Heatmap -->
            <article class="card col-12" id="overview-section">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-calendar-check" aria-hidden="true"></i> Activity Overview</h2>
                    <span class="pill" id="last-workout-pill">Last session: --</span>
                </div>
                <div class="heatmap-wrap">
                    <div id="profile-heatmap"></div>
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

            <!-- Health & Biometrics -->
            <article class="card col-7" id="health-section">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-heart" aria-hidden="true"></i> Health &amp; TDEE Targets</h2>
                    <div style="display:flex;gap:8px;">
                        <span class="pill pill-accent mono-num" id="bmi-pill">BMI --</span>
                        <span class="pill mono-num" id="tdee-pill">TDEE -- kcal</span>
                    </div>
                </div>

                <form id="biometrics-form" style="display:flex;flex-direction:column;gap:14px;">
                    <div class="form-grid">
                        <div class="form-field">
                            <label class="form-label" for="bio-height">Height (cm)</label>
                            <input id="bio-height" name="height_cm" type="number" step="0.5" min="50" max="260" class="form-input" placeholder="175">
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="bio-age">Age (years)</label>
                            <input id="bio-age" name="age" type="number" min="13" max="110" class="form-input" placeholder="25">
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="bio-gender">Biological Sex / Profile</label>
                            <div class="select-wrap">
                                <select id="bio-gender" name="gender" class="form-select">
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                    <option value="prefer_not_to_say">Prefer not to say</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="bio-activity">Activity Level</label>
                            <div class="select-wrap">
                                <select id="bio-activity" name="activity" class="form-select">
                                    <option value="sedentary">Sedentary (Desk / Minimal)</option>
                                    <option value="light">Light (1–2 days/wk)</option>
                                    <option value="moderate">Moderate (3–4 days/wk)</option>
                                    <option value="active">Active (5–6 days/wk)</option>
                                    <option value="extra_active">Extra Active (Daily intense)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-field">
                        <label class="form-label" for="bio-goal">Primary Goal</label>
                        <div class="select-wrap">
                            <select id="bio-goal" name="goal" class="form-select">
                                <option value="build_muscle">Build Muscle</option>
                                <option value="lose_weight">Lose Weight</option>
                                <option value="improve_endurance">Improve Endurance</option>
                                <option value="stay_fit">Stay Fit</option>
                                <option value="maintain">Maintain</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" id="bio-save-btn" class="btn btn-secondary">
                        <i class="bx bx-check-circle" aria-hidden="true"></i>
                        <span>Update Health Profile</span>
                    </button>
                </form>
            </article>

            <!-- Weight Log -->
            <article class="card col-5" id="weight-section">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-body" aria-hidden="true"></i> Weight Log</h2>
                    <span class="pill" id="weight-unit-pill">kg</span>
                </div>

                <form id="weight-log-form" style="display:flex;flex-direction:column;gap:12px;" novalidate>
                    <div class="form-grid">
                        <div class="form-field">
                            <label class="form-label" for="weight-log-input">Weight (<span id="weight-form-unit">kg</span>)</label>
                            <input id="weight-log-input" type="number" step="0.1" min="20" max="1100" class="form-input" placeholder="72.5" required>
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="weight-log-date">Date</label>
                            <input id="weight-log-date" type="date" class="form-input" required>
                        </div>
                    </div>
                    <button type="submit" id="weight-log-btn" class="btn btn-primary">Record Weight</button>
                </form>

                <div>
                    <div class="kpi-label" style="margin-bottom:8px;">Recent Entries</div>
                    <div id="weight-history-list" style="display:flex;flex-direction:column;gap:6px;"></div>
                </div>
            </article>

            <!-- My Garage Equipment -->
            <article class="card col-12" id="garage-section">
                <div class="card-header">
                    <div>
                        <h2 class="card-title"><i class="bx bx-wrench" aria-hidden="true"></i> My Garage Equipment</h2>
                        <p class="muted" style="font-size:0.86rem;margin-top:4px;">Used automatically whenever you launch Quick Programs or Custom Builder.</p>
                    </div>
                    <button type="button" id="save-garage-btn" class="btn btn-primary">
                        <i class="bx bx-save" aria-hidden="true"></i>
                        <span>Save Garage</span>
                    </button>
                </div>

                <fieldset style="border:none;padding:0;margin:0;">
                    <legend class="sr-only">Available training equipment</legend>
                    <div class="equip-grid" id="profile-garage-grid"></div>
                </fieldset>
            </article>

            <!-- Earned Badges -->
            <article class="card col-7" id="badges-section">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-medal" aria-hidden="true"></i> Achievements</h2>
                    <span class="pill" id="badges-count-pill">0 / 4 unlocked</span>
                </div>
                <div class="badge-grid" id="profile-badges-grid"></div>
            </article>

            <!-- Preferences & Privacy -->
            <article class="card col-5" id="settings-section">
                <div class="card-header">
                    <h2 class="card-title"><i class="bx bx-cog" aria-hidden="true"></i> Preferences &amp; Privacy</h2>
                </div>

                <form id="settings-form" style="display:flex;flex-direction:column;gap:14px;">
                    <div class="form-grid">
                        <div class="form-field">
                            <label class="form-label" for="setting-units">Weight Units</label>
                            <div class="select-wrap">
                                <select id="setting-units" class="form-select">
                                    <option value="kg">Kilograms (kg)</option>
                                    <option value="lbs">Pounds (lbs)</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-field">
                            <label class="form-label" for="setting-theme">App Theme</label>
                            <div class="select-wrap">
                                <select id="setting-theme" class="form-select">
                                    <option value="dark">Obsidian (Dark)</option>
                                    <option value="oled">AMOLED Black</option>
                                    <option value="light">Daylight (Light)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-field">
                        <label class="form-label" for="setting-reminder-days">Inactivity Reminder Cadence (days)</label>
                        <input id="setting-reminder-days" type="number" min="1" max="30" class="form-input" value="3">
                    </div>

                    <label class="equip-chip">
                        <input id="setting-reminders" type="checkbox" checked>
                        <span class="equip-chip-face">
                            <i class="bx bx-bell" aria-hidden="true"></i>
                            <span>Enable workout reminders</span>
                        </span>
                    </label>

                    <label class="equip-chip">
                        <input id="setting-show-leaderboard" type="checkbox" checked>
                        <span class="equip-chip-face">
                            <i class="bx bx-trophy" aria-hidden="true"></i>
                            <span>Show me on Community Leaderboard</span>
                        </span>
                    </label>

                    <label class="equip-chip">
                        <input id="setting-share-stats" type="checkbox">
                        <span class="equip-chip-face">
                            <i class="bx bx-shield-quarter" aria-hidden="true"></i>
                            <span>Allow public stats summary</span>
                        </span>
                    </label>

                    <button type="submit" id="settings-save-btn" class="btn btn-primary btn-block">Save Preferences</button>
                </form>
            </article>
        </section>
    </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
