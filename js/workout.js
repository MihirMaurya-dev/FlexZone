import { apiFetch } from './core/api.js';
import { el, clearEl, showToast } from './core/dom.js';
import { formatLocalDateKey, getUserUnits, initUserContext, toKg } from './core/state.js';
import { renderExerciseSvg } from './exercises/svg_library.js';

const RING_CIRCUMFERENCE = 427.26;

function setBtnContent(btn, iconClass, label, iconAfter = false) {
    if (!btn) return;
    clearEl(btn);
    const icon = el('i', { className: `bx ${iconClass}`, 'aria-hidden': 'true' });
    const span = el('span', null, label);
    if (iconAfter) {
        btn.append(span, icon);
    } else {
        btn.append(icon, span);
    }
}

document.addEventListener('DOMContentLoaded', async () => {
    const urlParams = new URLSearchParams(window.location.search);
    const planKey = urlParams.get('plan_key');

    const state = {
        workoutTitle: 'FlexZone Session',
        steps: [],
        stepIndex: 0,
        userWeightKg: 70,
        totalActiveSeconds: 0,
        totalCalories: 0,
        stepElapsedSeconds: 0,
        timeLeft: 0,
        stepDuration: 0,
        isPaused: false,
        isFinished: false,
        timerId: null,
        overloadEntries: [],
        audioCtx: null,
    };

    const dom = {
        phasePill: document.getElementById('hud-phase-pill'),
        workoutTitle: document.getElementById('hud-workout-title'),
        progressLabel: document.getElementById('hud-progress-label'),
        progressBar: document.getElementById('hud-progress-bar'),
        progressFill: document.getElementById('hud-progress-fill'),
        kcalPill: document.getElementById('hud-kcal-pill'),
        elapsedPill: document.getElementById('hud-elapsed-pill'),
        muscleBadge: document.getElementById('hud-muscle-badge'),
        setBadge: document.getElementById('hud-set-badge'),
        visualContainer: document.getElementById('hud-visual-container'),
        exerciseName: document.getElementById('hud-exercise-name'),
        exerciseDesc: document.getElementById('hud-exercise-desc'),
        modeLabel: document.getElementById('hud-mode-label'),
        upNext: document.getElementById('hud-up-next'),
        ringFill: document.getElementById('hud-ring-fill'),
        mainMetric: document.getElementById('hud-main-metric'),
        subMetric: document.getElementById('hud-sub-metric'),
        prevBtn: document.getElementById('hud-prev-btn'),
        pauseBtn: document.getElementById('hud-pause-btn'),
        add15Btn: document.getElementById('hud-add15-btn'),
        nextBtn: document.getElementById('hud-next-btn'),
        quicklogWrap: document.getElementById('hud-quicklog'),
        quicklogWeight: document.getElementById('quicklog-weight'),
        quicklogReps: document.getElementById('quicklog-reps'),
        quicklogSaveBtn: document.getElementById('quicklog-save-btn'),
        quicklogStatus: document.getElementById('hud-quicklog-status'),
        activeStage: document.getElementById('hud-active-stage'),
        summaryStage: document.getElementById('hud-summary-stage'),
        exitBtn: document.getElementById('hud-exit-btn'),
        exitModal: document.getElementById('exit-modal'),
        exitCancel: document.getElementById('exit-cancel-btn'),
        exitConfirm: document.getElementById('exit-confirm-btn'),
    };

    function playBeep(freq = 660, ms = 110) {
        try {
            if (!state.audioCtx) {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                state.audioCtx = new AudioCtx();
            }
            if (state.audioCtx.state === 'suspended') {
                state.audioCtx.resume();
            }
            const osc = state.audioCtx.createOscillator();
            const gain = state.audioCtx.createGain();
            osc.type = 'sine';
            osc.frequency.value = freq;
            gain.gain.setValueAtTime(0.06, state.audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, state.audioCtx.currentTime + ms / 1000);
            osc.connect(gain);
            gain.connect(state.audioCtx.destination);
            osc.start();
            osc.stop(state.audioCtx.currentTime + ms / 1000);
        } catch {
            // audio optional
        }
    }

    function formatClock(sec) {
        const s = Math.max(0, Math.floor(sec));
        const m = Math.floor(s / 60);
        const r = s % 60;
        return `${String(m).padStart(2, '0')}:${String(r).padStart(2, '0')}`;
    }

    function buildExecutionPlan(exercises) {
        const plan = [];
        exercises.forEach((ex, exIdx) => {
            const totalSets = Math.max(1, Number(ex.sets || 1));
            const restSec = Math.max(10, Number(ex.rest_seconds || 20));
            const isTimed = Boolean(ex.duration_seconds);

            for (let setNum = 1; setNum <= totalSets; setNum++) {
                plan.push({
                    kind: 'exercise',
                    exercise: ex,
                    setNum,
                    totalSets,
                    isTimed,
                    duration: isTimed ? Number(ex.duration_seconds) : 0,
                    reps: ex.reps ? Number(ex.reps) : 12,
                });

                const isVeryLast = (exIdx === exercises.length - 1) && (setNum === totalSets);
                if (!isVeryLast) {
                    const nextLabel = setNum < totalSets
                        ? `${ex.exercise_name} (Set ${setNum + 1})`
                        : exercises[exIdx + 1].exercise_name;
                    plan.push({
                        kind: 'rest',
                        exercise: setNum < totalSets ? ex : exercises[exIdx + 1],
                        duration: restSec,
                        nextLabel,
                    });
                }
            }
        });
        return plan;
    }

    async function init() {
        await initUserContext();
        try {
            const prof = await apiFetch('../php/api/user/get_profile.php');
            if (prof.profile?.weight_kg) {
                state.userWeightKg = Number(prof.profile.weight_kg);
            }
        } catch {
            // fallback to 70kg
        }

        let exercises = [];
        if (planKey && sessionStorage.getItem(planKey)) {
            try {
                const stored = JSON.parse(sessionStorage.getItem(planKey));
                if (Array.isArray(stored)) {
                    exercises = stored;
                } else if (stored && Array.isArray(stored.exercises)) {
                    exercises = stored.exercises;
                    if (stored.title) state.workoutTitle = stored.title;
                }
            } catch {
                exercises = [];
            }
        }

        if (exercises.length === 0) {
            const type = urlParams.get('type') || 'beginner';
            const apiParams = new URLSearchParams(window.location.search);
            apiParams.set('type', type);
            try {
                const res = await apiFetch(`../php/api/workouts/generate_workout.php?${apiParams.toString()}`);
                exercises = res.workout || [];
                state.workoutTitle = type === 'custom'
                    ? `${urlParams.get('muscle') || 'Custom'} Workout`
                    : `${type.charAt(0).toUpperCase() + type.slice(1)} Workout`;
            } catch (err) {
                showToast(err.message || 'Could not load workout plan.', 'error');
                if (dom.exerciseName) dom.exerciseName.textContent = 'Plan Unavailable';
                return;
            }
        }

        state.steps = buildExecutionPlan(exercises);
        if (dom.workoutTitle) dom.workoutTitle.textContent = state.workoutTitle;
        loadStep(0);
    }

    function stopTimer() {
        if (state.timerId) {
            window.clearInterval(state.timerId);
            state.timerId = null;
        }
    }

    function updateTelemetryBar() {
        if (dom.kcalPill) dom.kcalPill.textContent = `${Math.round(state.totalCalories)} kcal`;
        if (dom.elapsedPill) dom.elapsedPill.textContent = formatClock(state.totalActiveSeconds);
        const pct = state.steps.length > 0 ? Math.round(((state.stepIndex + 1) / state.steps.length) * 100) : 0;
        if (dom.progressFill) dom.progressFill.style.width = `${pct}%`;
        if (dom.progressBar) dom.progressBar.setAttribute('aria-valuenow', String(pct));
    }

    function updateRing(fraction) {
        if (!dom.ringFill) return;
        const clamped = Math.max(0, Math.min(1, fraction));
        dom.ringFill.style.strokeDashoffset = String(RING_CIRCUMFERENCE * (1 - clamped));
    }

    function loadStep(index) {
        stopTimer();
        if (index < 0) index = 0;
        if (index >= state.steps.length) {
            finishWorkout();
            return;
        }

        state.stepIndex = index;
        state.isPaused = false;
        state.stepElapsedSeconds = 0;
        setBtnContent(dom.pauseBtn, 'bx-pause', 'Pause');

        const step = state.steps[index];
        const nextStep = state.steps[index + 1];

        if (dom.progressLabel) {
            dom.progressLabel.textContent = `Step ${index + 1} of ${state.steps.length}`;
        }
        if (dom.prevBtn) dom.prevBtn.disabled = index === 0;

        clearEl(dom.visualContainer);
        dom.visualContainer?.classList.toggle('is-paused', step.kind === 'rest');
        dom.visualContainer?.appendChild(renderExerciseSvg(step.exercise?.image_url, { alt: step.exercise?.exercise_name || 'Exercise' }));

        if (step.kind === 'rest') {
            state.stepDuration = step.duration;
            state.timeLeft = step.duration;
            if (dom.phasePill) dom.phasePill.textContent = 'Recovery Interval';
            if (dom.muscleBadge) dom.muscleBadge.textContent = 'Rest';
            if (dom.setBadge) dom.setBadge.textContent = 'Recover';
            if (dom.exerciseName) dom.exerciseName.textContent = 'Rest & Breathe';
            if (dom.exerciseDesc) dom.exerciseDesc.textContent = `Up next: ${step.nextLabel}`;
            if (dom.modeLabel) dom.modeLabel.textContent = 'Rest Timer';
            if (dom.upNext) dom.upNext.textContent = `Next: ${step.nextLabel}`;
            if (dom.add15Btn) dom.add15Btn.hidden = false;
            if (dom.quicklogWrap) dom.quicklogWrap.hidden = true;
            setBtnContent(dom.nextBtn, 'bx-skip-next', 'Skip Rest', true);
            if (dom.mainMetric) dom.mainMetric.textContent = formatClock(state.timeLeft);
            if (dom.subMetric) dom.subMetric.textContent = 'Seconds Left';
            updateRing(1);
        } else {
            const ex = step.exercise;
            if (dom.phasePill) dom.phasePill.textContent = ex.type || 'Training';
            if (dom.muscleBadge) dom.muscleBadge.textContent = ex.muscle_group || 'Full Body';
            if (dom.setBadge) dom.setBadge.textContent = `Set ${step.setNum} of ${step.totalSets}`;
            if (dom.exerciseName) dom.exerciseName.textContent = ex.exercise_name;
            if (dom.exerciseDesc) dom.exerciseDesc.textContent = ex.description || '';
            if (dom.upNext) {
                dom.upNext.textContent = nextStep ? `Next: ${nextStep.kind === 'rest' ? 'Rest' : nextStep.exercise.exercise_name}` : 'Final Step';
            }

            const showQuickLog = ex.type === 'Strength';
            if (dom.quicklogWrap) {
                dom.quicklogWrap.hidden = !showQuickLog;
                if (showQuickLog) {
                    const unit = getUserUnits();
                    if (dom.quicklogWeight) dom.quicklogWeight.placeholder = `Weight (${unit})`;
                    if (dom.quicklogReps) dom.quicklogReps.value = String(step.reps || 12);
                    if (dom.quicklogStatus) dom.quicklogStatus.textContent = '';
                }
            }

            if (step.isTimed) {
                state.stepDuration = step.duration;
                state.timeLeft = step.duration;
                if (dom.modeLabel) dom.modeLabel.textContent = 'Timed Drill';
                if (dom.add15Btn) dom.add15Btn.hidden = false;
                setBtnContent(dom.nextBtn, 'bx-skip-next', 'Skip', true);
                if (dom.mainMetric) dom.mainMetric.textContent = formatClock(state.timeLeft);
                if (dom.subMetric) dom.subMetric.textContent = 'Remaining';
                updateRing(1);
            } else {
                state.stepDuration = 0;
                state.timeLeft = 0;
                if (dom.modeLabel) dom.modeLabel.textContent = 'Rep Target';
                if (dom.add15Btn) dom.add15Btn.hidden = true;
                setBtnContent(dom.nextBtn, 'bx-check', 'Complete Set', true);
                if (dom.mainMetric) dom.mainMetric.textContent = `${step.reps} REPS`;
                if (dom.subMetric) dom.subMetric.textContent = `Active: 00:00`;
                updateRing(1);
            }
        }

        updateTelemetryBar();
        startTicker();
    }

    function startTicker() {
        stopTimer();
        state.timerId = window.setInterval(() => {
            if (state.isPaused || state.isFinished) return;
            const step = state.steps[state.stepIndex];
            if (!step) return;

            if (step.kind === 'rest') {
                state.timeLeft -= 1;
                if (state.timeLeft > 0 && state.timeLeft <= 3) playBeep(540, 80);
                if (dom.mainMetric) dom.mainMetric.textContent = formatClock(state.timeLeft);
                updateRing(state.stepDuration > 0 ? state.timeLeft / state.stepDuration : 0);
                if (state.timeLeft <= 0) {
                    playBeep(880, 180);
                    loadStep(state.stepIndex + 1);
                }
                return;
            }

            // Exercise step (both timed AND rep-based accumulate real active seconds + MET calories)
            const met = Number(step.exercise?.met_value || 4.0);
            state.totalActiveSeconds += 1;
            state.stepElapsedSeconds += 1;
            state.totalCalories += (met * state.userWeightKg * 3.5) / 12000;

            if (step.isTimed) {
                state.timeLeft -= 1;
                if (state.timeLeft > 0 && state.timeLeft <= 3) playBeep(540, 80);
                if (dom.mainMetric) dom.mainMetric.textContent = formatClock(state.timeLeft);
                updateRing(state.stepDuration > 0 ? state.timeLeft / state.stepDuration : 0);
                if (state.timeLeft <= 0) {
                    playBeep(880, 180);
                    loadStep(state.stepIndex + 1);
                }
            } else {
                if (dom.subMetric) dom.subMetric.textContent = `Active: ${formatClock(state.stepElapsedSeconds)}`;
            }

            updateTelemetryBar();
        }, 1000);
    }

    async function finishWorkout() {
        if (state.isFinished) return;
        state.isFinished = true;
        stopTimer();
        playBeep(960, 240);

        if (dom.activeStage) dom.activeStage.hidden = true;
        if (dom.summaryStage) dom.summaryStage.hidden = false;
        if (dom.exitBtn) dom.exitBtn.hidden = true;

        const durationToSave = Math.max(10, state.totalActiveSeconds);
        const caloriesToSave = Number(Math.max(1, state.totalCalories).toFixed(1));

        document.getElementById('summary-duration').textContent = formatClock(durationToSave);
        document.getElementById('summary-calories').textContent = `${Math.round(caloriesToSave)} kcal`;

        try {
            const res = await apiFetch('../php/api/workouts/save_workout.php', {
                method: 'POST',
                body: JSON.stringify({
                    name: state.workoutTitle,
                    duration: durationToSave,
                    calories: caloriesToSave,
                    local_date: formatLocalDateKey(),
                    local_hour: new Date().getHours(),
                    overload_entries: state.overloadEntries,
                }),
            });

            if (planKey) sessionStorage.removeItem(planKey);
            document.getElementById('summary-streak').textContent = `Streak: ${res.streak_current || 1} day(s)`;
            document.getElementById('summary-total').textContent = String(res.total_workouts || 1);
            document.getElementById('summary-sub').textContent = state.overloadEntries.length > 0
                ? `Session saved along with ${state.overloadEntries.length} overload log(s)!`
                : 'Session saved to your training log.';
            showToast('Workout saved!', 'success');
        } catch (err) {
            document.getElementById('summary-sub').textContent = err.message || 'Could not save workout.';
            showToast(err.message || 'Failed to save workout', 'error');
        }
    }

    dom.prevBtn?.addEventListener('click', () => {
        if (!state.isFinished) loadStep(state.stepIndex - 1);
    });

    dom.nextBtn?.addEventListener('click', () => {
        if (!state.isFinished) loadStep(state.stepIndex + 1);
    });

    dom.pauseBtn?.addEventListener('click', () => {
        if (state.isFinished) return;
        state.isPaused = !state.isPaused;
        const step = state.steps[state.stepIndex];
        dom.visualContainer?.classList.toggle('is-paused', state.isPaused || step?.kind === 'rest');
        setBtnContent(dom.pauseBtn, state.isPaused ? 'bx-play' : 'bx-pause', state.isPaused ? 'Resume' : 'Pause');
    });

    dom.add15Btn?.addEventListener('click', () => {
        if (state.isFinished) return;
        state.timeLeft += 15;
        state.stepDuration = Math.max(state.stepDuration, state.timeLeft);
        if (dom.mainMetric) dom.mainMetric.textContent = formatClock(state.timeLeft);
    });

    dom.quicklogSaveBtn?.addEventListener('click', () => {
        const step = state.steps[state.stepIndex];
        if (!step || step.kind !== 'exercise') return;
        const unit = getUserUnits();
        const rawW = parseFloat(dom.quicklogWeight?.value || '');
        const reps = parseInt(dom.quicklogReps?.value || '', 10);
        if (!Number.isFinite(rawW) || rawW <= 0 || !Number.isInteger(reps) || reps <= 0) {
            showToast('Enter a valid weight and rep count to log.', 'error');
            return;
        }
        const weightKg = toKg(rawW, unit);
        state.overloadEntries.push({
            exercise_id: step.exercise.id,
            exercise_name: step.exercise.exercise_name,
            weight_kg: weightKg,
            reps,
        });
        if (dom.quicklogStatus) {
            dom.quicklogStatus.textContent = `Queued: ${rawW} ${unit} × ${reps}`;
        }
        showToast('Set queued for progressive overload log.', 'success');
    });

    // Exit Modal
    function setModalOpen(open) {
        if (!dom.exitModal) return;
        dom.exitModal.hidden = !open;
        dom.exitModal.classList.toggle('is-open', open);
    }

    dom.exitBtn?.addEventListener('click', () => {
        state.isPaused = true;
        setModalOpen(true);
    });
    dom.exitCancel?.addEventListener('click', () => {
        setModalOpen(false);
        state.isPaused = false;
    });
    dom.exitConfirm?.addEventListener('click', () => {
        stopTimer();
        window.location.href = 'home.php';
    });

    document.addEventListener('keydown', (e) => {
        if (state.isFinished) return;
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName || '')) return;
        if (e.code === 'Space') {
            e.preventDefault();
            dom.pauseBtn?.click();
        } else if (e.code === 'ArrowRight') {
            loadStep(state.stepIndex + 1);
        } else if (e.code === 'ArrowLeft') {
            loadStep(state.stepIndex - 1);
        }
    });

    init();
});
