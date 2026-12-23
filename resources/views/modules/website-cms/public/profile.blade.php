@php
    $profil = $pages->get('profil');
    $sejarah = $pages->get('sejarah');
    $visiMisi = $pages->get('visi-misi');
    $sambutan = $pages->get('sambutan-pengasuh');
    $struktur = $pages->get('struktur-organisasi');
@endphp

<x-layouts.public :title="$profil?->meta_title ?: 'Profil, Sejarah & Struktur Organisasi'" :metaDescription="$profil?->meta_description">
    <section class="bg-[#104c40] text-white border-b-2 border-b-[#966826]">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#f4d397]">Tentang Pesantren</p>
            <h1 class="mt-2 font-serif text-3xl sm:text-4xl font-bold text-white">{{ $profil?->title ?: 'Profil Pondok Pesantren' }}</h1>
            @if ($profil?->subtitle)
                <p class="mt-2 max-w-2xl text-base text-slate-200 leading-relaxed">{{ $profil->subtitle }}</p>
            @endif
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 space-y-8">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="lg:col-span-8 space-y-6">
                @foreach ([$profil, $sejarah, $sambutan] as $section)
                    @if ($section)
                        <section class="rounded-xl border border-[#E2E8F0] bg-white p-6 sm:p-8">
                            <p class="text-xs font-bold uppercase tracking-wider text-[#966826]">Selayang Pandang</p>
                            <h2 class="mt-1 font-serif text-2xl font-bold text-[#104c40]">{{ $section->title }}</h2>
                            <div class="mt-4 text-sm sm:text-base text-[#334155] leading-relaxed space-y-3">{!! $section->content !!}</div>
                        </section>
                    @endif
                @endforeach
            </div>

            <div class="lg:col-span-4 space-y-6">
                @if ($visiMisi)
                    <section class="rounded-xl bg-[#104c40] p-6 sm:p-7 text-white">
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#f4d397]">Arah Pendidikan</p>
                        <h2 class="mt-1.5 font-serif text-2xl font-bold text-white">{{ $visiMisi->title }}</h2>
                        <div class="mt-4 border-t border-white/15 pt-4 text-sm text-slate-200 leading-relaxed space-y-3 [&_h3]:text-xs [&_h3]:font-bold [&_h3]:uppercase [&_h3]:tracking-wider [&_h3]:text-[#f4d397] [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-1.5">
                            {!! $visiMisi->content !!}
                        </div>
                    </section>
                @endif

                <section class="rounded-xl border border-[#E2E8F0] bg-white p-6">
                    <h3 class="font-serif text-lg font-bold text-[#104c40]">Penerimaan Santri Baru</h3>
                    <p class="mt-2 text-sm text-[#475569] leading-relaxed">
                        Informasi gelombang pendaftaran, syarat berkas, dan formulir pendaftaran online tersedia pada portal PPDB.
                    </p>
                    <a href="{{ url('/ppdb') }}" class="mt-4 inline-block rounded-md bg-[#10634f] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#14532D] transition">
                        Portal PPDB Online &rarr;
                    </a>
                </section>
            </div>
        </div>

        @if ($struktur)
            <section class="rounded-xl border border-[#E2E8F0] bg-white p-6 sm:p-8">
                <p class="text-xs font-bold uppercase tracking-wider text-[#966826]">Tata Kelola Kelembagaan</p>
                <h2 class="mt-1 font-serif text-2xl font-bold text-[#104c40]">{{ $struktur->title }}</h2>
                <div class="mt-3 text-sm sm:text-base text-[#334155] leading-relaxed">{!! $struktur->content !!}</div>
                @if (is_array($struktur->structured_items))
                    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($struktur->structured_items as $member)
                            <div class="rounded-lg border border-[#E2E8F0] border-t-2 border-t-[#104c40] bg-[#f8f8f3] p-4">
                                <p class="text-xs font-semibold text-[#966826]">{{ $member['role'] ?? '-' }}</p>
                                <p class="mt-1 text-base font-bold text-[#104c40]">{{ $member['name'] ?? '-' }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
    </div>
</x-layouts.public>
