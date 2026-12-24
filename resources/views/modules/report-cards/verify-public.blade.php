<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Verifikasi Keaslian Rapor</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #F8FAFC; color: #111827; margin: 0; padding: 24px 16px; }
        .card { max-width: 540px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 14px; overflow: hidden; box-shadow: 0 2px 10px rgba(20, 43, 75, 0.06); }
        .top { background: #114636; color: #FFFFFF; padding: 18px 20px; }
        .top h1 { margin: 0; font-size: 16px; font-weight: 700; }
        .top p { margin: 4px 0 0; font-size: 12px; color: #CBD5E1; }
        .body { padding: 20px; }
        .badge-ok { display: inline-block; background: #DCFCE7; color: #166534; font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 9999px; }
        .badge-err { display: inline-block; background: #FEE2E2; color: #991B1B; font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 9999px; }
        table.meta { width: 100%; border-collapse: collapse; margin-top: 14px; font-size: 13px; }
        table.meta td { padding: 7px 0; border-bottom: 1px solid #F1F5F9; vertical-align: top; }
        table.meta td.label { color: #64748B; width: 42%; }
        table.meta td.val { font-weight: 600; color: #111827; text-align: right; }
        .privacy-note { margin-top: 16px; font-size: 11px; color: #64748B; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 10px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="top">
            <h1>Verifikasi Dokumen Rapor Resmi</h1>
            <p>Sistem Informasi Akademik Pesantren</p>
        </div>
        <div class="body">
            @if ($verification['valid'] ?? false)
                <span class="badge-ok">DOKUMEN SAH &amp; TERVERIFIKASI</span>
                <table class="meta">
                    <tr>
                        <td class="label">Nomor Dokumen</td>
                        <td class="val">{{ $verification['document_number'] }}</td>
                    </tr>
                    <tr>
                        <td class="label">Nama Santri</td>
                        <td class="val">{{ $verification['student_name'] }}</td>
                    </tr>
                    <tr>
                        <td class="label">Nomor Induk Santri</td>
                        <td class="val">{{ $verification['masked_nis'] }}</td>
                    </tr>
                    <tr>
                        <td class="label">Unit Pendidikan</td>
                        <td class="val">{{ $verification['education_unit'] }}</td>
                    </tr>
                    <tr>
                        <td class="label">Kelas / Rombel</td>
                        <td class="val">{{ $verification['classroom'] }}</td>
                    </tr>
                    <tr>
                        <td class="label">Periode Akademik</td>
                        <td class="val">{{ $verification['academic_year'] }} &bull; {{ $verification['semester'] }}</td>
                    </tr>
                    <tr>
                        <td class="label">Status Dokumen</td>
                        <td class="val">{{ $verification['status_label'] }} @if ($verification['revision_number'] > 0) (Revisi #{{ $verification['revision_number'] }}) @endif</td>
                    </tr>
                    <tr>
                        <td class="label">Tanggal Pengesahan</td>
                        <td class="val">{{ $verification['finalized_at'] }}</td>
                    </tr>
                    @if (! empty($verification['last_revised_at']))
                        <tr>
                            <td class="label">Tanggal Revisi Terakhir</td>
                            <td class="val">{{ $verification['last_revised_at'] }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="label">Pejabat Pengesah</td>
                        <td class="val">{{ $verification['signatory_name'] }}</td>
                    </tr>
                </table>
                <div class="privacy-note">
                    Halaman publik ini hanya menampilkan metadata keabsahan dokumen demi perlindungan privasi data santri. Rincian nilai mata pelajaran dan informasi pribadi tidak ditampilkan.
                </div>
            @else
                <span class="badge-err">DOKUMEN TIDAK DITEMUKAN ATAU BELUM FINAL</span>
                <p style="margin-top: 12px; font-size: 13px; color: #475569;">
                    Token verifikasi QR Code tidak terdaftar, tidak valid, atau rapor terkait belum mencapai tahap finalisasi resmi.
                </p>
            @endif
        </div>
    </div>
</body>
</html>
