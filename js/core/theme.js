import { initUserContext } from './state.js';
import { initCustomSelects } from './dom.js';

const VALID_THEMES = ['dark', 'oled', 'light'];
const THEME_COLORS = {
    dark: '#0A0B0F',
    oled: '#000000',
    light: '#F3F5F8',
};

let deferredInstallPrompt = null;

function setInstallButtonsVisible(visible) {
    document.querySelectorAll('[data-pwa-install]').forEach((btn) => {
        btn.hidden = !visible;
    });
}

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredInstallPrompt = event;
    setInstallButtonsVisible(true);
});

window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = null;
    setInstallButtonsVisible(false);
});

export function getActiveTheme() {
    try {
        const stored = localStorage.getItem('fz_theme');
        if (VALID_THEMES.includes(stored)) return stored;
    } catch {
        // ignore
    }
    return 'dark';
}

export function applyTheme(theme) {
    const clean = VALID_THEMES.includes(theme) ? theme : 'dark';
    const root = document.documentElement;
    root.classList.remove('theme-light', 'theme-oled');
    if (clean === 'light') root.classList.add('theme-light');
    if (clean === 'oled') root.classList.add('theme-oled');

    const metaTheme = document.querySelector('meta[name="theme-color"]');
    if (metaTheme) {
        metaTheme.setAttribute('content', THEME_COLORS[clean] || THEME_COLORS.dark);
    }

    try {
        localStorage.setItem('fz_theme', clean);
    } catch {
        // ignore
    }

    document.querySelectorAll('[data-theme-set]').forEach((btn) => {
        const active = btn.getAttribute('data-theme-set') === clean;
        btn.classList.toggle('active', active);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });

    window.dispatchEvent(new CustomEvent('fz:themechange', { detail: { theme: clean } }));
}

function initThemeAndShell() {
    if (window.__fzThemeDomBound) return;
    window.__fzThemeDomBound = true;

    applyTheme(getActiveTheme());
    initCustomSelects();

    document.querySelectorAll('[data-theme-set]').forEach((btn) => {
        btn.addEventListener('click', () => {
            applyTheme(btn.getAttribute('data-theme-set') || 'dark');
        });
    });

    const collapseBtn = document.getElementById('sidebar-collapse-btn');
    const isHud = document.body.classList.contains('hud-mode');
    const isCompactNow = () =>
        document.documentElement.classList.contains('sidebar-compact') ||
        document.body.classList.contains('sidebar-compact');

    const setCompact = (compact) => {
        document.documentElement.classList.toggle('sidebar-compact', compact);
        document.body.classList.toggle('sidebar-compact', compact);
        if (!isHud) {
            try {
                localStorage.setItem('fz_sidebar_compact', compact ? '1' : '0');
            } catch {
                // ignore
            }
        }
        if (collapseBtn) {
            const icon = collapseBtn.querySelector('i');
            if (icon) {
                icon.className = compact ? 'bx bx-chevrons-right' : 'bx bx-chevrons-left';
            }
            collapseBtn.setAttribute('aria-expanded', compact ? 'false' : 'true');
            collapseBtn.title = compact ? 'Expand sidebar' : 'Collapse sidebar';
        }
    };

    if (!isHud) {
        try {
            if (localStorage.getItem('fz_sidebar_compact') === '1') {
                setCompact(true);
            } else {
                setCompact(false);
            }
        } catch {
            setCompact(isCompactNow());
        }
    } else {
        setCompact(isCompactNow());
    }

    if (collapseBtn) {
        collapseBtn.addEventListener('click', () => {
            setCompact(!isCompactNow());
        });
    }

    // Hydrate sidebar user badge & DB settings on pages with app shell
    if (document.querySelector('.app-sidebar')) {
        initUserContext();
    }

    // Register PWA Service Worker with base-aware scope
    if ('serviceWorker' in navigator && !window.__fzSwRegistered) {
        window.__fzSwRegistered = true;
        const base = document.querySelector('meta[name="app-base"]')?.getAttribute('content') || '';
        const registerSw = () => {
            navigator.serviceWorker
                .register(`${base}sw.js`, { scope: base || './' })
                .catch(() => {
                    // Ignore registration errors on unsupported contexts
                });
        };
        if (document.readyState === 'complete') {
            registerSw();
        } else {
            window.addEventListener('load', registerSw, { once: true });
        }
    }

    document.querySelectorAll('[data-pwa-install]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            if (!deferredInstallPrompt) return;
            deferredInstallPrompt.prompt();
            try {
                await deferredInstallPrompt.userChoice;
            } finally {
                deferredInstallPrompt = null;
                setInstallButtonsVisible(false);
            }
        });
    });

    if (deferredInstallPrompt) {
        setInstallButtonsVisible(true);
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initThemeAndShell, { once: true });
} else {
    initThemeAndShell();
}
