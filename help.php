<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '';
$activePage = 'help';
$pageTitle = 'Help Center — FlexZone';
$pageCss = 'landing';
$pageModule = 'support.js';

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/public_header.php';
?>
<main class="editorial-container">
    <div class="page-header">
        <div>
            <div class="page-eyebrow">Support Center</div>
            <h1 class="page-title">Help &amp; Troubleshooting</h1>
            <p class="page-subtitle">Quick setup guides or submit a direct issue ticket to the FlexZone team.</p>
        </div>
        <div class="page-actions">
            <a href="faq.php" class="btn btn-secondary">Read Full FAQ</a>
        </div>
    </div>

    <div class="bento-grid">
        <section class="card col-5">
            <h2 class="card-title"><i class="bx bx-wrench" aria-hidden="true"></i> Quick Fixes</h2>
            <div style="display:flex;flex-direction:column;gap:14px;">
                <div>
                    <h3 style="font-size:0.98rem;font-weight:600;">Not seeing barbell or dumbbell exercises?</h3>
                    <p class="muted" style="font-size:0.88rem;margin-top:4px;">Check your saved equipment in Profile &gt; My Garage and hit Save Garage so preset and custom workouts include your gear.</p>
                </div>
                <div>
                    <h3 style="font-size:0.98rem;font-weight:600;">Want to export your workout history?</h3>
                    <p class="muted" style="font-size:0.88rem;margin-top:4px;">Open History and click Export CSV, or download your full training log directly from Profile.</p>
                </div>
                <div>
                    <h3 style="font-size:0.98rem;font-weight:600;">Units showing kg instead of lbs?</h3>
                    <p class="muted" style="font-size:0.88rem;margin-top:4px;">Switch units inside Profile &gt; Preferences and save; all charts and HUD prompts update automatically.</p>
                </div>
            </div>
        </section>

        <section class="card col-7">
            <h2 class="card-title"><i class="bx bx-message-square-detail" aria-hidden="true"></i> Report An Issue</h2>
            <form id="contact-form" data-source="help" style="display:flex;flex-direction:column;gap:14px;">
                <div class="form-grid">
                    <div class="form-field">
                        <label class="form-label" for="support-name">Your Name</label>
                        <input type="text" id="support-name" name="name" class="form-input" placeholder="Alex Mercer" required>
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="support-email">Email Address</label>
                        <input type="email" id="support-email" name="email" class="form-input" placeholder="alex@example.com" required>
                    </div>
                </div>
                <input type="hidden" id="support-subject" name="subject" value="Help Center Issue Report">
                <div class="form-field">
                    <label class="form-label" for="support-message">Describe What Happened</label>
                    <textarea id="support-message" name="message" class="form-textarea" placeholder="Include which page and what behavior you expected..." required></textarea>
                </div>
                <button type="submit" class="btn btn-primary" id="support-submit">Submit Ticket</button>
            </form>
        </section>
    </div>
</main>
<?php
require_once __DIR__ . '/includes/public_footer.php';
require_once __DIR__ . '/includes/footer.php';
?>
