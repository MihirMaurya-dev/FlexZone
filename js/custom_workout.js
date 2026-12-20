import { apiFetch } from './core/api.js';
import { el, showToast, clearEl } from './core/dom.js';
import { EQUIPMENT_CATALOG } from './core/state.js';

document.addEventListener('DOMContentLoaded', async () => {
    const form = document.getElementById('custom-workout-form');
    const equipGrid = document.getElementById('builder-equip-grid');
    const clearBtn = document.getElementById('clear-equip-btn');
    if (!form || !equipGrid) return;

    let savedGarage = [];
    try {
        const res = await apiFetch('../php/api/user/get_profile.php');
        if (Array.isArray(res.profile?.garage)) {
            savedGarage = res.profile.garage;
        }
    } catch {
        // fallback to none pre-checked
    }

    clearEl(equipGrid);
    EQUIPMENT_CATALOG.forEach((item) => {
        const checked = savedGarage.includes(item.id);
        const chip = el(
            'label',
            { className: 'equip-chip' },
            el('input', { type: 'checkbox', name: 'equipment', value: item.id, checked }),
            el(
                'span',
                { className: 'equip-chip-face' },
                el('i', { className: `bx ${item.icon}`, 'aria-hidden': 'true' }),
                el('span', { text: item.label })
            )
        );
        equipGrid.appendChild(chip);
    });

    form.querySelectorAll('input[name="difficulty"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            form.querySelectorAll('[data-diff-pill]').forEach((pill) => {
                pill.classList.toggle('active', pill.getAttribute('data-diff-pill') === radio.value);
            });
        });
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            equipGrid.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
                cb.checked = false;
            });
        });
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const duration = parseInt(document.getElementById('duration-input')?.value || '', 10);
        if (!Number.isInteger(duration) || duration < 5 || duration > 120) {
            showToast('Please enter a valid duration between 5 and 120 minutes.', 'error');
            return;
        }

        const muscle = document.getElementById('muscle-group')?.value || 'Full Body';
        const category = document.getElementById('category-select')?.value || '';
        const difficulty = form.querySelector('input[name="difficulty"]:checked')?.value || 'intermediate';
        const selectedEquip = Array.from(equipGrid.querySelectorAll('input[name="equipment"]:checked')).map((cb) => cb.value);

        const params = new URLSearchParams();
        params.set('type', 'custom');
        params.set('duration', String(duration));
        params.set('muscle', muscle);
        params.set('difficulty', difficulty);
        if (category) params.set('category', category);
        params.set('equipment', selectedEquip.length > 0 ? selectedEquip.join(',') : 'none');

        window.location.href = `workout_preview.php?${params.toString()}`;
    });
});
