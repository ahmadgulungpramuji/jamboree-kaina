// Theme, Toast (Sonner-style), Countdown, Clipboard, Password Toggle & Interactive Filters

const LIGHT_THEME_COLOR = '#f7f7f5';
const DARK_THEME_COLOR = '#0b0b0d';

const syncThemeMeta = (isDark) => {
    const meta = document.querySelector('meta[name="theme-color"][data-dynamic-theme]');
    if (meta) {
        meta.setAttribute('content', isDark ? DARK_THEME_COLOR : LIGHT_THEME_COLOR);
    }
};

const applyTheme = (mode) => {
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const isDark = mode === 'dark' || (mode === 'system' && prefersDark);

    document.documentElement.classList.toggle('dark', isDark);
    document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
    syncThemeMeta(isDark);

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.setAttribute('aria-pressed', String(isDark));
    });
};

window.kainaTheme = {
    get() {
        return localStorage.getItem('kaina_theme') || 'system';
    },
    set(mode) {
        if (mode === 'system') {
            localStorage.removeItem('kaina_theme');
        } else {
            localStorage.setItem('kaina_theme', mode);
        }
        applyTheme(mode);
    },
    toggle() {
        const isCurrentlyDark = document.documentElement.classList.contains('dark');
        this.set(isCurrentlyDark ? 'light' : 'dark');
    },
};

// Sonner-style interruptible toast manager
const activeToasts = new Map();
let toastCounter = 0;

const createToastElement = (id, { type = 'info', message = '' }) => {
    const item = document.createElement('div');
    item.className = 'toast-item';
    item.setAttribute('role', type === 'error' ? 'alert' : 'status');
    item.dataset.toastId = String(id);

    const badgeColor =
        type === 'success'
            ? 'text-emerald-600 dark:text-emerald-400'
            : type === 'error'
              ? 'text-rose-600 dark:text-rose-400'
              : 'text-ink-muted';

    const iconSvg =
        type === 'success'
            ? '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
            : type === 'error'
              ? '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>'
              : '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>';

    const iconWrap = document.createElement('span');
    iconWrap.className = `shrink-0 mt-0.5 ${badgeColor}`;
    iconWrap.innerHTML = iconSvg;

    const textWrap = document.createElement('p');
    textWrap.className = 'text-sm font-medium leading-snug flex-1 text-ink';
    textWrap.textContent = message;

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'shrink-0 rounded-lg p-1 text-ink-subtle hover:text-ink pressable';
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.innerHTML =
        '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>';
    closeBtn.addEventListener('click', () => window.kainaToast.dismiss(id));

    item.append(iconWrap, textWrap, closeBtn);
    return item;
};

window.kainaToast = {
    show(payload) {
        const stack = document.getElementById('kaina-toast-stack');
        if (!stack || !payload || !payload.message) {
            return;
        }

        // Keep max 3 visible toasts
        while (stack.children.length >= 3) {
            const oldestId = Number(stack.firstElementChild?.dataset.toastId);
            if (oldestId) {
                this.dismiss(oldestId, true);
            } else {
                stack.firstElementChild?.remove();
            }
        }

        const id = ++toastCounter;
        const el = createToastElement(id, payload);
        stack.appendChild(el);

        const state = {
            el,
            remaining: payload.duration ?? 4200,
            startedAt: Date.now(),
            timer: null,
        };

        const schedule = () => {
            clearTimeout(state.timer);
            state.startedAt = Date.now();
            state.timer = setTimeout(() => this.dismiss(id), state.remaining);
        };

        const pause = () => {
            clearTimeout(state.timer);
            state.remaining = Math.max(400, state.remaining - (Date.now() - state.startedAt));
        };

        el.addEventListener('pointerenter', pause);
        el.addEventListener('pointerleave', schedule);

        activeToasts.set(id, state);
        if (document.visibilityState === 'visible') {
            schedule();
        }
    },
    dismiss(id, immediate = false) {
        const state = activeToasts.get(id);
        if (!state) {
            return;
        }

        clearTimeout(state.timer);
        activeToasts.delete(id);

        if (immediate) {
            state.el.remove();
            return;
        }

        state.el.dataset.leaving = 'true';
        setTimeout(() => state.el.remove(), 220);
    },
};

document.addEventListener('visibilitychange', () => {
    activeToasts.forEach((state, id) => {
        if (document.visibilityState === 'hidden') {
            clearTimeout(state.timer);
            state.remaining = Math.max(400, state.remaining - (Date.now() - state.startedAt));
        } else {
            state.startedAt = Date.now();
            state.timer = setTimeout(() => window.kainaToast.dismiss(id), state.remaining);
        }
    });
});

// Listen to browser & Livewire toast events
window.addEventListener('toast', (event) => {
    const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
    if (detail) {
        window.kainaToast.show(detail);
    }
});

