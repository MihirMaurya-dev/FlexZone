<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '';
$activePage = 'faq';
$pageTitle = 'Frequently Asked Questions — FlexZone';
$pageCss = 'landing';
$pageModule = 'support.js';

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/public_header.php';

$faqs = [
    [
        'q' => 'How does FlexZone build custom workouts around my equipment?',
        'a' => 'Save your available gear inside Profile > My Garage (Dumbbells, Barbell, Kettlebell, Bench, Pull-up Bar, Resistance Bands, Treadmill, Bike). Both preset sessions and the Custom Workout Builder automatically filter exercises to match your exact setup plus bodyweight drills.',
    ],
    [
        'q' => 'Is FlexZone free to use?',
        'a' => 'Yes. FlexZone provides full access to adaptive workout generation, the live multi-set training HUD, progressive overload 1RM charts, activity heatmaps, and CSV data export with no subscription required.',
    ],
    [
        'q' => 'How are calories and rep-based durations calculated in the Live HUD?',
        'a' => 'Timed drills count down automatically while rep-based sets track your active elapsed time in real time. Calories use standard MET energy expenditure formulas factoring in your body weight and each exercise’s MET value.',
    ],
    [
        'q' => 'Can I switch between kilograms (kg) and pounds (lbs)?',
        'a' => 'Yes. Set your preferred unit during onboarding or anytime in Profile > Preferences. Weight logs, BMI/TDEE stats, and progressive overload 1RM charts convert and stay synchronized across devices.',
    ],
    [
        'q' => 'Are my progress photos and leaderboard stats private?',
        'a' => 'Progress photos are stored in a restricted directory and streamed only to your authenticated session. You can also opt out of public leaderboards anytime under Profile > Preferences & Privacy.',
    ],
];
?>
<main class="editorial-container">
    <div class="page-header">
        <div>
            <div class="page-eyebrow">Knowledge Base</div>
            <h1 class="page-title">Frequently Asked Questions</h1>
            <p class="page-subtitle">Everything you need to know about FlexZone v2.0 training, metrics, and privacy.</p>
        </div>
        <div class="page-actions">
            <a href="help.php" class="btn btn-secondary">Need More Help?</a>
        </div>
    </div>

    <div class="form-field">
        <label class="sr-only" for="faq-search">Search questions</label>
        <input type="search" id="faq-search" class="form-input" placeholder="Filter questions (e.g., equipment, calories, units, privacy)...">
    </div>

    <div class="faq-list" id="faq-list">
        <?php foreach ($faqs as $idx => $item): ?>
            <article class="faq-item<?php echo $idx === 0 ? ' is-open' : ''; ?>">
                <button type="button"
                        class="faq-trigger"
                        aria-expanded="<?php echo $idx === 0 ? 'true' : 'false'; ?>"
                        aria-controls="faq-panel-<?php echo $idx; ?>">
                    <span><?php echo htmlspecialchars($item['q'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <i class="bx bx-chevron-down" aria-hidden="true"></i>
                </button>
                <div class="faq-panel" id="faq-panel-<?php echo $idx; ?>">
                    <p><?php echo htmlspecialchars($item['a'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</main>
<?php
require_once __DIR__ . '/includes/public_footer.php';
require_once __DIR__ . '/includes/footer.php';
?>
