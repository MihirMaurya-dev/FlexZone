import { apiFetch } from './core/api.js';
import { showToast } from './core/dom.js';
import { formatLocalDateKey, parseDateSafe, readScopedJson, writeScopedJson } from './core/state.js';

const QUOTES = [
    'Discipline is choosing between what you want now and what you want most.',
    'Small daily reps compound into undeniable strength.',
    'Leave every session stronger than you walked in.',
    'Precision in movement beats ego on the bar.',
    'Consistency builds the engine; intensity sharpens it.',
];

const CHALLENGES = [
    'Complete 30 bodyweight squats before noon.',
    'Hold a 60-second plank with steady breathing.',
    'Add 15 push-ups after your main workout.',
    'Take a brisk 15-minute recovery walk today.',
    'Hit 50 jumping jacks as a mid-day energy reset.',
];

const RING_CIRCUMFERENCE = 238.76;
const HYDRATION_TARGET = 8;
const HYDRATION_MAX = 12;

document.addEventListener('DOMContentLoaded', async () => {
    const quoteEl = document.getElementById('quote-text');
    const dateEl = document.getElementById('daily-date-label');
    if (quoteEl) quoteEl.textContent = QUOTES[new Date().getDate() % QUOTES.length];
    if (dateEl) {
        dateEl.textContent = new Date().toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
    }

    setupWorkoutButtons();

    try {
        const userRes = await apiFetch('../php/api/user/get_user.php');
        const userId = userRes.userid;
        const usernameEl = document.getElementById('home-username');
        if (usernameEl && userRes.username) usernameEl.textContent = userRes.username;

        const [profileRes, statsRes, historyRes, reminderRes] = await Promise.all([
            apiFetch('../php/api/user/get_profile.php'),
            apiFetch('../php/api/user/get_user_stats.php'),
            apiFetch('../php/api/workouts/get_workout_history.php?limit=1'),
            apiFetch('../php/api/user/check_reminders.php').catch(() => null),
        ]);

        if (!profileRes.profile?.height_cm || !profileRes.profile?.weight_kg) {
            window.location.href = 'onboarding.php';
            return;
        }

        renderWeeklyGoal(statsRes.stats);
        renderRecentAndSuggestion(historyRes.history || []);
        setupDailyChallenge(userId, profileRes.profile.challenge_data);
        setupHydration(userId, profileRes.profile.hydration_data);

        if (reminderRes && reminderRes.remind && reminderRes.message) {
            const shownKey = `fz_reminded_${formatLocalDateKey()}`;
            if (!sessionStorage.getItem(shownKey)) {
                sessionStorage.setItem(shownKey, '1');
                showToast(reminderRes.message, 'info', 5000);
            }
        }
    } catch (err) {
        if (err.message !== 'Authentication required') {
            console.error('Home initialization error:', err);
        }
    }
});

function setupWorkoutButtons() {
    document.querySelectorAll('.workout-launch').forEach((btn) => {
        btn.addEventListener('click', () => {
            const type = btn.getAttribute('data-type') || 'beginner';
            if (type === 'custom_targeted') {
                const params = new URLSearchParams();
                params.set('type', 'custom');
                params.set('duration', btn.getAttribute('data-duration') || '30');
                const muscle = btn.getAttribute('data-muscle');
                const category = btn.getAttribute('data-category');
                const equipment = btn.getAttribute('data-equipment');
                if (muscle) params.set('muscle', muscle);
                if (category) params.set('category', category);
                if (equipment) params.set('equipment', equipment);
                window.location.href = `workout_preview.php?${params.toString()}`;
            } else {
                window.location.href = `workout_preview.php?type=${encodeURIComponent(type)}`;
            }
        });
    });
}

function renderWeeklyGoal(stats) {
    if (!stats) return;
    const done = stats.workouts_this_week || 0;
    const goal = stats.weekly_goal || 5;
    const pct = Math.min(100, Math.round((done / Math.max(1, goal)) * 100));

    const countEl = document.getElementById('weekly-goal-count');
    const pctEl = document.getElementById('weekly-goal-pct');
    const ringEl = document.getElementById('weekly-goal-ring');

    if (countEl) countEl.textContent = `${done} / ${goal}`;
    if (pctEl) pctEl.textContent = `${pct}%`;
    if (ringEl) {
        const offset = RING_CIRCUMFERENCE - (pct / 100) * RING_CIRCUMFERENCE;
        ringEl.style.strokeDashoffset = String(offset);
    }
}

