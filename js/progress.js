import { apiFetch } from './core/api.js';
import { el, clearEl, showToast } from './core/dom.js';
import {
    initUserContext,
    getUserUnits,
    convertWeightValue,
    formatWeight,
    formatLocalDateKey,
    parseDateSafe,
} from './core/state.js';

let overloadChart = null;
let latestOverloadHistory = [];

function getChartColors() {
    const styles = getComputedStyle(document.documentElement);
    const read = (name, fallback) => styles.getPropertyValue(name).trim() || fallback;
    return {
        accent: read('--accent', '#C8F135'),
        info: read('--info', '#38BDF8'),
        textMuted: read('--text-muted', '#9CA3AF'),
        border: read('--border', 'rgba(255,255,255,0.12)'),
    };
}

function updateUnitLabels() {
    const unit = getUserUnits();
    const oUnit = document.getElementById('overload-unit-label');
    const pUnit = document.getElementById('prog-weight-unit');
    if (oUnit) oUnit.textContent = unit;
    if (pUnit) pUnit.textContent = unit;
}

function renderOverloadChart(history) {
    const canvas = document.getElementById('overload-chart');
    if (!canvas || typeof window.Chart === 'undefined') return;

    const unit = getUserUnits();
    const palette = getChartColors();
    const labels = (history || []).map((row) =>
        parseDateSafe(row.log_date).toLocaleDateString(undefined, { month: 'short', day: 'numeric' })
    );
    const e1rmData = (history || []).map((row) => convertWeightValue(row.estimated_1rm, unit, 1));
    const weightData = (history || []).map((row) => convertWeightValue(row.weight, unit, 1));

    if (overloadChart) {
        overloadChart.destroy();
    }

    overloadChart = new window.Chart(canvas, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: `Est. 1RM (${unit})`,
                    data: e1rmData,
                    borderColor: palette.accent,
                    backgroundColor: 'rgba(200, 241, 53, 0.12)',
                    borderWidth: 2.5,
                    pointRadius: 4,
                    tension: 0.25,
                    fill: true,
                },
                {
                    label: `Working Weight (${unit})`,
                    data: weightData,
                    borderColor: palette.info,
                    borderDash: [5, 4],
                    borderWidth: 2,
                    pointRadius: 3,
                    tension: 0.2,
                    fill: false,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: { color: palette.textMuted },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: palette.textMuted, maxTicksLimit: 8 },
                },
                y: {
                    grid: { color: palette.border },
                    ticks: { color: palette.textMuted },
                },
            },
        },
    });
}

function renderOverloadSummary(history) {
    const prPill = document.getElementById('overload-pr-pill');
    const latestPill = document.getElementById('overload-latest-pill');
    const recentEl = document.getElementById('overload-recent-list');

    if (!history || history.length === 0) {
        if (prPill) prPill.textContent = 'Peak 1RM: --';
        if (latestPill) latestPill.textContent = 'Latest: --';
        if (recentEl) {
            clearEl(recentEl);
            recentEl.textContent = 'No sets logged yet for this lift.';
        }
        return;
    }

    const peakKg = Math.max(...history.map((r) => Number(r.estimated_1rm || 0)));
    const latest = history[history.length - 1];
    if (prPill) prPill.textContent = `Peak 1RM: ${formatWeight(peakKg, 1)}`;
    if (latestPill) {
        latestPill.textContent = `Latest: ${formatWeight(latest.weight, 1)} × ${latest.reps}`;
    }

    if (recentEl) {
        clearEl(recentEl);
        const list = el('div', { style: 'display:flex;gap:8px;flex-wrap:wrap;' });
        [...history]
            .slice(-6)
            .reverse()
            .forEach((row) => {
                const dateLabel = parseDateSafe(row.log_date).toLocaleDateString(undefined, {
                    month: 'short',
                    day: 'numeric',
                });
                list.appendChild(
                    el(
                        'span',
                        { className: 'pill mono-num' },
                        `${dateLabel}: ${formatWeight(row.weight, 1)} × ${row.reps} (1RM ${formatWeight(row.estimated_1rm, 1)})`
                    )
                );
            });
        recentEl.appendChild(list);
    }
}

