<x-layouts.public title="PPDB Online" metaDescription="Jadwal, persyaratan, dan formulir penerimaan santri baru. Cek status pendaftaran menggunakan nomor registrasi dan PIN.">
    <section class="site-night text-white">
        <div class="site-width grid items-center gap-8 py-12 lg:grid-cols-2 lg:py-16">
            <div>
                <p class="eyebrow">PPDB Online</p>
                <h1 class="mt-3 text-4xl font-semibold leading-tight sm:text-5xl">Penerimaan Santri Baru</h1>
                <p class="mt-4 max-w-lg leading-relaxed text-white/85">Pilih unit pendidikan, lengkapi data calon santri dan wali, lalu unggah berkas. Simpan nomor registrasi dan PIN untuk memantau hasil seleksi.</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    @if ($canRegister)
                        <a href="{{ route('ppdb.public.form') }}" class="site-button solid">Daftar Sekarang <x-icon name="arrow-right" class="size-4" /></a>
                    @endif
                    <a href="{{ route('ppdb.public.status') }}" class="site-button translucent">Cek Status Pendaftaran</a>
                </div>
            </div>
            <div class="rounded-2xl bg-white p-6 site-ink sm:p-8">
                <p class="eyebrow section-label">{{ $canRegister ? 'Pendaftaran dibuka' : 'Pendaftaran ditutup' }}</p>
                <h2 class="mt-3 text-xl font-semibold site-ink">{{ $activeWave?->name ?? 'Belum ada gelombang aktif' }}</h2>
                @if ($activeWave)
                    <dl class="mt-5 space-y-3 border-t border-slate-200 pt-4 text-sm">
                        <div class="flex flex-wrap justify-between gap-2">
                            <dt>Periode pendaftaran</dt>
                            <dd class="font-semibold">{{ $activeWave->start_date->locale('id')->translatedFormat('j M Y') }} – {{ $activeWave->end_date->locale('id')->translatedFormat('j M Y') }}</dd>
                        </div>
                        @if (!is_null($activeWave->quota))
                            <div class="flex justify-between gap-2">
                                <dt>Kuota penerimaan</dt><dd class="font-semibold">{{ $activeWave->quota }} santri</dd>
                            </div>
                        @endif
                        @if (!is_null($activeWave->registration_fee))
                            <div class="flex justify-between gap-2">
                                <dt>Biaya pendaftaran</dt><dd class="font-semibold">Rp{{ number_format($activeWave->registration_fee, 0, ',', '.') }}</dd>
                            </div>
                        @endif
                    </dl>
                @endif
                @unless ($canRegister)
                    @include('modules.ppdb.public.unavailable')
                @endunless
            </div>
        </div>
    </section>
    <div class="site-width space-y-10 py-12">
        @if ($activeWave && ($activeWave->requirements_summary || $activeWave->description))
            <section class="max-w-3xl space-y-3 leading-relaxed">
                <h2 class="text-2xl font-semibold site-ink">Persyaratan pendaftaran</h2>
                @if ($activeWave->requirements_summary)<p>{{ $activeWave->requirements_summary }}</p>@endif
                @if ($activeWave->description)<p>{{ $activeWave->description }}</p>@endif
            </section>
        @endif
        @if ($educationUnits->isNotEmpty())
            <section>
                <h2 class="mb-5 text-2xl font-semibold site-ink">Pilihan unit pendidikan</h2>
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($educationUnits as $unit)
                        <div class="rounded-xl border border-slate-200 bg-white p-6">
                            <span class="eyebrow section-label">{{ $unit->category }}</span>
                            <h3 class="mt-3 text-lg font-semibold site-ink">{{ $unit->name }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $unit->description }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.public>
