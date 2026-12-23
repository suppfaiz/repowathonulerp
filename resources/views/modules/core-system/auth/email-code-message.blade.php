<!doctype html>
<html lang="id">
<body style="background:#f4f7fc;color:#142b4b;font:16px/1.6 Arial,sans-serif;padding:24px 12px">
    <div style="max-width:480px;margin:auto;background:white;border-radius:16px;padding:28px">
        <strong style="color:#245fd2">{{ config('app.name') }}</strong>
        <h1 style="font-size:22px">{{ $activation ? 'Konfirmasi pengaturan keamanan' : 'Verifikasi masuk' }}</h1>
        <p>{{ $activation ? 'Gunakan kode ini di Pengaturan Pondok untuk mewajibkan verifikasi email bagi semua akun.' : 'Masukkan kode ini pada halaman masuk ERP.' }}</p>
        <p style="font-size:30px;font-weight:bold;letter-spacing:6px;text-align:center;background:#edf4ff;padding:14px;border-radius:10px">{{ $code }}</p>
        <p>Kode berlaku 5 menit dan hanya bisa dipakai sekali. Jangan berikan kode ini kepada siapa pun, termasuk petugas pondok.</p>
        <p style="font-size:14px;color:#566982">Jika Anda tidak meminta kode ini, abaikan email ini dan hubungi administrator pondok.</p>
    </div>
</body>
</html>
