<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '../';
$activePage = 'join';
$pageTitle = 'Sign In or Create Account — FlexZone';
$bodyClass = '';
$pageCss = 'auth';
$pageModule = 'join.js';

require_once __DIR__ . '/../includes/head.php';

if (isLoggedIn()) {
    header('Location: home.php');
    exit;
}

$initialRegister = (($_GET['action'] ?? '') === 'register');
?>
<main class="auth-shell">
    <section class="auth-visual" aria-hidden="true">
        <img src="../assets/hero/auth_gym.jpg" alt="">
        <div class="auth-visual-scrim"></div>

        <div class="auth-visual-top">
            <a href="../index.php" class="brand-mark" style="padding-left:0;">
                <span class="brand-badge">FZ</span>
                <span class="brand-name">FlexZone</span>
            </a>
        </div>

        <div class="auth-visual-bottom">
            <p class="auth-visual-quote">
                Discipline Beats <span>Motivation.</span> Show Up &amp; Log The Work.
            </p>
            <p style="color:#9AA2B8;margin-top:12px;max-width:400px;">
                Custom garage-aware workouts, multi-set rest timers, and 1RM progression curves in one fast workspace.
            </p>
        </div>
    </section>

    <section class="auth-panel">
        <div class="auth-topbar">
            <a href="../index.php" class="btn btn-ghost btn-sm">
                <i class="bx bx-left-arrow-alt" aria-hidden="true"></i>
                <span>Back</span>
            </a>
            <div class="theme-pills" role="group" aria-label="Color Theme">
                <button type="button" class="theme-pill-btn" data-theme-set="dark" aria-label="Obsidian Dark Theme"><i class="bx bx-moon" aria-hidden="true"></i></button>
                <button type="button" class="theme-pill-btn" data-theme-set="oled" aria-label="AMOLED Pure Black Theme"><i class="bx bxs-circle" aria-hidden="true"></i></button>
                <button type="button" class="theme-pill-btn" data-theme-set="light" aria-label="Daylight Theme"><i class="bx bx-sun" aria-hidden="true"></i></button>
            </div>
        </div>

        <div class="auth-card">
            <div class="segmented" role="tablist" aria-label="Authentication mode" style="align-self:flex-start;">
                <button type="button" class="seg-btn<?php echo !$initialRegister ? ' active' : ''; ?>" data-auth-tab="login" role="tab" aria-selected="<?php echo !$initialRegister ? 'true' : 'false'; ?>">Sign In</button>
                <button type="button" class="seg-btn<?php echo $initialRegister ? ' active' : ''; ?>" data-auth-tab="register" role="tab" aria-selected="<?php echo $initialRegister ? 'true' : 'false'; ?>">Create Account</button>
            </div>

            <div id="auth-alert" class="auth-alert" role="alert" aria-live="polite"></div>

            <!-- Login View -->
            <div id="login-view" class="auth-panel-view" <?php echo $initialRegister ? 'hidden inert' : ''; ?>>
                <div style="margin-bottom:18px;">
                    <h1 class="display-title" style="font-size:2.2rem;">Welcome Back</h1>
                    <p class="muted">Sign in to continue your training streak.</p>
                </div>

                <form id="login-form" novalidate style="display:flex;flex-direction:column;gap:14px;">
                    <div class="form-field">
                        <label class="form-label" for="login-email">Email Address</label>
                        <input type="email" id="login-email" name="email" class="form-input" autocomplete="email" placeholder="athlete@example.com" required>
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="login-password">Password</label>
                        <input type="password" id="login-password" name="password" class="form-input" autocomplete="current-password" placeholder="Enter your password" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg btn-block" id="login-submit">
                        <span>Sign In</span>
                        <i class="bx bx-right-arrow-alt" aria-hidden="true"></i>
                    </button>
                </form>
            </div>

            <!-- Register View -->
            <div id="register-view" class="auth-panel-view" <?php echo !$initialRegister ? 'hidden inert' : ''; ?>>
                <div style="margin-bottom:18px;">
                    <h1 class="display-title" style="font-size:2.2rem;">Join FlexZone</h1>
                    <p class="muted">Create your account and dial in your profile in 60 seconds.</p>
                </div>

                <form id="register-form" novalidate style="display:flex;flex-direction:column;gap:14px;">
                    <div class="form-field">
                        <label class="form-label" for="reg-username">Username</label>
                        <input type="text" id="reg-username" name="username" class="form-input" autocomplete="username" placeholder="3–30 chars (letters, numbers, _ . -)" required>
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="reg-email">Email Address</label>
                        <input type="email" id="reg-email" name="email" class="form-input" autocomplete="email" placeholder="athlete@example.com" required>
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="reg-password">Password (8+ characters)</label>
                        <input type="password" id="reg-password" name="password" class="form-input" autocomplete="new-password" placeholder="Minimum 8 characters" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg btn-block" id="register-submit">
                        <span>Create Account</span>
                        <i class="bx bx-right-arrow-alt" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
