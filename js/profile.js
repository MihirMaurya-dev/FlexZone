import { apiFetch } from './core/api.js';
import { el, clearEl, showToast } from './core/dom.js';
import {
    initUserContext,
    getUserUnits,
    setUserUnits,
    convertWeightValue,
    formatWeight,
    formatLocalDateKey,
    parseDateSafe,
    calculateBmi,
    calculateTdee,
    renderHeatmap,
    EQUIPMENT_CATALOG,
} from './core/state.js';
import { applyTheme, getActiveTheme } from './core/theme.js';

let profileState = null;

function computeAgeFromDob(dob) {
    if (!dob) return '';
    const yr = parseInt(String(dob).slice(0, 4), 10);
    if (!Number.isFinite(yr)) return '';
    return String(Math.max(13, Math.min(110, new Date().getFullYear() - yr)));
}

function updateHealthReadout(user) {
    const bmiPill = document.getElementById('bmi-pill');
    const tdeePill = document.getElementById('tdee-pill');
    if (!user) return;

    const { bmi, category } = calculateBmi(user.weight_kg, user.height_cm);
    const tdee = calculateTdee({
        weightKg: user.weight_kg,
        heightCm: user.height_cm,
        dob: user.dob,
        gender: user.gender,
        activityLevel: user.activity_level,
    });

    if (bmiPill) bmiPill.textContent = bmi !== null ? `BMI ${bmi} (${category})` : 'BMI --';
    if (tdeePill) tdeePill.textContent = tdee !== null ? `TDEE ${tdee} kcal` : 'TDEE -- kcal';
}

function renderWeightHistory(entries) {
    const container = document.getElementById('weight-history-list');
    const unitPill = document.getElementById('weight-unit-pill');
    const formUnit = document.getElementById('weight-form-unit');
    const activeUnit = getUserUnits();

    if (unitPill) unitPill.textContent = activeUnit;
    if (formUnit) formUnit.textContent = activeUnit;
    if (!container) return;
    clearEl(container);

    const recent = (entries || []).slice(0, 5);
    if (recent.length === 0) {
        container.appendChild(el('span', { className: 'muted', style: 'font-size:0.85rem;' }, 'No weight entries yet.'));
        return;
    }

    recent.forEach((entry) => {
        const d = parseDateSafe(entry.log_day || entry.log_date);
        const dateStr = d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
        container.appendChild(
            el(
                'div',
                { style: 'display:flex;justify-content:space-between;align-items:center;padding:8px 12px;border-radius:var(--radius-sm);background:var(--bg-elevated);border:1px solid var(--border);' },
                el('span', { className: 'muted', style: 'font-size:0.84rem;' }, dateStr),
                el('strong', { className: 'mono-num' }, formatWeight(entry.weight_kg, 1))
            )
        );
    });
}

function renderGarage(selectedSlugs) {
    const grid = document.getElementById('profile-garage-grid');
    if (!grid) return;
    clearEl(grid);

    const selected = new Set(Array.isArray(selectedSlugs) ? selectedSlugs : []);
    EQUIPMENT_CATALOG.forEach((item) => {
        const checkbox = el('input', {
            type: 'checkbox',
            value: item.id,
            checked: selected.has(item.id),
        });
        const chip = el(
            'label',
            { className: 'equip-chip' },
            checkbox,
            el(
                'span',
                { className: 'equip-chip-face' },
                el('i', { className: `bx ${item.icon}`, 'aria-hidden': 'true' }),
                el('span', null, item.label)
            )
        );
        grid.appendChild(chip);
    });
}

function renderBadges(badges) {
    const grid = document.getElementById('profile-badges-grid');
    const countPill = document.getElementById('badges-count-pill');
    if (!grid) return;
    clearEl(grid);

    const list = Array.isArray(badges) ? badges : [];
    const unlockedCount = list.filter((b) => b.unlocked).length;
    if (countPill) countPill.textContent = `${unlockedCount} / ${list.length} unlocked`;

    list.forEach((badge) => {
        grid.appendChild(
            el(
                'div',
                { className: `badge-card${badge.unlocked ? ' unlocked' : ''}` },
                el('i', { className: `bx ${badge.icon || 'bx-medal'}`, 'aria-hidden': 'true' }),
                el('strong', { style: 'font-size:0.95rem;' }, badge.name),
                el('span', { className: 'muted', style: 'font-size:0.8rem;' }, badge.description)
            )
        );
    });
}