async function loadOverloadData() {
    const select = document.getElementById('overload-exercise');
    const exercise = select ? select.value : 'Barbell Bench Press';
    try {
        const res = await apiFetch(`../php/api/user/get_overload.php?exercise=${encodeURIComponent(exercise)}`);
        latestOverloadHistory = (res && res.history) || [];
        renderOverloadSummary(latestOverloadHistory);
        renderOverloadChart(latestOverloadHistory);
    } catch (err) {
        showToast(err.message || 'Could not load overload history.', 'error');
    }
}

function openLightbox(src, titleText) {
    const modal = document.getElementById('photo-lightbox-modal');
    const stage = document.getElementById('lightbox-stage');
    const title = document.getElementById('lightbox-title');
    if (!modal || !stage) return;
    clearEl(stage);
    stage.appendChild(
        el('img', {
            src,
            alt: titleText || 'Progress check-in preview',
            style: 'max-height:70vh;width:100%;object-fit:contain;border-radius:var(--radius-md);background:var(--bg-elevated);',
        })
    );
    if (title) title.textContent = titleText || 'Progress Photo';
    modal.setAttribute('aria-hidden', 'false');
    modal.classList.add('is-open');
}

function closeLightbox() {
    const modal = document.getElementById('photo-lightbox-modal');
    const stage = document.getElementById('lightbox-stage');
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    if (stage) clearEl(stage);
}

function renderTimeline(entries) {
    const container = document.getElementById('progress-timeline');
    const emptyEl = document.getElementById('timeline-empty');
    const countPill = document.getElementById('timeline-count-pill');
    if (!container) return;

    clearEl(container);
    if (countPill) {
        const n = entries ? entries.length : 0;
        countPill.textContent = `${n} entr${n === 1 ? 'y' : 'ies'}`;
    }

    if (!entries || entries.length === 0) {
        if (emptyEl) emptyEl.hidden = false;
        return;
    }

    if (emptyEl) emptyEl.hidden = true;

    entries.forEach((entry) => {
        const header = el(
            'div',
            { className: 'card-header' },
            el('strong', { className: 'mono-num' }, parseDateSafe(entry.log_date).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' })),
            entry.weight_kg !== null && entry.weight_kg !== undefined
                ? el('span', { className: 'pill pill-accent mono-num' }, formatWeight(entry.weight_kg, 1))
                : null
        );

        const metrics = el('div', { style: 'display:flex;gap:8px;flex-wrap:wrap;' });
        [
            ['Chest', entry.chest_cm],
            ['Waist', entry.waist_cm],
            ['Arms', entry.arms_cm],
            ['Thighs', entry.thighs_cm],
        ].forEach(([label, val]) => {
            if (val !== null && val !== undefined && val !== '') {
                metrics.appendChild(el('span', { className: 'pill mono-num' }, `${label}: ${val} cm`));
            }
        });

        const thumbs = el('div', { className: 'timeline-thumbs' });
        [
            ['Front', entry.photo_front],
            ['Side', entry.photo_side],
            ['Back', entry.photo_back],
        ].forEach(([angle, url]) => {
            if (!url) return;
            const btn = el(
                'button',
                {
                    type: 'button',
                    className: 'timeline-thumb-btn',
                    title: `View ${angle} photo`,
                    onClick: () => openLightbox(url, `${entry.log_date} — ${angle}`),
                },
                el('img', { src: url, alt: `${angle} check-in photo on ${entry.log_date}`, loading: 'lazy' })
            );
            thumbs.appendChild(btn);
        });

        const card = el(
            'article',
            { className: 'timeline-entry' },
            header,
            metrics.children.length ? metrics : null,
            entry.notes ? el('p', { className: 'muted', style: 'font-size:0.88rem;' }, entry.notes) : null,
            thumbs.children.length ? thumbs : null
        );
        container.appendChild(card);
    });
}

async function loadProgressTimeline() {
    try {
        const res = await apiFetch('../php/api/user/get_progress.php?limit=30');
        renderTimeline((res && res.progress) || []);
    } catch (err) {
        showToast(err.message || 'Could not load check-in timeline.', 'error');
    }
}

function wirePhotoPickers() {
    [
        ['photo-front', 'label-photo-front', 'name-photo-front'],
        ['photo-side', 'label-photo-side', 'name-photo-side'],
        ['photo-back', 'label-photo-back', 'name-photo-back'],
    ].forEach(([inputId, labelId, textId]) => {
        const input = document.getElementById(inputId);
        const label = document.getElementById(labelId);
        const textEl = document.getElementById(textId);
        if (!input || !label || !textEl) return;

        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (file) {
                label.classList.add('has-file');
                textEl.textContent = file.name.length > 16 ? `${file.name.slice(0, 14)}...` : file.name;
            } else {
                label.classList.remove('has-file');
                textEl.textContent = 'Add photo';
            }
        });
    });
}

