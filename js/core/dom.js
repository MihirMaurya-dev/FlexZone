export function clearEl(node) {
    if (!node) return;
    while (node.firstChild) {
        node.removeChild(node.firstChild);
    }
}

export function el(tag, attrs = {}, ...children) {
    const node = document.createElement(tag);
    if (attrs && typeof attrs === 'object') {
        for (const [key, val] of Object.entries(attrs)) {
            if (val === null || val === undefined || val === false) continue;
            if (key === 'className' || key === 'class') {
                node.className = String(val);
            } else if (key === 'dataset' && typeof val === 'object') {
                for (const [dk, dv] of Object.entries(val)) {
                    if (dv !== null && dv !== undefined) {
                        node.dataset[dk] = String(dv);
                    }
                }
            } else if (key.startsWith('on') && typeof val === 'function') {
                node.addEventListener(key.slice(2).toLowerCase(), val);
            } else if (key === 'text') {
                node.textContent = String(val);
            } else if (val === true) {
                node.setAttribute(key, '');
            } else {
                node.setAttribute(key, String(val));
            }
        }
    }
    for (const child of children.flat()) {
        if (child === null || child === undefined || child === false) continue;
        if (child instanceof Node) {
            node.appendChild(child);
        } else {
            node.appendChild(document.createTextNode(String(child)));
        }
    }
    return node;
}

export function showToast(message, type = 'info', duration = 3500) {
    const stack = document.getElementById('toast-stack');
    if (!stack) return;

    const iconClass = type === 'success'
        ? 'bx-check-circle'
        : type === 'error'
            ? 'bx-error-circle'
            : 'bx-info-circle';

    const toast = el(
        'div',
        { className: `toast toast-${type}`, role: 'status' },
        el('i', { className: `bx ${iconClass}`, 'aria-hidden': 'true' }),
        el('span', { text: message })
    );

    stack.appendChild(toast);
    window.setTimeout(() => {
        toast.remove();
    }, duration);
}

/**
 * Upgrade every `.select-wrap > select.form-select` with a styled accessible
 * custom dropdown menu while keeping native `.value` and `change` listeners synced.
 */
