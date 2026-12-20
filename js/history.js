import { apiFetch } from './core/api.js';
import { el, clearEl, showToast } from './core/dom.js';
import { initUserContext, parseDateSafe, renderHeatmap } from './core/state.js';

let currentPage = 1;
let totalPages = 1;
let debounceTimer = null;

function formatDuration(seconds) {
    const secs = Math.max(0, Number(seconds || 0));
    const mins = Math.floor(secs / 60);
    const rem = secs % 60;
    if (mins === 0) return `${rem}s`;
    return rem > 0 ? `${mins}m ${rem}s` : `${mins}m`;
}

function formatCompletedAt(raw) {
    const d = parseDateSafe(raw);
    return d.toLocaleString(undefined, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

async function copySessionSummary(entry) {
    const text = `FlexZone Workout: ${entry.workout_name} | ${formatDuration(entry.duration_seconds)} | ${entry.calories_burned} kcal (${formatCompletedAt(entry.log_date)})`;
    try {
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            await navigator.clipboard.writeText(text);
            showToast('Session summary copied to clipboard.', 'success');
            return;
        }
        throw new Error('Clipboard API unavailable');
    } catch {
        showToast('Clipboard access blocked. Copy manually from the table.', 'info');
    }
}

function renderRows(rows) {
    const tbody = document.getElementById('history-tbody');
    const emptyEl = document.getElementById('history-empty');
    if (!tbody) return;
    clearEl(tbody);

    if (!rows || rows.length === 0) {
        if (emptyEl) emptyEl.hidden = false;
        return;
    }

    if (emptyEl) emptyEl.hidden = true;

    rows.forEach((row) => {
        const shareBtn = el(
            'button',
            {
                type: 'button',
                className: 'btn btn-ghost btn-sm',
                title: 'Copy workout summary',
                onClick: () => copySessionSummary(row),
            },
            el('i', { className: 'bx bx-share-alt', 'aria-hidden': 'true' }),
            'Copy'
        );

        const tr = el(
            'tr',
            null,
            el('td', { dataset: { label: 'Session' }, style: 'font-weight:600;' }, row.workout_name || 'Workout'),
            el('td', { dataset: { label: 'Duration' }, className: 'mono-num' }, formatDuration(row.duration_seconds)),
            el('td', { dataset: { label: 'Calories' }, className: 'mono-num' }, `${Number(row.calories_burned || 0)} kcal`),
            el('td', { dataset: { label: 'Completed' }, className: 'muted' }, formatCompletedAt(row.log_date)),
            el('td', { dataset: { label: 'Share' } }, shareBtn)
        );
        tbody.appendChild(tr);
    });
}

function updatePagination(pagination) {
    const total = Number((pagination && pagination.total) || 0);
    totalPages = Math.max(1, Number((pagination && pagination.total_pages) || 1));
    currentPage = Math.min(Math.max(1, Number((pagination && pagination.page) || 1)), totalPages);

    const totalPill = document.getElementById('history-total-pill');
    const indicator = document.getElementById('page-indicator');
    const prevBtn = document.getElementById('prev-page');
    const nextBtn = document.getElementById('next-page');

    if (totalPill) totalPill.textContent = `${total} session${total === 1 ? '' : 's'}`;
    if (indicator) indicator.textContent = `Page ${currentPage} of ${totalPages}`;
    if (prevBtn) prevBtn.disabled = currentPage <= 1;
    if (nextBtn) nextBtn.disabled = currentPage >= totalPages;
}

async function loadHistory(page = 1) {
    const search = (document.getElementById('history-search')?.value || '').trim();
    const type = (document.getElementById('history-type')?.value || '').trim();
    const date = (document.getElementById('filter-date')?.value || '').trim();

    const clearBtn = document.getElementById('clear-date-filter');
    const statusPill = document.getElementById('heatmap-status');
    if (clearBtn) clearBtn.hidden = !date;
    if (statusPill) statusPill.textContent = date ? `Filtered: ${date}` : 'Click any day to filter';

    const params = new URLSearchParams({
        page: String(Math.max(1, page)),
        limit: '15',
    });
    if (search) params.set('search', search);
    if (type) params.set('type', type);
    if (date) params.set('date', date);

    try {
        const res = await apiFetch(`../php/api/workouts/get_workout_history.php?${params.toString()}`);
        renderRows((res && res.history) || []);
        updatePagination((res && res.pagination) || {});
    } catch (err) {
        showToast(err.message || 'Unable to load workout history.', 'error');
    }
}

async function loadHeatmap() {
    const container = document.getElementById('history-heatmap');
    if (!container) return;

    try {
        const res = await apiFetch('../php/api/workouts/get_heatmap_data.php?months=6');
        const map = (res && res.heatmap) || {};
        renderHeatmap(container, map, {
            days: 180,
            onDayClick: (dateKey) => {
                const dateInput = document.getElementById('filter-date');
                if (dateInput) dateInput.value = dateKey;
                loadHistory(1);
            },
        });
    } catch (err) {
        showToast(err.message || 'Could not load activity heatmap.', 'error');
    }
}

document.addEventListener('DOMContentLoaded', async () => {
    await initUserContext();

    const searchInput = document.getElementById('history-search');
    const typeSelect = document.getElementById('history-type');
    const dateInput = document.getElementById('filter-date');
    const clearDateBtn = document.getElementById('clear-date-filter');
    const resetBtn = document.getElementById('reset-filters');
    const prevBtn = document.getElementById('prev-page');
    const nextBtn = document.getElementById('next-page');

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => loadHistory(1), 250);
        });
    }
    if (typeSelect) typeSelect.addEventListener('change', () => loadHistory(1));
    if (dateInput) dateInput.addEventListener('change', () => loadHistory(1));

    const resetDateOnly = () => {
        if (dateInput) dateInput.value = '';
        loadHistory(1);
    };

    if (clearDateBtn) clearDateBtn.addEventListener('click', resetDateOnly);

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            if (searchInput) searchInput.value = '';
            if (typeSelect) typeSelect.value = '';
            if (dateInput) dateInput.value = '';
            loadHistory(1);
        });
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            if (currentPage > 1) loadHistory(currentPage - 1);
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            if (currentPage < totalPages) loadHistory(currentPage + 1);
        });
    }

    await Promise.all([loadHeatmap(), loadHistory(1)]);
});