function resetPhotoPickers() {
    [
        ['label-photo-front', 'name-photo-front'],
        ['label-photo-side', 'name-photo-side'],
        ['label-photo-back', 'name-photo-back'],
    ].forEach(([labelId, textId]) => {
        const label = document.getElementById(labelId);
        const textEl = document.getElementById(textId);
        if (label) label.classList.remove('has-file');
        if (textEl) textEl.textContent = 'Add photo';
    });
}

document.addEventListener('DOMContentLoaded', async () => {
    await initUserContext();
    updateUnitLabels();

    const dateInput = document.getElementById('prog-date');
    if (dateInput && !dateInput.value) {
        dateInput.value = formatLocalDateKey(new Date());
    }

    wirePhotoPickers();

    const exerciseSelect = document.getElementById('overload-exercise');
    if (exerciseSelect) {
        exerciseSelect.addEventListener('change', () => loadOverloadData());
    }

    const overloadForm = document.getElementById('overload-form');
    if (overloadForm) {
        overloadForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = document.getElementById('overload-submit');
            const weight = Number(document.getElementById('overload-weight')?.value);
            const reps = Number(document.getElementById('overload-reps')?.value);
            const exerciseName = exerciseSelect?.value || 'Barbell Bench Press';

            if (!Number.isFinite(weight) || weight <= 0 || !Number.isFinite(reps) || reps < 1) {
                showToast('Enter valid weight and reps.', 'error');
                return;
            }

            if (submitBtn) submitBtn.disabled = true;
            try {
                await apiFetch('../php/api/user/save_overload.php', {
                    method: 'POST',
                    body: {
                        exercise_name: exerciseName,
                        weight,
                        reps,
                        unit: getUserUnits(),
                    },
                });
                showToast('Set logged cleanly.', 'success');
                document.getElementById('overload-weight').value = '';
                document.getElementById('overload-reps').value = '';
                await loadOverloadData();
            } catch (err) {
                showToast(err.message || 'Could not save lift.', 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    const progressForm = document.getElementById('progress-form');
    if (progressForm) {
        progressForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = document.getElementById('progress-submit');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const formData = new FormData(progressForm);
                formData.set('unit', getUserUnits());
                await apiFetch('../php/api/user/save_progress.php', {
                    method: 'POST',
                    body: formData,
                });
                showToast('Body check-in saved!', 'success');
                progressForm.reset();
                if (dateInput) dateInput.value = formatLocalDateKey(new Date());
                resetPhotoPickers();
                await loadProgressTimeline();
            } catch (err) {
                showToast(err.message || 'Could not save body check-in.', 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    const closeBtn = document.getElementById('lightbox-close');
    const modal = document.getElementById('photo-lightbox-modal');
    if (closeBtn) closeBtn.addEventListener('click', closeLightbox);
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeLightbox();
        });
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeLightbox();
    });

    window.addEventListener('fz:themechange', () => {
        renderOverloadChart(latestOverloadHistory);
    });

    await Promise.all([loadOverloadData(), loadProgressTimeline()]);
});
