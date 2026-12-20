<?php
declare(strict_types=1);

$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$basePath = $basePath ?? '';
$pageModule = $pageModule ?? '';
$ver = static function (string $relPath): string {
    $full = FLEXZONE_ROOT . '/' . ltrim($relPath, '/');
    return is_file($full) ? (string)filemtime($full) : '2';
};
?>
<div id="toast-stack" class="toast-stack" aria-live="polite" aria-atomic="true"></div>

<script type="module" src="<?php echo $e($basePath); ?>js/core/theme.js?v=<?php echo $ver('js/core/theme.js'); ?>"></script>
<?php if ($pageModule !== ''): ?>
    <script type="module" src="<?php echo $e($basePath); ?>js/<?php echo $e($pageModule); ?>?v=<?php echo $ver('js/' . $pageModule); ?>"></script>
<?php endif; ?>
</body>
</html>
