<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terjadi Kesalahan Sistem</title>
</head>
<body style="margin:0;background:#F8FAFC;font-family:system-ui,-apple-system,sans-serif;color:#111827;display:flex;min-height:100vh;align-items:center;justify-content:center;padding:24px;">
    <div style="max-width:480px;width:100%;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:12px;padding:32px;text-align:center;">
        <div style="width:48px;height:48px;margin:0 auto 16px;border-radius:9999px;background:#FEE2E2;color:#DC2626;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:20px;">!</div>
        <h1 style="margin:0 0 8px;font-size:20px;color:#114636;">Terjadi Kendala Sementara</h1>
        <p style="margin:0 0 16px;font-size:14px;color:#64748B;line-height:1.6;">
            Permintaan Anda belum dapat diproses saat ini. Silakan coba kembali beberapa saat lagi atau hubungi administrator sistem dengan menyertakan kode referensi di bawah ini.
        </p>
        <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:8px;padding:10px 14px;font-family:monospace;font-size:13px;color:#111827;margin-bottom:20px;">
            Ref: {{ $reference ?? 'N/A' }}
        </div>
        <a href="{{ url('/') }}" style="display:inline-block;background:#114636;color:#FFFFFF;text-decoration:none;padding:10px 18px;border-radius:8px;font-size:14px;font-weight:600;">
            Kembali ke Beranda
        </a>
    </div>
</body>
</html>
