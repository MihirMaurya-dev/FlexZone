import { apiFetch, getAppBase } from './api.js';
import { el, clearEl } from './dom.js';

const KG_TO_LBS = 2.20462;

let cachedUser = null;
let cachedSettings = { units: 'kg', theme: 'dark', reminder_days: 3 };

try {
    const savedUnits = localStorage.getItem('fz_units');
    if (savedUnits === 'lbs' || savedUnits === 'kg') {
        cachedSettings.units = savedUnits;
    }
} catch {
    // ignore storage access issues
}

export async function initUserContext() {
    const base = getAppBase();
    try {
        const data = await apiFetch(`${base}php/api/user/get_user.php`, { redirectOn401: false });
        if (data && data.status === 'success') {
            cachedUser = data;
            if (data.settings && typeof data.settings === 'object') {
                cachedSettings = { ...cachedSettings, ...data.settings };
                setUserUnits(cachedSettings.units === 'lbs' ? 'lbs' : 'kg');
            }
            const nameEl = document.getElementById('sidebar-username');
            const avatarEl = document.getElementById('sidebar-avatar');
            if (nameEl && data.username) nameEl.textContent = data.username;
            if (avatarEl && data.avatar) {
                avatarEl.src = `${base}assets/${encodeURIComponent(data.avatar)}`;
            }
            return data;
        }
    } catch {
        // Not logged in or transient error; handled by page scripts
    }
    return null;
}

export function getCachedUser() {
    return cachedUser;
}

export function getUserUnits() {
    return cachedSettings.units === 'lbs' ? 'lbs' : 'kg';
}

export function setUserUnits(unit) {
    const clean = unit === 'lbs' ? 'lbs' : 'kg';
    cachedSettings.units = clean;
    try {
        localStorage.setItem('fz_units', clean);
    } catch {
        // ignore
    }
}

export function convertWeightValue(kgVal, targetUnit = getUserUnits(), decimals = 1) {
    const num = Number(kgVal);
    if (!Number.isFinite(num)) return 0;
    const converted = targetUnit === 'lbs' ? num * KG_TO_LBS : num;
    return Number(converted.toFixed(decimals));
}

export function formatWeight(kgVal, decimals = 1) {
    const unit = getUserUnits();
    return `${convertWeightValue(kgVal, unit, decimals).toFixed(decimals)} ${unit}`;
}

export function toKg(displayVal, sourceUnit = getUserUnits()) {
    const num = Number(displayVal);
    if (!Number.isFinite(num)) return 0;
    return sourceUnit === 'lbs' ? Number((num / KG_TO_LBS).toFixed(2)) : Number(num.toFixed(2));
}

export function getScopedKey(userId, key) {
    const uid = userId || (cachedUser && cachedUser.userid) || 'anon';
    return `fz:u${uid}:${key}`;
}

export function readScopedJson(userId, key, fallback = null) {
    try {
        const raw = localStorage.getItem(getScopedKey(userId, key));
        return raw ? JSON.parse(raw) : fallback;
    } catch {
        return fallback;
    }
}

export function writeScopedJson(userId, key, value) {
    try {
        localStorage.setItem(getScopedKey(userId, key), JSON.stringify(value));
    } catch {
        // ignore
    }
}

export function formatLocalDateKey(dateObj = new Date()) {
    const d = dateObj instanceof Date ? dateObj : parseDateSafe(dateObj);
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
}

export function parseDateSafe(input) {
    if (input instanceof Date) return input;
    if (typeof input === 'string') {
        const ymdMatch = /^(\d{4})-(\d{2})-(\d{2})$/.exec(input.trim());
        if (ymdMatch) {
            return new Date(Number(ymdMatch[1]), Number(ymdMatch[2]) - 1, Number(ymdMatch[3]));
        }
        if (/^\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}/.test(input.trim())) {
            return new Date(input.trim().replace(' ', 'T') + 'Z');
        }
    }
    const parsed = new Date(input);
    return Number.isNaN(parsed.getTime()) ? new Date() : parsed;
}

