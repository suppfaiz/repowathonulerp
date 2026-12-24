<x-layouts.app title="Detail Pendaftar PPDB" :breadcrumbs="[['label' => 'PPDB Online'], ['label' => 'Data Pendaftar', 'url' => route('ppdb.admin.applicants.index')], ['label' => $applicant->registration_number]]">
    @php
        $tone = match ($applicant->status) {
            \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_ACCEPTED => 'success',
            \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_VERIFIED => 'info',
            \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_NEEDS_REVISION, \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_WAITLISTED => 'warning',
            \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_REJECTED => 'danger',
            default => 'neutral',
        };
    @endphp

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl font-bold text-[#111827]">{{ $applicant->full_name }}</h1>
                <x-ui.badge :tone="$tone">{{ $applicant->statusLabel() }}</x-ui.badge>
                @if ($applicant->isConverted())
                    <x-ui.badge tone="success">Terkonversi (NIS: {{ $applicant->convertedStudent?->nis }})</x-ui.badge>
                @endif
            </div>
            <p class="mt-1 text-xs text-[#64748B]">
                No. Registrasi: <span class="font-mono font-semibold text-pondok-900">{{ $applicant->registration_number }}</span> &bull;
                Unit Tujuan: <strong>{{ $applicant->educationUnit?->name }}</strong> &bull;
                Gelombang: <strong>{{ $applicant->wave?->name }}</strong>
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($applicant->isConverted() && $applicant->convertedStudent)
                <a href="{{ route('master-data.students.show', $applicant->convertedStudent) }}" class="inline-flex items-center rounded-lg border border-[#16A34A] bg-[#DCFCE7] px-3 py-1.5 text-xs font-semibold text-[#166534]">
                    Lihat Profil Santri ({{ $applicant->convertedStudent->nis }})
                </a>
            @elseif ($applicant->status === \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_ACCEPTED)
                @can('convert', $applicant)
                    <form method="POST" action="{{ route('ppdb.admin.applicants.convert', $applicant) }}">
                        @csrf
                        <x-ui.button type="submit" size="sm">Konversi ke Master Santri</x-ui.button>
                    </form>
                @endcan
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
            <ul class="list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <x-ui.card title="Biodata Calon Santri &amp; Orang Tua/Wali">
                <dl class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                    <div>
                        <dt class="text-[#64748B]">NIK / NISN</dt>
                        <dd class="font-mono font-semibold text-[#111827]">{{ $applicant->nik ?: '-' }} / {{ $applicant->nisn ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#64748B]">Jenis Kelamin &amp; TTL</dt>
                        <dd class="font-medium text-[#111827]">{{ $applicant->gender === 'L' ? 'Putra' : 'Putri' }} &bull; {{ $applicant->birth_place }}, {{ $applicant->birth_date?->format('d M Y') }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-[#64748B]">Alamat Lengkap</dt>
                        <dd class="font-medium text-[#111827]">{{ $applicant->address_line }}, {{ $applicant->city }}, {{ $applicant->province }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#64748B]">Sekolah Asal</dt>
                        <dd class="font-medium text-[#111827]">{{ $applicant->previous_school_name ?: '-' }} @if ($applicant->previous_school_year) ({{ $applicant->previous_school_year }}) @endif</dd>
                    </div>
                    <div>
                        <dt class="text-[#64748B]">Orang Tua / Wali</dt>
                        <dd class="font-medium text-[#111827]">{{ $applicant->guardian_name }} ({{ ucfirst($applicant->guardian_relationship) }}) &bull; {{ $applicant->guardian_phone }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card title="Berkas Persyaratan Privat">
                <div class="space-y-3 text-xs">
                    @foreach ($applicant->documents as $doc)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                            <div>
                                <p class="font-bold text-[#111827]">{{ $doc->title }}</p>
                                <p class="font-mono text-[11px] text-[#64748B]">{{ $doc->original_filename }} ({{ $doc->mime_type }})</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-ui.badge :tone="$doc->verification_status === 'approved' ? 'success' : ($doc->verification_status === 'rejected' ? 'danger' : 'neutral')">
                                    {{ $docStatuses[$doc->verification_status] ?? $doc->verification_status }}
                                </x-ui.badge>
                                <a href="{{ route('ppdb.admin.documents.download', $doc) }}" target="_blank" class="rounded-lg bg-pondok-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#064735]">
                                    Unduh Privat
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Keputusan Verifikasi &amp; Seleksi Panitia">
                <form method="POST" action="{{ route('ppdb.admin.applicants.status', $applicant) }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="expected_updated_at" value="{{ $applicant->updated_at?->toIso8601String() }}" />

                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Status Seleksi</label>
                        <select name="status" @disabled($applicant->isConverted()) class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-2 text-xs disabled:bg-[#F1F5F9]">
                            @foreach ($statuses as $sKey => $sLabel)
                                <option value="{{ $sKey }}" @selected($applicant->status === $sKey)>{{ $sLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    @foreach ($applicant->documents as $doc)
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-[#64748B]">Verifikasi {{ $doc->title }}</label>
                            <select name="document_decisions[{{ $doc->public_id }}]" @disabled($applicant->isConverted()) class="w-full rounded-lg border border-[#E2E8F0] px-2 py-1.5 text-xs disabled:bg-[#F1F5F9]">
                                @foreach ($docStatuses as $dk => $dl)
                                    <option value="{{ $dk }}" @selected($doc->verification_status === $dk)>{{ $dl }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach

                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Catatan Panitia PPDB</label>
                        <textarea name="review_notes" rows="3" @disabled($applicant->isConverted()) class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs disabled:bg-[#F1F5F9]">{{ old('review_notes', $applicant->review_notes) }}</textarea>
                    </div>

                    @if (! $applicant->isConverted())
                        <x-ui.button type="submit" class="w-full justify-center">Simpan Keputusan</x-ui.button>
                    @endif
                </form>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
