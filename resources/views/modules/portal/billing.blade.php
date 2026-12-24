<x-layouts.app title="Billing" :breadcrumbs="[['label' => 'Billing']]">
    <div class="mx-auto max-w-4xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-[#102e25]">Tagihan anak</h1>
            @if ($authorizedStudents->count() > 1)
                <form method="GET" action="{{ route('portal.billing.index') }}" class="min-w-0 max-w-full">
                    <select name="student" aria-label="Pilih anak" onchange="this.form.submit()" class="min-h-11 max-w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium">
                        @foreach ($authorizedStudents as $child)
                            <option value="{{ $child->public_id }}" @selected($selectedStudent->is($child))>{{ $child->full_name }} · {{ $child->nis }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>
        @if (! $selectedStudent)
            <x-ui.empty-state icon="users" title="Belum ada santri tertaut" description="Minta admin pondok menautkan profil wali Anda ke data santri. Tagihan akan muncul di sini setelah diterbitkan." />
        @else
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-[#064735] p-5 text-white [overflow-wrap:anywhere]">
                <div>
                    <h2 class="font-semibold">{{ $selectedStudent->full_name }}</h2>
                    <p class="mt-1 text-xs text-emerald-100">NIS {{ $selectedStudent->nis }} · {{ $selectedStudent->educationUnit?->name }}</p>
                </div>
                <div class="sm:text-right">
                    <p class="text-xs text-emerald-100">Total sisa tagihan</p>
                    <strong class="text-2xl tracking-tight">Rp {{ number_format($balance, 0, ',', '.') }}</strong>
                </div>
            </div>
            <h2 class="font-semibold text-[#102e25]">Tagihan &amp; kuitansi</h2>
            <div class="grid items-start gap-4 md:grid-cols-2">
                @forelse ($invoices as $invoice)
                    @include('modules.portal.invoice')
                @empty
                    <p class="col-span-full rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">Belum ada tagihan untuk santri ini.</p>
                @endforelse
            </div>
            {{ $invoices->links() }}
        @endif
    </div>
</x-layouts.app>