export function initCustomSelects(root = document) {
    const wraps = root.querySelectorAll('.select-wrap');
    if (wraps.length === 0) return;

    const nativeValueDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
    const nativeIdxDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'selectedIndex');

    const closeAll = (exceptWrap = null) => {
        document.querySelectorAll('.select-wrap.open').forEach((w) => {
            if (w === exceptWrap) return;
            w.classList.remove('open', 'drop-up');
            const trig = w.querySelector('.fz-select-trigger');
            const menu = w.querySelector('.fz-select-menu');
            if (trig) trig.setAttribute('aria-expanded', 'false');
            if (menu) menu.hidden = true;
        });
    };

    if (!window.__fzSelectDocBound) {
        window.__fzSelectDocBound = true;
        document.addEventListener('click', (e) => {
            const inside = e.target instanceof Element ? e.target.closest('.select-wrap.has-fz-select') : null;
            if (!inside) closeAll();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const openTrig = document.querySelector('.select-wrap.open .fz-select-trigger');
                closeAll();
                if (openTrig instanceof HTMLElement) openTrig.focus();
            }
        });
    }

    wraps.forEach((wrap) => {
        const selectEl = wrap.querySelector('select.form-select');
        if (!selectEl || selectEl.dataset.fzSelectInit === '1') return;
        selectEl.dataset.fzSelectInit = '1';

        wrap.classList.add('has-fz-select');
        selectEl.classList.add('fz-native-select');
        selectEl.tabIndex = -1;
        selectEl.setAttribute('aria-hidden', 'true');

        const labelSpan = el('span', { className: 'fz-select-label' });
        const caret = el('i', { className: 'bx bx-chevron-down fz-select-caret', 'aria-hidden': 'true' });
        const trigger = el(
            'button',
            {
                type: 'button',
                className: 'fz-select-trigger',
                'aria-haspopup': 'listbox',
                'aria-expanded': 'false',
            },
            labelSpan,
            caret
        );
        const menu = el('div', { className: 'fz-select-menu', role: 'listbox', hidden: true });

        wrap.append(trigger, menu);

        let lastOptionSig = '';

        const syncSelectionOnly = () => {
            const opts = Array.from(selectEl.options);
            const activeOpt = opts[selectEl.selectedIndex] || opts[0];
            labelSpan.textContent = activeOpt ? activeOpt.textContent.trim() : 'Select...';
            trigger.disabled = Boolean(selectEl.disabled) || opts.length === 0;

            const currentVal = selectEl.value;
            menu.querySelectorAll('.fz-select-option').forEach((optBtn) => {
                const isSelected = optBtn.dataset.value === currentVal;
                optBtn.classList.toggle('is-selected', isSelected);
                optBtn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            });
        };

        const rebuildOptions = () => {
            const opts = Array.from(selectEl.options);
            const sig = opts.map((o) => `${o.value}::${o.textContent}::${o.disabled}`).join('|');
            if (sig === lastOptionSig) {
                syncSelectionOnly();
                return;
            }
            lastOptionSig = sig;
            clearEl(menu);

            opts.forEach((opt) => {
                const btn = el(
                    'button',
                    {
                        type: 'button',
                        className: 'fz-select-option',
                        role: 'option',
                        dataset: { value: opt.value },
                        disabled: opt.disabled,
                        'aria-selected': 'false',
                    },
                    el('span', { className: 'fz-select-option-text', text: opt.textContent.trim() }),
                    el('i', { className: 'bx bx-check fz-select-check', 'aria-hidden': 'true' })
                );

                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    if (opt.disabled) return;
                    const changed = selectEl.value !== opt.value;
                    nativeValueDesc.set.call(selectEl, opt.value);
                    syncSelectionOnly();
                    closeAll();
                    trigger.focus();
                    if (changed) {
                        selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });

                menu.appendChild(btn);
            });

            syncSelectionOnly();
        };

        const openMenu = () => {
            if (trigger.disabled) return;
            closeAll(wrap);
            const rect = wrap.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom;
            const dropUp = spaceBelow < 220 && rect.top > spaceBelow;
            wrap.classList.toggle('drop-up', dropUp);
            wrap.classList.add('open');
            trigger.setAttribute('aria-expanded', 'true');
            menu.hidden = false;
            const selectedBtn = menu.querySelector('.fz-select-option.is-selected') || menu.querySelector('.fz-select-option:not(:disabled)');
            if (selectedBtn instanceof HTMLElement) {
                selectedBtn.scrollIntoView({ block: 'nearest' });
            }
        };

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            if (wrap.classList.contains('open')) {
                closeAll();
            } else {
                openMenu();
            }
        });

        trigger.addEventListener('keydown', (e) => {
            const optButtons = Array.from(menu.querySelectorAll('.fz-select-option:not(:disabled)'));
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (!wrap.classList.contains('open')) {
                    openMenu();
                }
                const curIdx = optButtons.findIndex((b) => b.classList.contains('is-selected'));
                const delta = e.key === 'ArrowDown' ? 1 : -1;
                const nextIdx = Math.max(0, Math.min(optButtons.length - 1, (curIdx === -1 ? 0 : curIdx + delta)));
                const targetBtn = optButtons[nextIdx];
                if (targetBtn) {
                    nativeValueDesc.set.call(selectEl, targetBtn.dataset.value || '');
                    syncSelectionOnly();
                    targetBtn.scrollIntoView({ block: 'nearest' });
                    selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                }
            } else if (e.key === 'Enter' || e.key === ' ') {
                if (wrap.classList.contains('open')) {
                    e.preventDefault();
                    closeAll();
                }
            }
        });

        if (nativeValueDesc && nativeValueDesc.get && nativeValueDesc.set) {
            Object.defineProperty(selectEl, 'value', {
                configurable: true,
                get() {
                    return nativeValueDesc.get.call(this);
                },
                set(v) {
                    nativeValueDesc.set.call(this, v);
                    syncSelectionOnly();
                },
            });
        }
        if (nativeIdxDesc && nativeIdxDesc.get && nativeIdxDesc.set) {
            Object.defineProperty(selectEl, 'selectedIndex', {
                configurable: true,
                get() {
                    return nativeIdxDesc.get.call(this);
                },
                set(v) {
                    nativeIdxDesc.set.call(this, v);
                    syncSelectionOnly();
                },
            });
        }

        selectEl.addEventListener('change', syncSelectionOnly);
        selectEl.addEventListener('focus', () => trigger.focus());

        const observer = new MutationObserver(() => rebuildOptions());
        observer.observe(selectEl, { childList: true, subtree: true, characterData: true, attributes: true });

        rebuildOptions();
    });
}