export function calculateBmi(weightKg, heightCm) {
    const w = Number(weightKg);
    const h = Number(heightCm) / 100;
    if (!Number.isFinite(w) || !Number.isFinite(h) || w <= 0 || h <= 0) {
        return { bmi: null, category: '--' };
    }
    const bmi = Number((w / (h * h)).toFixed(1));
    let category = 'Obese';
    if (bmi < 18.5) category = 'Underweight';
    else if (bmi < 25) category = 'Normal';
    else if (bmi < 30) category = 'Overweight';
    return { bmi, category };
}

export function calculateTdee({ weightKg, heightCm, dob, gender, activityLevel }) {
    const w = Number(weightKg);
    const h = Number(heightCm);
    if (!Number.isFinite(w) || !Number.isFinite(h) || w <= 0 || h <= 0 || !dob) {
        return null;
    }
    const birthYear = parseInt(String(dob).slice(0, 4), 10);
    const currentYear = new Date().getFullYear();
    const age = Number.isFinite(birthYear) ? Math.max(13, Math.min(110, currentYear - birthYear)) : 25;

    let bmr = (10 * w) + (6.25 * h) - (5 * age);
    bmr += (String(gender).toLowerCase() === 'female') ? -161 : 5;

    const multipliers = {
        sedentary: 1.2,
        light: 1.375,
        moderate: 1.55,
        active: 1.725,
        'very active': 1.725,
        extra_active: 1.9,
    };
    const factor = multipliers[String(activityLevel || 'moderate').toLowerCase()] ?? 1.55;
    return Math.round(bmr * factor);
}

export function renderHeatmap(container, activityMap = {}, options = {}) {
    if (!container) return;
    clearEl(container);

    const days = options.days || 180;
    const interactive = typeof options.onDayClick === 'function';
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const grid = el('div', { className: 'heatmap-grid', role: 'grid', 'aria-label': 'Workout activity heatmap' });

    for (let i = days - 1; i >= 0; i--) {
        const d = new Date(today);
        d.setDate(today.getDate() - i);
        const key = formatLocalDateKey(d);
        const entry = activityMap[key];
        const count = typeof entry === 'number' ? entry : (entry && typeof entry.count === 'number' ? entry.count : 0);

        let level = 0;
        if (count >= 4) level = 4;
        else if (count === 3) level = 3;
        else if (count === 2) level = 2;
        else if (count === 1) level = 1;

        const label = `${key}: ${count} workout${count === 1 ? '' : 's'}`;

        if (interactive) {
            const btn = el('button', {
                type: 'button',
                className: 'heatmap-cell',
                title: label,
                'aria-label': label,
                dataset: { level: String(level), date: key, count: String(count) },
                onClick: () => options.onDayClick(key, count),
            });
            grid.appendChild(btn);
        } else {
            const cell = el('div', {
                className: 'heatmap-cell',
                title: label,
                'aria-label': label,
                dataset: { level: String(level), date: key },
            });
            grid.appendChild(cell);
        }
    }

    container.appendChild(grid);
}

export const EQUIPMENT_CATALOG = [
    { id: 'dumbbells', label: 'Dumbbells', icon: 'bx-dumbbell' },
    { id: 'barbell', label: 'Barbell', icon: 'bx-minus' },
    { id: 'kettlebell', label: 'Kettlebell', icon: 'bx-bowling-ball' },
    { id: 'bench', label: 'Weight Bench', icon: 'bx-dock-bottom' },
    { id: 'pullup_bar', label: 'Pull-up Bar', icon: 'bx-up-arrow-alt' },
    { id: 'resistance_band', label: 'Resistance Bands', icon: 'bx-infinite' },
    { id: 'treadmill', label: 'Treadmill', icon: 'bx-run' },
    { id: 'bike', label: 'Stationary Bike', icon: 'bx-cycling' },
];
