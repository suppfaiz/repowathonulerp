@php
    $initialToasts = [];
    if (session('toast')) {
        $initialToasts[] = session('toast');
    } elseif (session('success')) {
        $initialToasts[] = ['type' => 'success', 'message' => session('success')];
    } elseif (session('error')) {
        $initialToasts[] = ['type' => 'danger', 'message' => session('error')];
    } elseif (session('status')) {
        $initialToasts[] = ['type' => 'success', 'message' => session('status')];
    }
@endphp

<div
    x-data="{
        toasts: @js($initialToasts).map((t, i) => ({ id: Date.now() + i, type: t.type ?? 'success', message: t.message ?? '' })),
        add(detail) {
            const payload = Array.isArray(detail) ? detail[0] : detail;
            const id = Date.now() + Math.random();
            this.toasts.push({ id, type: payload.type ?? 'success', message: payload.message ?? '' });
            setTimeout(() => this.remove(id), 5000);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    x-init="toasts.forEach(t => setTimeout(() => remove(t.id), 5000))"
    x-on:toast.window="add($event.detail)"
    class="pointer-events-none fixed right-4 top-4 z-50 flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-transition
            class="pointer-events-auto flex items-start gap-3 rounded-xl border bg-[#FFFFFF] p-4 shadow-md"
            :class="{
                'border-[#BBF7D0]': toast.type === 'success',
                'border-[#FDE68A]': toast.type === 'warning',
                'border-[#FECACA]': toast.type === 'danger',
            }"
        >
            <div
                class="mt-0.5 shrink-0"
                :class="{
                    'text-[#16A34A]': toast.type === 'success',
                    'text-[#F59E0B]': toast.type === 'warning',
                    'text-[#DC2626]': toast.type === 'danger',
                }"
            >
                <x-icon name="check-circle-2" class="h-5 w-5" />
            </div>
            <p class="flex-1 text-sm font-medium text-[#111827]" x-text="toast.message"></p>
            <button type="button" aria-label="Tutup pemberitahuan" @click="remove(toast.id)" class="text-[#64748B] hover:text-[#111827]">
                <x-icon name="x" class="h-4 w-4" />
            </button>
        </div>
    </template>
</div>