function hydrateProfile(data) {
    profileState = data;
    const user = data.user || {};
    const stats = data.stats || {};
    const settings = data.settings || {};
    const privacy = data.privacy_settings || {};

    if (settings.units === 'lbs' || settings.units === 'kg') {
        setUserUnits(settings.units);
    }

    const avatarImg = document.getElementById('profile-avatar-img');
    const usernameEl = document.getElementById('profile-username');
    const emailEl = document.getElementById('profile-email');
    const streakPill = document.getElementById('profile-streak-pill');
    const bestPill = document.getElementById('profile-best-streak-pill');
    const workoutsPill = document.getElementById('profile-workouts-pill');
    const lastPill = document.getElementById('last-workout-pill');

    if (avatarImg && user.avatar) {
        avatarImg.src = `../assets/${encodeURIComponent(user.avatar)}`;
        avatarImg.addEventListener('error', () => {
            avatarImg.src = '../assets/default_avatar.png';
        });
    }
    if (usernameEl && user.username) usernameEl.textContent = user.username;
    if (emailEl && user.email) emailEl.textContent = user.email;
    if (streakPill) streakPill.textContent = `${stats.streak_current || 0}d Streak`;
    if (bestPill) bestPill.textContent = `Best: ${stats.streak_max || 0}d`;
    if (workoutsPill) workoutsPill.textContent = `${stats.total_workouts || 0} Workouts`;
    if (lastPill) {
        lastPill.textContent = stats.last_workout_name
            ? `Last: ${stats.last_workout_name}`
            : 'No sessions logged yet';
    }

    // Fill biometrics form
    const hInput = document.getElementById('bio-height');
    const aInput = document.getElementById('bio-age');
    const gSelect = document.getElementById('bio-gender');
    const actSelect = document.getElementById('bio-activity');
    const goalSelect = document.getElementById('bio-goal');

    if (hInput && user.height_cm) hInput.value = String(user.height_cm);
    if (aInput && user.dob) aInput.value = computeAgeFromDob(user.dob);
    if (gSelect && user.gender) gSelect.value = user.gender;
    if (actSelect && user.activity_level) actSelect.value = user.activity_level;
    if (goalSelect && user.fitness_goal) goalSelect.value = user.fitness_goal;

    updateHealthReadout(user);

    // Pre-fill weight input placeholder cleanly
    const wInput = document.getElementById('weight-log-input');
    if (wInput && user.weight_kg) {
        wInput.placeholder = String(convertWeightValue(user.weight_kg, getUserUnits(), 1));
    }

    renderHeatmap(document.getElementById('profile-heatmap'), data.activity || {}, { days: 180 });
    renderWeightHistory(data.weight_history || []);
    renderGarage(data.garage || []);
    renderBadges(data.badges || []);

    // Settings & privacy controls
    const unitsSelect = document.getElementById('setting-units');
    const themeSelect = document.getElementById('setting-theme');
    const remDays = document.getElementById('setting-reminder-days');
    const remToggle = document.getElementById('setting-reminders');
    const lbToggle = document.getElementById('setting-show-leaderboard');
    const shareToggle = document.getElementById('setting-share-stats');

    if (unitsSelect) unitsSelect.value = getUserUnits();
    if (themeSelect) themeSelect.value = getActiveTheme();
    if (remDays) remDays.value = String(settings.reminder_days ?? 3);
    if (remToggle) remToggle.checked = settings.reminders !== false;
    if (lbToggle) lbToggle.checked = privacy.show_on_leaderboard !== false;
    if (shareToggle) shareToggle.checked = privacy.share_stats === true;
}

async function refreshProfile() {
    const res = await apiFetch('../php/api/user/get_profile_full.php');
    if (res && res.status === 'success') {
        hydrateProfile(res);
    }
}

