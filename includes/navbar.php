<?php
declare(strict_types=1);

$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$activePage = $activePage ?? '';
$basePath = $basePath ?? '../';
$sessionUser = (string)($_SESSION['username'] ?? 'Athlete');
$csrf = getCsrfToken();

$navItems = [
    ['id' => 'home', 'href' => 'home.php', 'icon' => 'bx-home-alt-2', 'label' => 'Home'],
    ['id' => 'custom_workout', 'href' => 'custom_workout.php', 'icon' => 'bx-dumbbell', 'label' => 'Builder'],
    ['id' => 'dashboard', 'href' => 'dashboard.php', 'icon' => 'bx-bar-chart-alt-2', 'label' => 'Analytics'],
    ['id' => 'history', 'href' => 'history.php', 'icon' => 'bx-history', 'label' => 'History'],
    ['id' => 'progress', 'href' => 'progress.php', 'icon' => 'bx-body', 'label' => 'Progress'],
    ['id' => 'leaderboard', 'href' => 'leaderboard.php', 'icon' => 'bx-trophy', 'label' => 'Ranks'],
    ['id' => 'profile', 'href' => 'profile.php', 'icon' => 'bx-user', 'label' => 'Profile'],
];

$dockIds = ['home', 'custom_workout', 'dashboard', 'progress', 'profile'];
?>
<aside class="app-sidebar" aria-label="Primary Navigation">
    <div class="sidebar-brand-row">
        <a href="home.php" class="brand-mark" title="FlexZone Home">
            <span class="brand-badge" aria-hidden="true">FZ</span>
            <span class="brand-name">FlexZone</span>
        </a>
        <button type="button" class="sidebar-collapse-btn" id="sidebar-collapse-btn" aria-label="Toggle compact sidebar" title="Collapse or expand sidebar">
            <i class="bx bx-chevrons-left" aria-hidden="true"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($navItems as $item):
            $isActive = ($activePage === $item['id']);
        ?>
            <a href="<?php echo $e($item['href']); ?>"
               class="nav-link<?php echo $isActive ? ' active' : ''; ?>"
               title="<?php echo $e($item['label']); ?>"
               <?php echo $isActive ? 'aria-current="page"' : ''; ?>>
                <i class="bx <?php echo $e($item['icon']); ?>" aria-hidden="true"></i>
                <span><?php echo $e($item['label']); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="theme-pills" role="group" aria-label="Color Theme">
            <button type="button" class="theme-pill-btn" data-theme-set="dark" aria-label="Obsidian Dark Theme" title="Obsidian Dark"><i class="bx bx-moon" aria-hidden="true"></i></button>
            <button type="button" class="theme-pill-btn" data-theme-set="oled" aria-label="AMOLED Pure Black Theme" title="AMOLED Black"><i class="bx bxs-circle" aria-hidden="true"></i></button>
            <button type="button" class="theme-pill-btn" data-theme-set="light" aria-label="Daylight Theme" title="Light Mode"><i class="bx bx-sun" aria-hidden="true"></i></button>
        </div>

        <a href="profile.php" class="sidebar-user">
            <img src="<?php echo $e($basePath); ?>assets/default_avatar.png" alt="" class="sidebar-avatar" id="sidebar-avatar">
            <div class="sidebar-user-meta">
                <div class="sidebar-user-name" id="sidebar-username"><?php echo $e($sessionUser); ?></div>
                <div class="sidebar-user-sub">Performance Lab</div>
            </div>
        </a>

        <button type="button" class="btn btn-ghost btn-sm btn-block pwa-install-btn" data-pwa-install hidden title="Install FlexZone App">
            <i class="bx bx-download" aria-hidden="true"></i>
            <span>Install App</span>
        </button>

        <form action="<?php echo $e($basePath); ?>php/auth/logout.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $e($csrf); ?>">
            <button type="submit" class="btn btn-ghost btn-sm btn-block" title="Sign Out">
                <i class="bx bx-log-out" aria-hidden="true"></i>
                <span>Sign Out</span>
            </button>
        </form>
    </div>
</aside>

<header class="mobile-topbar">
    <a href="home.php" class="brand-mark">
        <span class="brand-badge" aria-hidden="true">FZ</span>
        <span class="brand-name">FlexZone</span>
    </a>
    <div style="display:flex;align-items:center;gap:8px;">
        <button type="button" class="btn btn-ghost btn-sm pwa-install-btn" data-pwa-install hidden aria-label="Install FlexZone App" title="Install FlexZone App">
            <i class="bx bx-download" aria-hidden="true"></i>
            <span>Install</span>
        </button>
        <div class="theme-pills" role="group" aria-label="Color Theme">
            <button type="button" class="theme-pill-btn" data-theme-set="dark" aria-label="Obsidian Dark Theme"><i class="bx bx-moon" aria-hidden="true"></i></button>
            <button type="button" class="theme-pill-btn" data-theme-set="oled" aria-label="AMOLED Pure Black Theme"><i class="bx bxs-circle" aria-hidden="true"></i></button>
            <button type="button" class="theme-pill-btn" data-theme-set="light" aria-label="Daylight Theme"><i class="bx bx-sun" aria-hidden="true"></i></button>
        </div>
    </div>
</header>

<nav class="mobile-dock" aria-label="Mobile Navigation">
    <?php foreach ($navItems as $item):
        if (!in_array($item['id'], $dockIds, true)) {
            continue;
        }
        $isActive = ($activePage === $item['id']);
    ?>
        <a href="<?php echo $e($item['href']); ?>"
           class="dock-link<?php echo $isActive ? ' active' : ''; ?>"
           <?php echo $isActive ? 'aria-current="page"' : ''; ?>>
            <i class="bx <?php echo $e($item['icon']); ?>" aria-hidden="true"></i>
            <span><?php echo $e($item['label']); ?></span>
        </a>
    <?php endforeach; ?>
</nav>
