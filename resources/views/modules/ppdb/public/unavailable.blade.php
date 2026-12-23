<p class="mt-4 text-sm leading-relaxed">
    @if (! $activeWave)
        Pendaftaran belum dibuka. Pantau <a class="font-semibold underline" href="{{ route('cms.public.announcements') }}">pengumuman pondok</a> untuk jadwal berikutnya.
    @elseif ($quotaFull)
        Kuota gelombang ini sudah penuh. Pantau <a class="font-semibold underline" href="{{ route('cms.public.announcements') }}">pengumuman pondok</a> untuk jadwal berikutnya.
    @else
        Belum ada unit pendidikan yang tersedia. Silakan hubungi <a class="font-semibold underline" href="{{ route('cms.public.contact') }}">sekretariat pondok</a>.
    @endif
</p>
