<form method="POST" action="{{ route('ppdb.public.end-session') }}" class="mt-6 border-t border-slate-200 pt-5 text-sm print:hidden">
    @csrf
    <p class="text-slate-600">Jika memakai perangkat bersama, simpan nomor registrasi dan PIN lalu tutup sesi untuk menyembunyikan bukti dan data pendaftaran.</p>
    <button class="mt-3 font-bold text-[#104c40] underline underline-offset-4" type="submit">Tutup sesi PPDB</button>
</form>
