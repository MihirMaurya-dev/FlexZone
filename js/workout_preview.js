import { apiFetch } from './core/api.js';
import { el, clearEl, showToast } from './core/dom.js';
import { renderExerciseSvg } from './exercises/svg_library.js';

document.addEventListener('DOMContentLoaded', () => {
    const titleEl = document.getElementById('preview-title');
    const detailsEl = document.getElementById('preview-details');
    const listEl = document.getElementById('preview-list');
    const startBtn = document.getElementById('start-workout-btn');
    const regenBtn = document.getElementById('regenerate-btn');
    const backBtn = document.getElementById('preview-back-btn');
    const exCountEl = document.getElementById('preview-ex-count');
    const setCountEl = document.getElementById('preview-set-count');
    const estMinsEl = document.getElementById('preview-est-mins');

    const params = new URLSearchParams(window.location.search);
    const type = params.get('type') || 'beginner';
    const muscle = params.get('muscle') || '';
    const category = params.get('category') || '';
    const equipment = params.get('equipment') || '';
    const duration = params.get('duration') || '30';
    const difficulty = params.get('difficulty') || 'intermediate';

    if (backBtn && type === 'custom') {
        backBtn.setAttribute('href', 'custom_workout.php');
    }

    let currentPlanKey = null;

    function buildTitle() {
        if (type !== 'custom') {
            return `${type.charAt(0).toUpperCase() + type.slice(1)} Training Session`;
        }
        const parts = [];
        if (category) parts.push(category);
        if (muscle) parts.push(muscle);
        else parts.push('Custom');
        return `${parts.join(' • ')} (${duration}m)`;
    }

    async function loadPreview() {
        if (startBtn) startBtn.disabled = true;
        if (titleEl) titleEl.textContent = buildTitle();
        if (detailsEl) detailsEl.textContent = 'Calibrating warm-up, working sets, rest timers, and cooldown...';

        const apiParams = new URLSearchParams();
        apiParams.set('type', type);
        if (type === 'custom') {
            apiParams.set('duration', duration);
            apiParams.set('difficulty', difficulty);
            if (muscle) apiParams.set('muscle', muscle);
            if (category) apiParams.set('category', category);
            if (equipment) apiParams.set('equipment', equipment);
        }

        try {
            const data = await apiFetch(`../php/api/workouts/generate_workout.php?${apiParams.toString()}`);
            const exercises = data.workout || [];
            if (exercises.length === 0) {
                throw new Error('No exercises found for those filters.');
            }

            // Clean stale preview plans from sessionStorage
            for (let i = sessionStorage.length - 1; i >= 0; i--) {
                const k = sessionStorage.key(i);
                if (k && k.startsWith('workout_plan_')) {
                    sessionStorage.removeItem(k);
                }
            }

            currentPlanKey = `workout_plan_${Date.now()}`;
            sessionStorage.setItem(currentPlanKey, JSON.stringify({
                title: buildTitle(),
                exercises,
            }));

            renderPreview(exercises, data.estimated_seconds);
            if (startBtn) startBtn.disabled = false;
        } catch (err) {
            clearEl(listEl);
            listEl?.appendChild(el('div', { className: 'empty-state', text: err.message || 'Failed to generate workout.' }));
            if (detailsEl) detailsEl.textContent = 'Try adjusting equipment or muscle filters in the Custom Builder.';
            showToast(err.message || 'Failed to generate workout', 'error');
        }
    }

    function renderPreview(exercises, apiEstimatedSec) {
        clearEl(listEl);

        let totalSets = 0;
        let calcSec = 0;

        exercises.forEach((ex, idx) => {
            const sets = Math.max(1, Number(ex.sets || 1));
            const rest = Math.max(0, Number(ex.rest_seconds || 20));
            const activePerSet = ex.duration_seconds
                ? Number(ex.duration_seconds)
                : Math.max(25, Math.round(Number(ex.reps || 12) * 3));

            totalSets += sets;
            calcSec += sets * activePerSet + sets * rest;

            const metricText = ex.duration_seconds
                ? `${sets > 1 ? `${sets} × ` : ''}${ex.duration_seconds}s`
                : `${sets} × ${ex.reps || 12} reps`;

            const thumb = el('div', { className: 'preview-thumb' });
            thumb.appendChild(renderExerciseSvg(ex.image_url, { alt: ex.exercise_name }));

            const info = el(
                'div',
                {},
                el('div', { style: 'font-weight:600;font-size:0.98rem;', text: `${idx + 1}. ${ex.exercise_name}` }),
                el('div', { className: 'muted', style: 'font-size:0.82rem;margin-top:2px;', text: `${ex.type} • ${ex.muscle_group || 'Full Body'} • ${ex.equipment || 'Bodyweight'}` })
            );

            const metaRight = el(
                'div',
                { className: 'preview-meta-right', style: 'display:flex;gap:6px;align-items:center;' },
                el('span', { className: 'pill pill-accent mono-num', text: metricText }),
                el('span', { className: 'pill mono-num', text: `${rest}s rest` })
            );

            listEl.appendChild(el('div', { className: 'preview-item' }, thumb, info, metaRight));
        });

        const estMins = Math.max(1, Math.round((apiEstimatedSec || calcSec) / 60));
        if (exCountEl) exCountEl.textContent = String(exercises.length);
        if (setCountEl) setCountEl.textContent = String(totalSets);
        if (estMinsEl) estMinsEl.textContent = `${estMins} min`;
        if (detailsEl) detailsEl.textContent = `${exercises.length} exercises • ${totalSets} total sets • ~${estMins} minutes`;
    }

    if (startBtn) {
        startBtn.addEventListener('click', () => {
            if (!currentPlanKey) return;
            const targetParams = new URLSearchParams(window.location.search);
            targetParams.set('plan_key', currentPlanKey);
            window.location.href = `workout.php?${targetParams.toString()}`;
        });
    }

    if (regenBtn) {
        regenBtn.addEventListener('click', loadPreview);
    }

    loadPreview();
});
