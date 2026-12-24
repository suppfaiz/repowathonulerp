<div class="space-y-4">
    <x-ui.card>
        <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-[#111827]">Gelombang PPDB</label>
                <select wire:model.live="waveId" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-2 text-xs">
                    <option value="">Semua Gelombang</option>
                    @foreach ($waves as $wave)
                        <option value="{{ $wave->id }}">{{ $wave->name }} @if ($wave->is_active) (Aktif) @endif</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[#111827]">Unit Pendidikan</label>
                <select wire:model.live="educationUnitId" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-2 text-xs">
                    <option value="">Semua Unit</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[#111827]">Status Seleksi</label>
                <select wire:model.live="statusFilter" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-2 text-xs">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $sKey => $sLabel)
                        <option value="{{ $sKey }}">{{ $sLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[#111827]">Cari Nama / No. Reg / HP</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Nama atau PPDB-..." class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-2 text-xs" />
            </div>
        </div>
    </x-ui.card>

    <x-ui.card>
        <form method="POST" action="{{ route('ppdb.admin.applicants.convert-batch') }}">
            @csrf
            @can('ppdb.applicants.convert')
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-[#E2E8F0] pb-3">
                    <p class="text-xs text-[#64748B]">Centang pendaftar berstatus <strong>Diterima</strong> yang belum dikonversi untuk konversi massal ke Master Data Santri.</p>
                    <x-ui.button type="submit" size="sm">Konversi Massal Terpilih ke Santri</x-ui.button>
                </div>
            @endcan

            @if ($applicants->isEmpty())
                <x-ui.empty-state title="Belum Ada Pendaftar" description="Pendaftar PPDB Online akan tampil di sini sesuai filter gelombang, unit, dan status." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                        <thead class="bg-[#F8FAFC] text-left text-xs font-semibold uppercase tracking-wide text-[#64748B]">
                            <tr>
                                @can('ppdb.applicants.convert')
                                    <th class="px-3 py-2.5 w-8"></th>
                                @endcan
                                <th class="px-3 py-2.5">No. Registrasi &amp; Nama</th>
                                <th class="px-3 py-2.5">Unit &amp; Gelombang</th>
                                <th class="px-3 py-2.5">Wali &amp; Kontak</th>
                                <th class="px-3 py-2.5 text-center">Status Seleksi</th>
                                <th class="px-3 py-2.5 text-center">Konversi Santri</th>
                                <th class="px-3 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0] bg-white">
                            @foreach ($applicants as $applicant)
                                @php
                                    $tone = match ($applicant->status) {
                                        \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_ACCEPTED => 'success',
                                        \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_VERIFIED => 'info',
                                        \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_NEEDS_REVISION, \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_WAITLISTED => 'warning',
                                        \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_REJECTED => 'danger',
                                        default => 'neutral',
                                    };
                                @endphp
                                <tr>
                                    @can('ppdb.applicants.convert')
                                        <td class="px-3 py-2.5 text-center">
                                            @if ($applicant->status === \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_ACCEPTED && ! $applicant->isConverted())
                                                <input type="checkbox" name="applicant_public_ids[]" value="{{ $applicant->public_id }}" class="rounded border-[#CBD5E1]" />
                                            @endif
                                        </td>
                                    @endcan
                                    <td class="px-3 py-2.5">
                                        <p class="font-semibold text-[#111827]">{{ $applicant->full_name }}</p>
                                        <p class="font-mono text-xs text-[#64748B]">{{ $applicant->registration_number }}</p>
                                    </td>
                                    <td class="px-3 py-2.5 text-xs">
                                        <p class="font-medium text-[#111827]">{{ $applicant->educationUnit?->name }}</p>
                                        <p class="text-[#64748B]">{{ $applicant->wave?->name }}</p>
                                    </td>
                                    <td class="px-3 py-2.5 text-xs">
                                        <p class="font-medium text-[#111827]">{{ $applicant->guardian_name }}</p>
                                        <p class="font-mono text-[#64748B]">{{ $applicant->guardian_phone }}</p>
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        <x-ui.badge :tone="$tone">{{ $applicant->statusLabel() }}</x-ui.badge>
                                    </td>
                                    <td class="px-3 py-2.5 text-center text-xs">
                                        @if ($applicant->isConverted() && $applicant->convertedStudent)
                                            <a href="{{ route('master-data.students.show', $applicant->convertedStudent) }}" class="font-mono font-semibold text-[#16A34A] hover:underline">
                                                {{ $applicant->convertedStudent->nis }}
                                            </a>
                                        @else
                                            <span class="text-[#94A3B8]">Belum</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-right">
                                        <a href="{{ route('ppdb.admin.applicants.show', $applicant) }}" class="rounded-lg border border-[#E2E8F0] px-2.5 py-1 text-xs font-semibold text-pondok-900 hover:bg-[#F8FAFC]">Detail &amp; Berkas</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">{{ $applicants->links() }}</div>
            @endif
        </form>
    </x-ui.card>
</div>
