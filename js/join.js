import { apiFetch, setCsrfToken } from './core/api.js';

document.addEventListener('DOMContentLoaded', () => {
    const loginView = document.getElementById('login-view');
    const registerView = document.getElementById('register-view');
    const alertBox = document.getElementById('auth-alert');
    const tabBtns = document.querySelectorAll('[data-auth-tab]');

    function showAlert(msg, type = 'error') {
        if (!alertBox) return;
        alertBox.textContent = msg;
        alertBox.className = `auth-alert is-visible is-${type}`;
    }

    function clearAlert() {
        if (!alertBox) return;
        alertBox.textContent = '';
        alertBox.className = 'auth-alert';
    }

    function switchMode(mode) {
        const isReg = mode === 'register';
        clearAlert();

        if (loginView) {
            loginView.hidden = isReg;
            loginView.inert = isReg;
        }
        if (registerView) {
            registerView.hidden = !isReg;
            registerView.inert = !isReg;
        }

        tabBtns.forEach((btn) => {
            const active = btn.getAttribute('data-auth-tab') === mode;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
    }

    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => switchMode(btn.getAttribute('data-auth-tab')));
    });

    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearAlert();

            const email = document.getElementById('login-email')?.value.trim() || '';
            const password = document.getElementById('login-password')?.value || '';
            if (!email || !password) {
                showAlert('Please enter your email and password.');
                return;
            }

            const btn = document.getElementById('login-submit');
            if (btn) btn.disabled = true;

            try {
                const res = await apiFetch('../php/auth/login.php', {
                    method: 'POST',
                    body: JSON.stringify({ email, password }),
                    redirectOn401: false,
                });
                if (res.csrf_token) setCsrfToken(res.csrf_token);
                showAlert('Signed in! Redirecting...', 'success');
                window.location.href = res.redirect || 'home.php';
            } catch (err) {
                showAlert(err.message || 'Sign in failed.');
                if (btn) btn.disabled = false;
            }
        });
    }

    const regForm = document.getElementById('register-form');
    if (regForm) {
        regForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearAlert();

            const username = document.getElementById('reg-username')?.value.trim() || '';
            const email = document.getElementById('reg-email')?.value.trim() || '';
            const password = document.getElementById('reg-password')?.value || '';

            if (!/^[a-zA-Z0-9_.-]{3,30}$/.test(username)) {
                showAlert('Username must be 3–30 characters using letters, numbers, _, ., or -.');
                return;
            }
            if (!email || !email.includes('@')) {
                showAlert('Please enter a valid email address.');
                return;
            }
            if (password.length < 8 || password.length > 72) {
                showAlert('Password must be between 8 and 72 characters.');
                return;
            }

            const btn = document.getElementById('register-submit');
            if (btn) btn.disabled = true;

            try {
                const res = await apiFetch('../php/auth/signup.php', {
                    method: 'POST',
                    body: JSON.stringify({ username, email, password }),
                    redirectOn401: false,
                });
                if (res.csrf_token) setCsrfToken(res.csrf_token);
                showAlert(res.message || 'Account created! Redirecting...', 'success');
                window.location.href = res.redirect || 'onboarding.php';
            } catch (err) {
                showAlert(err.message || 'Registration failed.');
                if (btn) btn.disabled = false;
            }
        });
    }
});