document.addEventListener('DOMContentLoaded', async () => {
    await initUserContext();

    const dateInput = document.getElementById('weight-log-date');
    if (dateInput && !dateInput.value) {
        dateInput.value = formatLocalDateKey(new Date());
    }

    try {
        await refreshProfile();
    } catch (err) {
        showToast(err.message || 'Unable to load profile.', 'error');
    }

    // Avatar upload
    const avatarInput = document.getElementById('avatar-file-input');
    if (avatarInput) {
        avatarInput.addEventListener('change', async () => {
            const file = avatarInput.files && avatarInput.files[0];
            if (!file) return;
            const fd = new FormData();
            fd.append('avatar', file);
            try {
                const res = await apiFetch('../php/api/user/upload_avatar.php', {
                    method: 'POST',
                    body: fd,
                });
                const avatarImg = document.getElementById('profile-avatar-img');
                const sidebarImg = document.getElementById('sidebar-avatar');
                const newSrc = res?.avatar ? `../assets/${encodeURIComponent(res.avatar)}?t=${Date.now()}` : null;
                if (newSrc && avatarImg) avatarImg.src = newSrc;
                if (newSrc && sidebarImg) sidebarImg.src = newSrc;
                showToast('Profile avatar updated!', 'success');
            } catch (err) {
                showToast(err.message || 'Could not upload avatar.', 'error');
            } finally {
                avatarInput.value = '';
            }
        });
    }

    // Biometrics update
    const bioForm = document.getElementById('biometrics-form');
    if (bioForm) {
        bioForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById('bio-save-btn');
            if (btn) btn.disabled = true;
            try {
                const payload = {
                    height_cm: document.getElementById('bio-height')?.value || '',
                    age: document.getElementById('bio-age')?.value || '',
                    gender: document.getElementById('bio-gender')?.value || '',
                    activity: document.getElementById('bio-activity')?.value || '',
                    goal: document.getElementById('bio-goal')?.value || '',
                    unit: getUserUnits(),
                };
                await apiFetch('../php/api/user/update_profile.php', {
                    method: 'POST',
                    body: payload,
                });
                showToast('Health profile updated.', 'success');
                await refreshProfile();
            } catch (err) {
                showToast(err.message || 'Failed to update biometrics.', 'error');
            } finally {
                if (btn) btn.disabled = false;
            }
        });
    }

    // Log weight
    const weightForm = document.getElementById('weight-log-form');
    if (weightForm) {
        weightForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const wVal = Number(document.getElementById('weight-log-input')?.value);
            const dVal = document.getElementById('weight-log-date')?.value || formatLocalDateKey(new Date());
            if (!Number.isFinite(wVal) || wVal < 20 || wVal > 1100) {
                showToast('Please enter a valid positive body weight.', 'error');
                return;
            }
            const btn = document.getElementById('weight-log-btn');
            if (btn) btn.disabled = true;
            try {
                await apiFetch('../php/api/user/log_weight.php', {
                    method: 'POST',
                    body: { weight: wVal, unit: getUserUnits(), date: dVal },
                });
                showToast('Weight recorded.', 'success');
                document.getElementById('weight-log-input').value = '';
                await refreshProfile();
            } catch (err) {
                showToast(err.message || 'Could not log weight.', 'error');
            } finally {
                if (btn) btn.disabled = false;
            }
        });
    }

    // Save garage
    const garageBtn = document.getElementById('save-garage-btn');
    if (garageBtn) {
        garageBtn.addEventListener('click', async () => {
            garageBtn.disabled = true;
            const checked = Array.from(document.querySelectorAll('#profile-garage-grid input:checked')).map(
                (input) => input.value
            );
            try {
                await apiFetch('../php/api/workouts/save_garage.php', {
                    method: 'POST',
                    body: { equipment: checked },
                });
                showToast('My Garage equipment saved.', 'success');
            } catch (err) {
                showToast(err.message || 'Could not save garage.', 'error');
            } finally {
                garageBtn.disabled = false;
            }
        });
    }

    // Save settings & privacy
    const settingsForm = document.getElementById('settings-form');
    if (settingsForm) {
        settingsForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById('settings-save-btn');
            if (btn) btn.disabled = true;

            const units = document.getElementById('setting-units')?.value === 'lbs' ? 'lbs' : 'kg';
            const theme = document.getElementById('setting-theme')?.value || 'dark';
            const reminderDays = Number(document.getElementById('setting-reminder-days')?.value || 3);
            const reminders = Boolean(document.getElementById('setting-reminders')?.checked);
            const showOnLeaderboard = Boolean(document.getElementById('setting-show-leaderboard')?.checked);
            const shareStats = Boolean(document.getElementById('setting-share-stats')?.checked);

            try {
                await apiFetch('../php/api/user/save_settings.php', {
                    method: 'POST',
                    body: {
                        settings: {
                            units,
                            theme,
                            reminders,
                            reminder_days: reminderDays,
                        },
                        privacy_settings: {
                            show_on_leaderboard: showOnLeaderboard,
                            share_stats: shareStats,
                        },
                    },
                });
                setUserUnits(units);
                applyTheme(theme);
                if (profileState) {
                    renderWeightHistory(profileState.weight_history || []);
                }
                showToast('Preferences & privacy updated.', 'success');
            } catch (err) {
                showToast(err.message || 'Failed to save preferences.', 'error');
            } finally {
                if (btn) btn.disabled = false;
            }
        });
    }

    // Keep Preferences theme dropdown synced with sidebar theme switcher
    window.addEventListener('fz:themechange', (ev) => {
        const select = document.getElementById('setting-theme');
        if (select && ev.detail?.theme) {
            select.value = ev.detail.theme;
        }
    });

    const themeSelectEl = document.getElementById('setting-theme');
    if (themeSelectEl) {
        themeSelectEl.addEventListener('change', () => {
            applyTheme(themeSelectEl.value || 'dark');
        });
    }

    // Sign out (CSRF-protected POST)
    const logoutBtn = document.getElementById('profile-logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', async () => {
            logoutBtn.disabled = true;
            try {
                await apiFetch('../php/auth/logout.php', {
                    method: 'POST',
                    body: {},
                    redirectOn401: false,
                });
                window.location.href = '../index.php';
            } catch (err) {
                showToast(err.message || 'Could not sign out.', 'error');
                logoutBtn.disabled = false;
            }
        });
    }
});
