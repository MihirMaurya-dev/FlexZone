import { apiFetch } from './core/api.js';
import { el, clearEl, showToast } from './core/dom.js';
import { initUserContext } from './core/state.js';

let activeTimeframe = 'week';

function formatActiveDuration(seconds) {
    const totalSecs = Math.max(0, Number(seconds || 0));
    const totalMins = Math.floor(totalSecs / 60);
    const hours = Math.floor(totalMins / 60);
    const mins = totalMins % 60;
    if (hours > 0) return `${hours}h ${mins}m`;
    if (totalMins > 0) return `${totalMins}m`;
    return `${totalSecs}s`;
}

function getAvatarUrl(avatarFilename) {
    const safe = avatarFilename ? encodeURIComponent(avatarFilename) : 'default_avatar.png';
    return `../assets/${safe}`;
}

function renderBanner(data) {
    const headline = document.getElementById('user-rank-headline');
    const actionWrap = document.getElementById('user-rank-action');
    if (!headline || !actionWrap) return;
    clearEl(actionWrap);

    if (data && data.user_hidden) {
        headline.textContent = 'Leaderboard visibility is paused';
        actionWrap.appendChild(
            el(
                'a',
                { href: 'profile.php#settings-section', className: 'btn btn-secondary btn-sm' },
                'Enable in Privacy Settings'
            )
        );
        return;
    }

    if (data && typeof data.user_rank === 'number') {
        const entry = (data.leaderboard || []).find((r) => r.is_current_user);
        const detail = entry ? ` — ${formatActiveDuration(entry.total_duration)} across ${entry.total_workouts} sessions` : '';
        headline.textContent = `Rank #${data.user_rank}${detail}`;
        return;
    }

    headline.textContent = 'Unranked in this window — log a workout to enter!';
    actionWrap.appendChild(el('a', { href: 'home.php', className: 'btn btn-primary btn-sm' }, 'Start Workout'));
}

function renderPodium(rows) {
    const podium = document.getElementById('leaderboard-podium');
    if (!podium) return;
    clearEl(podium);

    const topThree = (rows || []).slice(0, 3);
    if (topThree.length === 0) return;

    // Order visually as [#2, #1, #3] when all 3 exist so Rank 1 sits centered
    const displayOrder = topThree.length === 3 ? [topThree[1], topThree[0], topThree[2]] : topThree;

    displayOrder.forEach((athlete) => {
        const isFirst = Number(athlete.rank) === 1;
        const avatarImg = el('img', {
            src: getAvatarUrl(athlete.avatar),
            alt: `${athlete.username} avatar`,
            className: 'podium-avatar',
        });
        avatarImg.addEventListener('error', () => {
            avatarImg.src = '../assets/default_avatar.png';
        });

        const card = el(
            'article',
            { className: `podium-card${isFirst ? ' rank-1' : ''}` },
            el('span', { className: `pill${isFirst ? ' pill-accent' : ''}` }, `#${athlete.rank}`),
            avatarImg,
            el('h3', { style: 'font-size:1.05rem;font-weight:700;' }, athlete.username),
            el('div', { className: 'kpi-value', style: 'font-size:1.65rem;' }, formatActiveDuration(athlete.total_duration)),
            el(
                'div',
                { className: 'muted', style: 'font-size:0.82rem;' },
                `${athlete.total_workouts} sessions • ${Math.round(athlete.total_calories || 0).toLocaleString()} kcal`
            )
        );
        podium.appendChild(card);
    });
}

function renderTable(rows) {
    const tbody = document.getElementById('leaderboard-tbody');
    const emptyEl = document.getElementById('leaderboard-empty');
    const countPill = document.getElementById('leaderboard-count-pill');
    if (!tbody) return;
    clearEl(tbody);

    const list = rows || [];
    if (countPill) {
        countPill.textContent = `${list.length} athlete${list.length === 1 ? '' : 's'}`;
    }

    if (list.length === 0) {
        if (emptyEl) emptyEl.hidden = false;
        return;
    }

    if (emptyEl) emptyEl.hidden = true;

    list.forEach((row) => {
        const avatarImg = el('img', {
            src: getAvatarUrl(row.avatar),
            alt: '',
            style: 'width:32px;height:32px;border-radius:50%;object-fit:cover;border:1px solid var(--border-strong);',
        });
        avatarImg.addEventListener('error', () => {
            avatarImg.src = '../assets/default_avatar.png';
        });

        const athleteCell = el(
            'div',
            { style: 'display:flex;align-items:center;gap:10px;' },
            avatarImg,
            el('span', { style: 'font-weight:600;' }, row.username),
            row.is_current_user ? el('span', { className: 'pill pill-accent' }, 'You') : null
        );

        const tr = el(
            'tr',
            row.is_current_user ? { style: 'background:rgba(var(--accent-rgb), 0.08);' } : null,
            el('td', { dataset: { label: 'Rank' }, className: 'mono-num' }, `#${row.rank}`),
            el('td', { dataset: { label: 'Athlete' } }, athleteCell),
            el('td', { dataset: { label: 'Active Time' }, className: 'mono-num' }, formatActiveDuration(row.total_duration)),
            el('td', { dataset: { label: 'Sessions' }, className: 'mono-num' }, String(row.total_workouts)),
            el('td', { dataset: { label: 'Calories' }, className: 'mono-num' }, `${Math.round(row.total_calories || 0).toLocaleString()} kcal`)
        );
        tbody.appendChild(tr);
    });
}

async function loadLeaderboard() {
    try {
        const res = await apiFetch(`../php/api/get_leaderboard.php?timeframe=${encodeURIComponent(activeTimeframe)}&limit=50`);
        renderBanner(res);
        renderPodium((res && res.leaderboard) || []);
        renderTable((res && res.leaderboard) || []);
    } catch (err) {
        showToast(err.message || 'Unable to load leaderboard.', 'error');
    }
}

document.addEventListener('DOMContentLoaded', async () => {
    await initUserContext();

    const group = document.getElementById('leaderboard-timeframe');
    if (group) {
        group.addEventListener('click', (e) => {
            const btn = e.target.closest('button.seg-btn');
            if (!btn) return;
            group.querySelectorAll('.seg-btn').forEach((n) => n.classList.remove('active'));
            btn.classList.add('active');
            activeTimeframe = btn.dataset.timeframe || 'week';
            loadLeaderboard();
        });
    }

    await loadLeaderboard();
});