// Live Countdown initializer
const initCountdowns = () => {
    const nodes = document.querySelectorAll('[data-countdown]');
    if (!nodes.length) {
        return;
    }

    const updateAll = () => {
        const now = Date.now();
        nodes.forEach((node) => {
            const targetIso = node.getAttribute('data-countdown');
            if (!targetIso) {
                return;
            }
            const target = new Date(targetIso).getTime();
            const diff = target - now;

            if (Number.isNaN(target) || diff <= 0) {
                node.textContent = node.getAttribute('data-countdown-expired') || 'Batas waktu terlewati';
                return;
            }

            const days = Math.floor(diff / 86400000);
            const hours = Math.floor((diff % 86400000) / 3600000);
            const minutes = Math.floor((diff % 3600000) / 60000);

            node.textContent = `${String(days).padStart(2, '0')} hari · ${String(hours).padStart(2, '0')} jam · ${String(minutes).padStart(2, '0')} mnt`;
        });
    };

    updateAll();
    setInterval(updateAll, 30000);
};

// Event delegation for lightweight UI controls
document.addEventListener('click', async (event) => {
    const themeBtn = event.target.closest('[data-theme-toggle]');
    if (themeBtn) {
        window.kainaTheme.toggle();
        return;
    }

    const pwBtn = event.target.closest('[data-password-toggle]');
    if (pwBtn) {
        const targetId = pwBtn.getAttribute('data-password-toggle');
        const input = targetId ? document.getElementById(targetId) : null;
        if (input) {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            pwBtn.setAttribute('aria-pressed', String(show));
            pwBtn.querySelector('[data-eye-open]')?.classList.toggle('hidden', show);
            pwBtn.querySelector('[data-eye-closed]')?.classList.toggle('hidden', !show);
        }
        return;
    }

    const copyBtn = event.target.closest('[data-copy]');
    if (copyBtn) {
        const text = copyBtn.getAttribute('data-copy');
        if (!text) {
            return;
        }
        try {
            await navigator.clipboard.writeText(text);
            const labelEl = copyBtn.querySelector('[data-copy-label]');
            const original = labelEl ? labelEl.textContent : null;
            if (labelEl) {
                labelEl.textContent = 'Tersalin';
                setTimeout(() => {
                    labelEl.textContent = original;
                }, 1800);
            }
            window.kainaToast.show({
                type: 'success',
                message: copyBtn.getAttribute('data-copy-toast') || 'Berhasil disalin ke papan klip.',
            });
        } catch {
            window.kainaToast.show({
                type: 'error',
                message: 'Tidak dapat menyalin otomatis. Silakan salin manual.',
            });
        }
        return;
    }

    const tabTrigger = event.target.closest('[data-tab-trigger]');
    if (tabTrigger) {
        const group = tabTrigger.getAttribute('data-tab-group');
        const target = tabTrigger.getAttribute('data-tab-trigger');
        if (!group || !target) {
            return;
        }

        document.querySelectorAll(`[data-tab-group="${group}"][data-tab-trigger]`).forEach((btn) => {
            const active = btn.getAttribute('data-tab-trigger') === target;
            btn.setAttribute('aria-selected', String(active));
            btn.dataset.active = active ? 'true' : 'false';
        });

        document.querySelectorAll(`[data-tab-group="${group}"][data-tab-panel]`).forEach((panel) => {
            const active = panel.getAttribute('data-tab-panel') === target;
            panel.classList.toggle('hidden', !active);
        });
    }
});

// Client-side filter for public schedule page
const initScheduleFilters = () => {
    const root = document.querySelector('[data-schedule-root]');
    if (!root) {
        return;
    }

    const searchInput = root.querySelector('[data-schedule-search]');
    const statusButtons = root.querySelectorAll('[data-schedule-status]');
    const cards = root.querySelectorAll('[data-match-card]');
    const emptyState = root.querySelector('[data-schedule-empty]');
    let currentStatus = 'all';

    const applyFilter = () => {
        const query = (searchInput?.value || '').trim().toLowerCase();
        let visibleCount = 0;

        cards.forEach((card) => {
            const text = (card.getAttribute('data-match-search') || '').toLowerCase();
            const status = card.getAttribute('data-match-status') || '';
            const matchesQuery = query === '' || text.includes(query);
            const matchesStatus = currentStatus === 'all' || status === currentStatus;
            const show = matchesQuery && matchesStatus;

            card.classList.toggle('hidden', !show);
            if (show) {
                visibleCount++;
            }
        });

        if (emptyState) {
            emptyState.classList.toggle('hidden', visibleCount > 0 || cards.length === 0);
        }
    };

    searchInput?.addEventListener('input', applyFilter);

    statusButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentStatus = btn.getAttribute('data-schedule-status') || 'all';
            statusButtons.forEach((other) => {
                const isActive = other === btn;
                other.setAttribute('aria-pressed', String(isActive));
                other.dataset.active = isActive ? 'true' : 'false';
            });
            applyFilter();
        });
    });
};

// Initial boot
document.addEventListener('DOMContentLoaded', () => {
    applyTheme(window.kainaTheme.get());
    initCountdowns();
    initScheduleFilters();
});

// Re-sync system theme changes if user hasn't explicitly chosen light/dark
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    if (window.kainaTheme.get() === 'system') {
        applyTheme('system');
    }
});

// Livewire navigation/hook integration
document.addEventListener('livewire:init', () => {
    if (window.Livewire) {
        window.Livewire.on('toast', (payload) => {
            const data = Array.isArray(payload) ? payload[0] : payload;
            if (data) {
                window.kainaToast.show(data);
            }
        });
    }
});
