<?php
declare(strict_types=1);

$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$basePath = $basePath ?? '';
?>
<footer class="public-footer">
    <div class="public-footer-inner">
        <div>
            <a href="<?php echo $e($basePath); ?>index.php" class="brand-mark" style="padding-left:0;">
                <span class="brand-badge" aria-hidden="true">FZ</span>
                <span class="brand-name">FlexZone</span>
            </a>
            <p class="muted" style="margin-top:10px;max-width:340px;font-size:0.9rem;">
                Precision workout generation, multi-set live training HUD, and progressive overload analytics engineered for home and gym athletes.
            </p>
            <p class="muted" style="margin-top:14px;font-size:0.78rem;">&copy; <?php echo date('Y'); ?> FlexZone Performance Lab. v2.0</p>
        </div>

        <div>
            <div class="footer-col-title">Platform</div>
            <div class="footer-links">
                <a href="<?php echo $e($basePath); ?>pages/join.php">Member Login</a>
                <a href="<?php echo $e($basePath); ?>pages/join.php?action=register">Create Account</a>
                <a href="<?php echo $e($basePath); ?>faq.php">FAQ</a>
                <a href="<?php echo $e($basePath); ?>help.php">Help Center</a>
            </div>
        </div>

        <div>
            <div class="footer-col-title">Company &amp; Legal</div>
            <div class="footer-links">
                <a href="<?php echo $e($basePath); ?>contact.php">Contact Us</a>
                <a href="<?php echo $e($basePath); ?>credits.php">Credits</a>
                <a href="<?php echo $e($basePath); ?>privacy.php">Privacy Policy</a>
                <a href="<?php echo $e($basePath); ?>terms.php">Terms of Service</a>
            </div>
        </div>
    </div>
</footer>
