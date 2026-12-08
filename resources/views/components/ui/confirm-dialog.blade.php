<div
    x-data="{
        open: false,
        title: 'Konfirmasi Tindakan',
        message: '',
        confirmLabel: 'Lanjutkan',
        tone: 'danger',
        action: null,
        init() {
            window.addEventListener('open-confirm', (e) => {
                const detail = e.detail || {};
                this.title = detail.title || 'Konfirmasi Tindakan';
                this.message = detail.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
                this.confirmLabel = detail.confirmLabel || 'Ya, Lanjutkan';
                this.tone = detail.tone || 'danger';
                this.action = typeof detail.onConfirm === 'function' ? detail.onConfirm : null;
                this.open = true;
            });
        },
        proceed() {
            const cb = this.action;
            this.open = false;
            this.action = null;
            if (cb) {
                cb();
            }
        }
    }"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[70] flex items-end sm:items-center justify-center sm:p-4"
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="confirm-dialog-title"
>
    <div
        x-show="open"
        x-transition:enter="sheet-backdrop ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="sheet-backdrop ease-out duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="open = false"
        class="fixed inset-0 bg-black/55 backdrop-blur-[2px]"
        aria-hidden="true"
    ></div>

    <div
        x-show="open"
        x-transition:enter="sheet-panel"
        x-transition:enter-start="opacity-0 translate-y-6 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="sheet-panel"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-6 sm:translate-y-0 sm:scale-95"
        @click.stop
        class="relative z-10 w-full max-w-md rounded-t-[24px] sm:rounded-[20px] bg-surface border border-line-strong p-6 pb-[calc(1.5rem+env(safe-area-inset-bottom,0px))] sm:pb-6"
    >
        <h3 id="confirm-dialog-title" class="text-base font-bold text-ink" x-text="title"></h3>
        <p class="mt-2 text-sm text-ink-muted leading-relaxed" x-text="message"></p>

        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
            <button type="button" @click="open = false" class="btn-secondary w-full sm:w-auto">
                Batal
            </button>
            <button
                type="button"
                @click="proceed()"
                :class="tone === 'danger' ? 'bg-rose-600 hover:bg-rose-700 text-white' : 'bg-accent hover:bg-accent-hover text-accent-fg'"
                class="pressable inline-flex min-h-[44px] w-full sm:w-auto items-center justify-center rounded-xl px-5 py-2.5 text-sm font-semibold"
                x-text="confirmLabel"
            ></button>
        </div>
    </div>
</div>
