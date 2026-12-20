import { apiFetch } from './core/api.js';
import { showToast } from './core/dom.js';

document.addEventListener('DOMContentLoaded', () => {
    // FAQ Accordion + Live Filter
    const faqList = document.getElementById('faq-list');
    const faqSearch = document.getElementById('faq-search');

    if (faqList) {
        faqList.querySelectorAll('.faq-trigger').forEach((btn) => {
            btn.addEventListener('click', () => {
                const item = btn.closest('.faq-item');
                if (!item) return;
                const open = item.classList.toggle('is-open');
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        });
    }

    if (faqSearch && faqList) {
        faqSearch.addEventListener('input', () => {
            const q = faqSearch.value.trim().toLowerCase();
            faqList.querySelectorAll('.faq-item').forEach((item) => {
                const match = item.textContent.toLowerCase().includes(q);
                item.hidden = !match;
            });
        });
    }

    // Contact / Help Form Submission
    const contactForm = document.getElementById('contact-form');
    if (contactForm) {
        contactForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = document.getElementById('support-submit');
            const name = document.getElementById('support-name')?.value.trim() || '';
            const email = document.getElementById('support-email')?.value.trim() || '';
            const subject = document.getElementById('support-subject')?.value.trim() || 'Support Request';
            const message = document.getElementById('support-message')?.value.trim() || '';
            const source = contactForm.getAttribute('data-source') || 'contact';

            if (!name || !email || message.length < 10) {
                showToast('Please enter your name, email, and at least 10 characters.', 'error');
                return;
            }

            if (submitBtn) submitBtn.disabled = true;
            try {
                const res = await apiFetch('php/api/submit_contact.php', {
                    method: 'POST',
                    body: JSON.stringify({ name, email, subject, message, source }),
                    redirectOn401: false,
                });
                showToast(res.message || 'Message received!', 'success');
                contactForm.reset();
            } catch (err) {
                showToast(err.message || 'Unable to send message.', 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }
});
