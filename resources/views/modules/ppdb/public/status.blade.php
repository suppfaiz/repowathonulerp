<x-layouts.public title="Cek Status Pendaftaran PPDB" metaDescription="Pantau hasil verifikasi berkas dan status seleksi pendaftaran santri baru menggunakan Nomor Registrasi dan PIN.">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8 space-y-6">
        <div>
            <a href="{{ route('ppdb.public.landing') }}" class="text-xs font-semibold text-[#104c40] hover:underline">&larr; Kembali ke Portal PPDB</a>
            <h1 class="mt-2 font-serif text-3xl font-semibold text-[#104c40]">Cek Status Pendaftaran PPDB</h1>
            <p class="mt-1 text-sm text-[#64748B]">Masukkan Nomor Registrasi dan Kode Pelacakan (PIN) yang Anda peroleh saat mendaftar.</p>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-[#BBF7D0] bg-[#DCFCE7] p-4 text-xs font-medium text-[#10634f]">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-xs text-[#991B1B]">
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('ppdb.public.status.check') }}" class="grid grid-cols-1 gap-4 rounded-2xl border border-[#E2E8F0] bg-white p-6 sm:grid-cols-3">
            @csrf
            <div>
                <label for="registration_number" class="mb-1 block text-xs font-semibold text-[#111827]">Nomor Registrasi <span class="text-[#DC2626]">*</span></label>
                <input type="text" id="registration_number" name="registration_number" value="{{ old('registration_number') }}" placeholder="PPDB-{{ now()->year }}-00001" maxlength="40" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm uppercase" />
            </div>
            <div>
                <label for="tracking_pin" class="mb-1 block text-xs font-semibold text-[#111827]">Kode Pelacakan (PIN) <span class="text-[#DC2626]">*</span></label>
                <input type="password" id="tracking_pin" autocomplete="off" maxlength="6" name="tracking_pin" required placeholder="6 karakter PIN" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm uppercase" />
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full rounded-lg bg-[#104c40] px-4 py-2 text-sm font-semibold text-white hover:bg-[#09392f]">Periksa Status</button>
            </div>
        </form>

        @if ($applicant)
            @php
                $badgeBg = match ($applicant->status) {
                    \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_ACCEPTED => 'bg-[#DCFCE7] text-[#10634f]',
                    \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_VERIFIED => 'bg-blue-100 text-blue-800',
                    \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_NEEDS_REVISION, \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_WAITLISTED => 'bg-amber-100 text-amber-800',
                    \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_REJECTED => 'bg-red-100 text-red-800',
                    default => 'bg-slate-100 text-slate-800',
                };
            @endphp
            <div class="rounded-2xl border border-[#E2E8F0] bg-white p-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-2 border-b border-[#E2E8F0] pb-4">
                    <div>
                        <p class="font-mono text-xs text-[#64748B]">{{ $applicant->registration_number }}</p>
                        <h2 class="text-lg font-bold text-[#111827]">{{ $applicant->full_name }}</h2>
                        <p class="text-xs text-[#64748B]">{{ $applicant->educationUnit?->name }} &bull; {{ $applicant->wave?->name }}</p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $badgeBg }}">
                        {{ $applicant->statusLabel() }}
                    </span>
                </div>

                @if ($applicant->review_notes)
                    <div class="rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] p-4 text-xs text-[#111827]">
                        <strong class="text-[#104c40]">Catatan Panitia PPDB:</strong>
                        <p class="mt-1">{{ $applicant->review_notes }}</p>
                    </div>
                @endif

                <div class="space-y-2 text-xs">
                    <p class="font-semibold text-[#104c40]">Status Berkas Persyaratan:</p>
                    @foreach ($applicant->documents as $doc)
                        <div class="flex items-center justify-between rounded-lg border border-[#E2E8F0] px-3 py-2">
                            <span>{{ $doc->title }}</span>
                            <span class="font-semibold text-[#64748B]">{{ \App\Modules\PpdbOnline\Models\PpdbApplicantDocument::VERIFICATION_STATUSES[$doc->verification_status] ?? $doc->verification_status }}</span>
                        </div>
                    @endforeach
                </div>

                @if ($applicant->status === \App\Modules\PpdbOnline\Models\PpdbApplicant::STATUS_NEEDS_REVISION)
                    <form method="POST" action="{{ route('ppdb.public.documents.reupload') }}" enctype="multipart/form-data" class="rounded-xl border border-amber-200 bg-amber-50/50 p-4 space-y-3">
                        @csrf
                        <p class="text-xs font-bold text-amber-900">Unggah Ulang Berkas Perbaikan</p>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 text-xs">
                            <div>
                                <label for="documents-kk" class="mb-1 block font-medium">Kartu Keluarga (Opsional)</label>
                                <input type="file" accept="application/pdf,image/jpeg,image/png,image/webp" id="documents-kk" name="documents[kk]" class="w-full" />
                            </div>
                            <div>
                                <label for="documents-akta_kelahiran" class="mb-1 block font-medium">Akta Kelahiran (Opsional)</label>
                                <input type="file" accept="application/pdf,image/jpeg,image/png,image/webp" id="documents-akta_kelahiran" name="documents[akta_kelahiran]" class="w-full" />
                            </div>
                            <div>
                                <label for="documents-pas_foto" class="mb-1 block font-medium">Pas Foto (Opsional)</label>
                                <input type="file" accept="image/jpeg,image/png,image/webp" id="documents-pas_foto" name="documents[pas_foto]" class="w-full" />
                            </div>
                            <div>
                                <label for="documents-ijazah" class="mb-1 block font-medium">Ijazah / SKL (Opsional)</label>
                                <input type="file" accept="application/pdf,image/jpeg,image/png,image/webp" id="documents-ijazah" name="documents[ijazah]" class="w-full" />
                            </div>
                        </div>
                        <button type="submit" class="rounded-lg bg-[#104c40] px-4 py-2 text-xs font-semibold text-white">Kirim Berkas Perbaikan</button>
                    </form>
                @endif
            </div>
            @include('modules.ppdb.public.end-session')
        @endif
    </div>
</x-layouts.public>
