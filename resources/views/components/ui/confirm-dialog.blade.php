<div
    x-data="{
        open: false,
        title: 'Konfirmasi Tindakan',
        message: 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
        confirmLabel: 'Lanjutkan',
        variant: 'danger',
        formId: null,
        callback: null,
        show(detail) {
            this.title = detail.title ?? 'Konfirmasi Tindakan';
            this.message = detail.message ?? 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            this.confirmLabel = detail.confirmLabel ?? 'Lanjutkan';
            this.variant = detail.variant ?? 'danger';
            this.formId = detail.formId ?? null;
            this.callback = detail.callback ?? null;
            this.open = true;
        },
        confirm() {
            this.open = false;
            if (this.formId) {
                const form = document.getElementById(this.formId);
                if (form) form.submit();
            } else if (typeof this.callback === 'function') {
                this.callback();
            }
        }
    }"
    x-on:confirm-action.window="show($event.detail)"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="alertdialog"
    aria-modal="true"
>
    <div class="fixed inset-0 bg-[#111827]/50" @click="open = false"></div>

    <div class="relative z-10 w-full max-w-md rounded-xl border border-[#E2E8F0] bg-[#FFFFFF] p-6 shadow-lg">
        <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#FEE2E2] text-[#DC2626]">
                <x-icon name="alert-triangle" class="h-5 w-5" />
            </div>
            <div>
                <h3 class="text-base font-semibold text-[#111827]" x-text="title"></h3>
                <p class="mt-1 text-sm text-[#64748B]" x-text="message"></p>
            </div>
        </div>

        <div class="mt-5 flex justify-end gap-2">
            <x-ui.button variant="secondary" size="sm" @click="open = false">Batal</x-ui.button>
            <button
                type="button"
                @click="confirm()"
                class="inline-flex items-center justify-center rounded-lg px-3 py-1.5 text-xs font-medium text-[#FFFFFF] transition-colors"
                :class="variant === 'primary' ? 'bg-pondok-900 hover:bg-pondok-950' : 'bg-[#DC2626] hover:bg-[#B91C1C]'"
                x-text="confirmLabel"
            ></button>
        </div>
    </div>
</div>
