<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
$basePath = '';
$activePage = 'contact';
$pageTitle = 'Contact Us — FlexZone';
$pageCss = 'landing';
$pageModule = 'support.js';

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/public_header.php';
?>
<main class="editorial-container">
    <div class="page-header">
        <div>
            <div class="page-eyebrow">Get In Touch</div>
            <h1 class="page-title">Contact FlexZone</h1>
            <p class="page-subtitle">Questions about training programs, equipment support, or account feedback? Send us a direct note.</p>
        </div>
    </div>

    <div class="bento-grid">
        <section class="card col-7">
            <h2 class="card-title"><i class="bx bx-envelope" aria-hidden="true"></i> Send A Message</h2>
            <form id="contact-form" data-source="contact" style="display:flex;flex-direction:column;gap:14px;">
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
                <div class="form-field">
                    <label class="form-label" for="support-subject">Subject</label>
                    <input type="text" id="support-subject" name="subject" class="form-input" placeholder="Equipment request or general feedback" required>
                </div>
                <div class="form-field">
                    <label class="form-label" for="support-message">Message</label>
                    <textarea id="support-message" name="message" class="form-textarea" placeholder="Share details so we can help quickly..." required></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-lg" id="support-submit">
                    <span>Send Message</span>
                    <i class="bx bx-send" aria-hidden="true"></i>
                </button>
            </form>
        </section>

        <aside class="card card-accent col-5">
            <h2 class="card-title"><i class="bx bx-support" aria-hidden="true"></i> Support Channels</h2>
            <p class="muted">Every submission is saved securely with your account context (if signed in) so our team can follow up cleanly.</p>
            <div style="display:flex;flex-direction:column;gap:12px;margin-top:6px;">
                <div class="pill" style="justify-content:space-between;padding:12px 14px;">
                    <span>Quick Answers</span>
                    <a href="faq.php" class="accent-text">Browse FAQ &rarr;</a>
                </div>
                <div class="pill" style="justify-content:space-between;padding:12px 14px;">
                    <span>Troubleshooting</span>
                    <a href="help.php" class="accent-text">Help Center &rarr;</a>
                </div>
            </div>
        </aside>
    </div>
</main>
<?php
require_once __DIR__ . '/includes/public_footer.php';
require_once __DIR__ . '/includes/footer.php';
?>
