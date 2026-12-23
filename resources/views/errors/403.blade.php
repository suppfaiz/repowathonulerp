<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — Akses Dibatasi</title>
</head>
<body style="margin:0;background:#FAF9F6;font-family:system-ui,-apple-system,sans-serif;color:#111827;display:flex;min-height:100vh;align-items:center;justify-content:center;padding:24px;">
    <div style="max-width:480px;width:100%;background:#FFFFFF;border:1px solid #E2E8F0;border-top:4px solid #B48A3E;border-radius:12px;padding:32px;text-align:center;">
        <p style="margin:0 0 6px;font-size:12px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#B48A3E;">Kode 403</p>
        <h1 style="margin:0 0 10px;font-size:22px;color:#142B4B;">Akses Dibatasi</h1>
        <p style="margin:0 0 22px;font-size:14px;color:#475569;line-height:1.6;">
            Maaf, akun Anda tidak memiliki hak akses untuk membuka halaman atau data ini. Silakan kembali ke halaman sebelumnya atau hubungi Administrator Pondok.
        </p>
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
            <a href="{{ url()->previous() }}" style="display:inline-block;border:1px solid #CBD5E1;color:#142B4B;text-decoration:none;padding:10px 18px;border-radius:8px;font-size:14px;font-weight:600;">Kembali</a>
            <a href="{{ auth()->check() ? url('/dashboard') : url('/') }}" style="display:inline-block;background:#142B4B;color:#FFFFFF;text-decoration:none;padding:10px 18px;border-radius:8px;font-size:14px;font-weight:600;">
                {{ auth()->check() ? 'Ke Dashboard' : 'Ke Beranda' }}
            </a>
        </div>
    </div>
</body>
</html>
