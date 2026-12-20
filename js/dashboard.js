import { apiFetch } from './core/api.js';
import { showToast } from './core/dom.js';
import { initUserContext, getUserUnits, convertWeightValue, parseDateSafe } from './core/state.js';

let activeFilter = 'all';
let activeRange = 7;
let activityChart = null;
let weightChart = null;
let latestStats = null;
let latestWeightHistory = [];

function getChartPalette() {
    const styles = getComputedStyle(document.documentElement);
    const read = (name, fallback) => styles.getPropertyValue(name).trim() || fallback;
    return {
        accent: read('--accent', '#C8F135'),
        accentText: read('--accent-text', '#C8F135'),
        textMuted: read('--text-muted', '#9CA3AF'),
        border: read('--border', 'rgba(255,255,255,0.12)'),
        surface: read('--surface', '#141720'),
        info: read('--info', '#38BDF8'),
    };
}

function formatAxisDate(dateStr) {
    const d = parseDateSafe(dateStr);
    return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
}

function renderActivityChart(activityData) {
    const canvas = document.getElementById('activity-chart');
    if (!canvas || typeof window.Chart === 'undefined') return;

    const palette = getChartPalette();
    const labels = (activityData || []).map((row) => formatAxisDate(row.date));
    const values = (activityData || []).map((row) => Number((Number(row.duration || 0) / 60).toFixed(1)));

    if (activityChart) {
        activityChart.destroy();
    }

    activityChart = new window.Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Minutes',
                    data: values,
                    backgroundColor: palette.accent,
                    borderRadius: 6,
                    maxBarThickness: 28,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.parsed.y} min`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: palette.textMuted, maxTicksLimit: 8 },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: palette.border },
                    ticks: { color: palette.textMuted },
                },
            },
        },
    });
}

function renderWeightChart(history) {
    const canvas = document.getElementById('weight-chart');
    if (!canvas || typeof window.Chart === 'undefined') return;

    const unit = getUserUnits();
    const badge = document.getElementById('weight-unit-badge');
    if (badge) badge.textContent = unit;

    const palette = getChartPalette();
    const sorted = [...(history || [])].sort((a, b) =>
        String(a.log_day || a.log_date).localeCompare(String(b.log_day || b.log_date))
    );
    const labels = sorted.map((row) => formatAxisDate(row.log_day || row.log_date));
    const values = sorted.map((row) => convertWeightValue(row.weight_kg, unit, 1));

    if (weightChart) {
        weightChart.destroy();
    }

    weightChart = new window.Chart(canvas, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: `Weight (${unit})`,
                    data: values,
                    borderColor: palette.info,
                    backgroundColor: 'rgba(56, 189, 248, 0.14)',
                    borderWidth: 2.5,
                    pointRadius: 3.5,
                    pointBackgroundColor: palette.info,
                    tension: 0.32,
                    fill: true,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.parsed.y} ${unit}`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: palette.textMuted, maxTicksLimit: 6 },
                },
                y: {
                    grid: { color: palette.border },
                    ticks: { color: palette.textMuted },
                },
            },
        },
    });
}

function updateKpis(stats) {
    const workoutsEl = document.getElementById('kpi-workouts');
    const durationEl = document.getElementById('kpi-duration');
    const caloriesEl = document.getElementById('kpi-calories');
    const weeklyEl = document.getElementById('kpi-weekly');
    const weeklyPctEl = document.getElementById('kpi-weekly-pct');
    const noteEl = document.getElementById('kpi-filter-note');

    const totalWorkouts = Number(stats.total_workouts || 0);
    const totalSeconds = Math.max(0, Number(stats.total_duration || 0));
    const totalMinutes = Math.floor(totalSeconds / 60);
    const hours = Math.floor(totalMinutes / 60);
    const mins = totalMinutes % 60;
    const formattedDuration = hours > 0 ? `${hours}h ${mins}m` : (totalMinutes > 0 ? `${totalMinutes}m` : `${totalSeconds}s`);
    const totalCalories = Number(stats.total_calories || 0);
    const thisWeek = Number(stats.workouts_this_week || 0);
    const goal = Math.max(1, Number(stats.weekly_goal || 5));
    const pct = Math.min(100, Math.round((thisWeek / goal) * 100));

    if (workoutsEl) workoutsEl.textContent = String(totalWorkouts);
    if (durationEl) durationEl.textContent = formattedDuration;
    if (caloriesEl) caloriesEl.textContent = `${totalCalories.toLocaleString()} kcal`;
    if (weeklyEl) weeklyEl.textContent = `${thisWeek} / ${goal}`;
    if (weeklyPctEl) weeklyPctEl.textContent = `${pct}%`;

    if (noteEl) {
        if (activeFilter === '7') noteEl.textContent = 'Last 7 days';
        else if (activeFilter === '30') noteEl.textContent = 'Last 30 days';
        else noteEl.textContent = 'All recorded sessions';
    }
}

async function loadStats() {
    try {
        const res = await apiFetch(
            `../php/api/user/get_user_stats.php?range=${encodeURIComponent(String(activeRange))}&filter=${encodeURIComponent(activeFilter)}`
        );
        if (res && res.stats) {
            latestStats = res.stats;
            updateKpis(res.stats);
            renderActivityChart(res.stats.activity_data || []);
        }
    } catch (err) {
        showToast(err.message || 'Could not load dashboard metrics.', 'error');
    }
}

async function loadWeightChart() {
    try {
        const res = await apiFetch('../php/api/user/get_weight_history.php?limit=30');
        latestWeightHistory = (res && res.history) || [];
        renderWeightChart(latestWeightHistory);
    } catch (err) {
        showToast(err.message || 'Could not load weight history.', 'error');
    }
}

function bindSegmentedGroup(groupId, onSelect) {
    const group = document.getElementById(groupId);
    if (!group) return;
    group.addEventListener('click', (e) => {
        const btn = e.target.closest('button.seg-btn');
        if (!btn) return;
        group.querySelectorAll('.seg-btn').forEach((node) => node.classList.remove('active'));
        btn.classList.add('active');
        onSelect(btn);
    });
}

document.addEventListener('DOMContentLoaded', async () => {
    await initUserContext();

    bindSegmentedGroup('dashboard-time-filter', (btn) => {
        activeFilter = btn.dataset.filter || 'all';
        loadStats();
    });

    bindSegmentedGroup('activity-chart-toggles', (btn) => {
        activeRange = Number(btn.dataset.range || 7);
        loadStats();
    });

    window.addEventListener('fz:themechange', () => {
        if (latestStats) renderActivityChart(latestStats.activity_data || []);
        if (latestWeightHistory.length) renderWeightChart(latestWeightHistory);
    });

    await Promise.all([loadStats(), loadWeightChart()]);
});
