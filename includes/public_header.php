<?php
declare(strict_types=1);

$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$basePath = $basePath ?? '';
$activePage = $activePage ?? '';
$loggedIn = isLoggedIn();
?>
<header class="public-header">
    <div class="public-header-inner">
        <a href="<?php echo $e($basePath); ?>index.php" class="brand-mark">
            <span class="brand-badge" aria-hidden="true">FZ</span>
            <span class="brand-name">FlexZone</span>
        </a>

        <nav class="public-nav" aria-label="Public Navigation">
            <a href="<?php echo $e($basePath); ?>index.php#system" class="<?php echo $activePage === 'landing' ? 'active' : ''; ?>">System</a>
            <a href="<?php echo $e($basePath); ?>faq.php" class="<?php echo $activePage === 'faq' ? 'active' : ''; ?>">FAQ</a>
            <a href="<?php echo $e($basePath); ?>help.php" class="<?php echo $activePage === 'help' ? 'active' : ''; ?>">Support</a>
            <a href="<?php echo $e($basePath); ?>contact.php" class="<?php echo $activePage === 'contact' ? 'active' : ''; ?>">Contact</a>
        </nav>

        <div class="public-header-actions">
            <div class="theme-pills" role="group" aria-label="Color Theme">
                <button type="button" class="theme-pill-btn" data-theme-set="dark" aria-label="Obsidian Dark Theme"><i class="bx bx-moon" aria-hidden="true"></i></button>
                <button type="button" class="theme-pill-btn" data-theme-set="oled" aria-label="AMOLED Pure Black Theme"><i class="bx bxs-circle" aria-hidden="true"></i></button>
                <button type="button" class="theme-pill-btn" data-theme-set="light" aria-label="Daylight Theme"><i class="bx bx-sun" aria-hidden="true"></i></button>
            </div>
            <button type="button" class="btn btn-ghost btn-sm pwa-install-btn" data-pwa-install hidden title="Install FlexZone App">
                <i class="bx bx-download" aria-hidden="true"></i>
                <span>Install App</span>
            </button>
            <?php if ($loggedIn): ?>
                <a href="<?php echo $e($basePath); ?>pages/home.php" class="btn btn-primary btn-sm">Open App</a>
            <?php else: ?>
                <a href="<?php echo $e($basePath); ?>pages/join.php" class="btn btn-ghost btn-sm">Sign In</a>
                <a href="<?php echo $e($basePath); ?>pages/join.php?action=register" class="btn btn-primary btn-sm">Start Training</a>
            <?php endif; ?>
        </div>
    </div>
</header>
