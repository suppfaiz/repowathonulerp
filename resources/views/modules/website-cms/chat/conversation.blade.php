<div class="wc-log" data-log role="log" aria-label="Isi percakapan" aria-live="polite">
    <button class="wc-earlier" type="button" data-older hidden>Lihat pesan sebelumnya</button>
    @unless ($admin)
        <div class="wc-intro">
            <strong>Assalamu’alaikum!</strong>
            <p>Ada yang ingin ditanyakan tentang pondok atau pendaftaran santri?</p>
        </div>
        <p class="wc-hint">Balasan muncul di sini selama sesi ini. Jangan kirim kata sandi atau kode OTP.</p>
    @endunless
    <div data-messages></div>
</div>
<p class="wc-error" data-error role="alert" hidden></p>
<div class="wc-end" data-end hidden>
    Percakapan selesai.
    @unless ($admin)
        <button type="button" data-restart>Mulai chat baru</button>
    @endunless
</div>
<form class="wc-compose" data-compose>
    @unless ($admin)
        <input type="text" name="name" autocomplete="given-name" placeholder="Nama panggilan (opsional)" aria-label="Nama panggilan (opsional)" maxlength="60" hidden>
    @endunless
    <div>
        <textarea name="body" aria-label="Pesan" rows="1" required maxlength="1500" placeholder="{{ $admin ? 'Tulis balasan…' : 'Tulis pesan…' }}"></textarea>
        <button type="submit" aria-label="Kirim pesan"><x-icon name="send" /></button>
    </div>
</form>