function renderRecentAndSuggestion(history) {
    const sugEl = document.getElementById('daily-suggestion');
    const nameEl = document.getElementById('recent-workout-name');
    const metaEl = document.getElementById('recent-workout-meta');

    const defaultDays = [
        'Active Mobility & Core • 20 Min',
        'Chest & Upper Push • 35 Min',
        'Back & Posterior Pull • 35 Min',
        'Lower Body Strength • 40 Min',
        'Shoulders & Arms • 30 Min',
        'Full Body Conditioning • 35 Min',
        'Cardio & Core Engine • 25 Min',
    ];

    let suggestion = defaultDays[new Date().getDay()];

    if (history.length > 0) {
        const last = history[0];
        const mins = Math.max(1, Math.round((last.duration_seconds || 0) / 60));
        const dStr = parseDateSafe(last.log_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        if (nameEl) nameEl.textContent = last.workout_name || 'Workout';
        if (metaEl) metaEl.textContent = `${dStr} • ${mins} min • ${Math.round(last.calories_burned || 0)} kcal`;

        const lower = (last.workout_name || '').toLowerCase();
        if (lower.includes('chest') || lower.includes('push')) suggestion = 'Back & Pull Focus • 35 Min';
        else if (lower.includes('back')) suggestion = 'Legs & Conditioning • 40 Min';
        else if (lower.includes('leg')) suggestion = 'Upper Push & Core • 35 Min';
    }

    if (sugEl) sugEl.textContent = suggestion;
}

function setupDailyChallenge(userId, serverData) {
    const textEl = document.getElementById('challenge-text');
    const statusEl = document.getElementById('challenge-status');
    const btn = document.getElementById('challenge-complete-btn');
    if (!textEl || !btn) return;

    const today = formatLocalDateKey();
    let state = (serverData && serverData.date === today)
        ? serverData
        : readScopedJson(userId, 'daily_challenge', null);

    if (!state || state.date !== today) {
        state = {
            date: today,
            text: CHALLENGES[new Date().getDate() % CHALLENGES.length],
            completed: false,
        };
        writeScopedJson(userId, 'daily_challenge', state);
        apiFetch('../php/api/user/sync_daily_data.php', {
            method: 'POST',
            body: JSON.stringify({ challenge_data: state }),
        }).catch(() => {});
    }

    function render() {
        textEl.textContent = state.text;
        if (statusEl) {
            statusEl.textContent = state.completed ? 'Completed' : 'Pending';
        }
        btn.disabled = Boolean(state.completed);
        btn.textContent = state.completed ? 'Completed Today' : 'Mark Complete';
    }

    btn.addEventListener('click', async () => {
        state.completed = true;
        writeScopedJson(userId, 'daily_challenge', state);
        render();
        try {
            await apiFetch('../php/api/user/sync_daily_data.php', {
                method: 'POST',
                body: JSON.stringify({ challenge_data: state }),
            });
            showToast('Daily challenge completed!', 'success');
        } catch (err) {
            showToast(err.message || 'Could not sync challenge', 'error');
        }
    });

    render();
}

function setupHydration(userId, serverData) {
    const readout = document.getElementById('hydro-readout');
    const fill = document.getElementById('hydro-fill');
    const minus = document.getElementById('hydro-minus');
    const plus = document.getElementById('hydro-plus');
    if (!readout || !minus || !plus) return;

    const today = formatLocalDateKey();
    let state = (serverData && serverData.date === today)
        ? { date: today, count: Number(serverData.count || 0) }
        : readScopedJson(userId, 'hydration_tracker', { date: today, count: 0 });

    if (state.date !== today) {
        state = { date: today, count: 0 };
        writeScopedJson(userId, 'hydration_tracker', state);
    }

    function render() {
        readout.textContent = `${state.count} / ${HYDRATION_TARGET} cups`;
        if (fill) {
            fill.style.width = `${Math.min(100, Math.round((state.count / HYDRATION_TARGET) * 100))}%`;
        }
    }

    async function updateCount(delta) {
        const next = Math.max(0, Math.min(HYDRATION_MAX, state.count + delta));
        if (next === state.count) return;
        state.count = next;
        writeScopedJson(userId, 'hydration_tracker', state);
        render();
        try {
            await apiFetch('../php/api/user/sync_daily_data.php', {
                method: 'POST',
                body: JSON.stringify({ hydration_data: state }),
            });
        } catch {
            // non-blocking background sync
        }
    }

    minus.addEventListener('click', () => updateCount(-1));
    plus.addEventListener('click', () => updateCount(1));
    render();
}
