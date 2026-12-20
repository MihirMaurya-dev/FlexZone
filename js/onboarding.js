import { apiFetch } from './core/api.js';
import { showToast, clearEl } from './core/dom.js';
import { calculateBmi, setUserUnits, toKg } from './core/state.js';

const TICK_PX = 12;

function createRulerController({ trackId, displayId, inputId, min, max, initial, step = 1 }) {
    const track = document.getElementById(trackId);
    const display = document.getElementById(displayId);
    const input = document.getElementById(inputId);
    if (!track || !display || !input) return null;

    let currentVal = initial;

    function buildTicks(newMin, newMax) {
        min = newMin;
        max = newMax;
        track.setAttribute('aria-valuemin', String(min));
        track.setAttribute('aria-valuemax', String(max));
        input.min = String(min);
        input.max = String(max);
        clearEl(track);

        const ticks = document.createElement('div');
        ticks.className = 'ruler-ticks';

        for (let v = min; v <= max; v += step) {
            const tick = document.createElement('div');
            const isMajor = (v % (step * 5) === 0);
            tick.className = isMajor ? 'ruler-tick major' : 'ruler-tick';
            if (isMajor) {
                const lbl = document.createElement('span');
                lbl.className = 'ruler-tick-lbl';
                lbl.textContent = String(v);
                tick.appendChild(lbl);
            }
            ticks.appendChild(tick);
        }
        track.appendChild(ticks);
    }

    function setValue(val, syncScroll = true) {
        const clamped = Math.max(min, Math.min(max, Math.round(val / step) * step));
        currentVal = clamped;
        display.textContent = String(clamped);
        input.value = String(clamped);
        track.setAttribute('aria-valuenow', String(clamped));
        if (syncScroll) {
            track.scrollLeft = ((clamped - min) / step) * TICK_PX;
        }
        track.dispatchEvent(new CustomEvent('fz:rulerchange', { detail: { value: clamped } }));
    }

    let scrollTimer = null;
    track.addEventListener('scroll', () => {
        if (track.offsetParent === null) return;
        const idx = Math.round(track.scrollLeft / TICK_PX);
        const val = Math.max(min, Math.min(max, min + idx * step));
        currentVal = val;
        display.textContent = String(val);
        input.value = String(val);
        track.setAttribute('aria-valuenow', String(val));
        track.dispatchEvent(new CustomEvent('fz:rulerchange', { detail: { value: val } }));

        window.clearTimeout(scrollTimer);
        scrollTimer = window.setTimeout(() => {
            track.scrollTo({ left: ((val - min) / step) * TICK_PX, behavior: 'smooth' });
        }, 90);
    });

    track.addEventListener('wheel', (e) => {
        if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
            e.preventDefault();
            track.scrollLeft += e.deltaY;
        }
    }, { passive: false });

    track.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight' || e.key === 'ArrowUp') {
            e.preventDefault();
            setValue(currentVal + step);
        } else if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') {
            e.preventDefault();
            setValue(currentVal - step);
        }
    });

    input.addEventListener('change', () => {
        const parsed = Number(input.value);
        if (Number.isFinite(parsed)) {
            setValue(parsed);
        }
    });

    buildTicks(min, max);
    setValue(initial, true);

    return {
        syncScroll: () => setValue(currentVal, true),
        reconfigure: (newMin, newMax, newVal) => {
            buildTicks(newMin, newMax);
            setValue(newVal, true);
        },
        getValue: () => currentVal,
    };
}

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('onboarding-form');
    if (!form) return;

    const progressBar = document.getElementById('onboarding-progress');
    const progressFill = document.getElementById('progress-fill');
    const stepLabel = document.getElementById('step-label');
    const stepPct = document.getElementById('step-pct');
    const bmiLive = document.getElementById('bmi-live');

    let currentStep = 1;
    let activeUnit = 'kg';

    const ageCtrl = createRulerController({ trackId: 'age-ruler', displayId: 'age-display', inputId: 'age-input', min: 14, max: 100, initial: 25 });
    const heightCtrl = createRulerController({ trackId: 'height-ruler', displayId: 'height-display', inputId: 'height-input', min: 120, max: 250, initial: 175 });
    const weightCtrl = createRulerController({ trackId: 'weight-ruler', displayId: 'weight-display', inputId: 'weight-input', min: 30, max: 200, initial: 70 });

    function updateLiveBmi() {
        const h = Number(document.getElementById('height-input')?.value || 175);
        const wRaw = Number(document.getElementById('weight-input')?.value || 70);
        const wKg = activeUnit === 'lbs' ? toKg(wRaw, 'lbs') : wRaw;
        const { bmi, category } = calculateBmi(wKg, h);
        if (bmiLive) {
            bmiLive.textContent = bmi ? `${bmi} • ${category}` : '--';
        }
    }

    document.getElementById('height-ruler')?.addEventListener('fz:rulerchange', updateLiveBmi);
    document.getElementById('weight-ruler')?.addEventListener('fz:rulerchange', updateLiveBmi);
    document.getElementById('height-input')?.addEventListener('input', updateLiveBmi);
    document.getElementById('weight-input')?.addEventListener('input', updateLiveBmi);

    form.querySelectorAll('input[name="unit"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            const nextUnit = radio.value === 'lbs' ? 'lbs' : 'kg';
            if (nextUnit === activeUnit) return;
            const currentVal = Number(document.getElementById('weight-input')?.value || 70);
            const lbl = document.getElementById('onboarding-weight-label');
            const unitTxt = document.getElementById('onboarding-weight-unit');

            if (nextUnit === 'lbs') {
                const lbsVal = Math.round(currentVal * 2.20462);
                activeUnit = 'lbs';
                if (lbl) lbl.textContent = 'Weight (lbs)';
                if (unitTxt) unitTxt.textContent = 'lbs';
                weightCtrl?.reconfigure(66, 440, lbsVal);
            } else {
                const kgVal = Math.round(currentVal / 2.20462);
                activeUnit = 'kg';
                if (lbl) lbl.textContent = 'Weight (kg)';
                if (unitTxt) unitTxt.textContent = 'kg';
                weightCtrl?.reconfigure(30, 200, kgVal);
            }
            updateLiveBmi();
        });
    });

    function showStep(stepNum) {
        currentStep = Math.max(1, Math.min(4, stepNum));
        document.querySelectorAll('.onboarding-step').forEach((sec) => {
            const isTarget = Number(sec.getAttribute('data-step')) === currentStep;
            sec.hidden = !isTarget;
        });

        const pct = currentStep * 25;
        if (progressFill) progressFill.style.width = `${pct}%`;
        if (progressBar) progressBar.setAttribute('aria-valuenow', String(currentStep));
        if (stepLabel) stepLabel.textContent = `Step ${currentStep} of 4`;
        if (stepPct) stepPct.textContent = `${pct}%`;

        // Sync scrollLeft AFTER the step is visible so hidden display:none doesn't clamp scrollLeft to 0
        requestAnimationFrame(() => {
            if (currentStep === 1) ageCtrl?.syncScroll();
            if (currentStep === 2) {
                heightCtrl?.syncScroll();
                weightCtrl?.syncScroll();
                updateLiveBmi();
            }
        });
    }

    function validateStep(stepNum) {
        if (stepNum === 1) {
            const age = Number(document.getElementById('age-input')?.value || 0);
            const gender = form.querySelector('input[name="gender"]:checked');
            if (!Number.isInteger(age) || age < 14 || age > 100) {
                showToast('Please enter an age between 14 and 100.', 'error');
                return false;
            }
            if (!gender) {
                showToast('Please select a gender option.', 'error');
                return false;
            }
        }
        if (stepNum === 2) {
            const h = Number(document.getElementById('height-input')?.value || 0);
            const wRaw = Number(document.getElementById('weight-input')?.value || 0);
            const wKg = activeUnit === 'lbs' ? toKg(wRaw, 'lbs') : wRaw;
            if (h < 120 || h > 250) {
                showToast('Height must be between 120 and 250 cm.', 'error');
                return false;
            }
            if (wKg < 30 || wKg > 250) {
                showToast('Please enter a valid weight.', 'error');
                return false;
            }
        }
        if (stepNum === 3 && !form.querySelector('input[name="goal"]:checked')) {
            showToast('Please select your primary training goal.', 'error');
            return false;
        }
        if (stepNum === 4 && !form.querySelector('input[name="activity"]:checked')) {
            showToast('Please select your weekly activity level.', 'error');
            return false;
        }
        return true;
    }

    form.querySelectorAll('[data-next]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (validateStep(currentStep)) {
                showStep(Number(btn.getAttribute('data-next')));
            }
        });
    });

    form.querySelectorAll('[data-prev]').forEach((btn) => {
        btn.addEventListener('click', () => {
            showStep(Number(btn.getAttribute('data-prev')));
        });
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!validateStep(4)) return;

        const finishBtn = document.getElementById('finish-onboarding-btn');
        if (finishBtn) finishBtn.disabled = true;

        const payload = {
            age: Number(document.getElementById('age-input')?.value || 25),
            gender: form.querySelector('input[name="gender"]:checked')?.value || 'other',
            unit: activeUnit,
            height_cm: Number(document.getElementById('height-input')?.value || 175),
            weight_kg: Number(document.getElementById('weight-input')?.value || 70),
            goal: form.querySelector('input[name="goal"]:checked')?.value || 'stay_fit',
            activity: form.querySelector('input[name="activity"]:checked')?.value || 'moderate',
        };

        try {
            await apiFetch('../php/api/user/update_profile.php', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            setUserUnits(activeUnit);
            showToast('Profile calibrated! Welcome to FlexZone.', 'success');
            window.location.href = 'home.php';
        } catch (err) {
            showToast(err.message || 'Failed to save onboarding details.', 'error');
            if (finishBtn) finishBtn.disabled = false;
        }
    });
});
