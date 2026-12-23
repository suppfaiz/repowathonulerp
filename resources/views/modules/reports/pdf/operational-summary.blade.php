<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Operasional Pondok</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 11px; margin: 24px; }
        .header { border-bottom: 2px solid #142B4B; padding-bottom: 10px; margin-bottom: 16px; }
        h1 { color: #142B4B; font-size: 15px; margin: 0 0 4px 0; }
        .muted { color: #475569; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 9px; text-align: left; }
        th { background-color: #f1f5f9; color: #142B4B; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $pondokName }} — Ringkasan Laporan Operasional Lintas Modul</h1>
        <div class="muted">
            @if ($pondokAddress) {{ $pondokAddress }} &middot; @endif
            Periode: {{ $summary['filters']['date_from'] }} s/d {{ $summary['filters']['date_to'] }} &middot; Dicetak {{ $printedAt }} oleh {{ $printedBy }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Domain Operasional</th>
                <th>Indikator Utama</th>
                <th>Realisasi</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Keuangan Pondok</td>
                <td>Pemasukan Sah Periode / Sisa Piutang / Jatuh Tempo</td>
                <td>Rp {{ number_format($summary['finance']['collected_amount'], 0, ',', '.') }} / Rp {{ number_format($summary['finance']['receivables_amount'], 0, ',', '.') }} ({{ $summary['finance']['overdue_count'] }} tagihan)</td>
            </tr>
            <tr>
                <td>Manajemen Asrama</td>
                <td>Okupansi Tempat Tidur Aktif</td>
                <td>{{ $summary['dormitory']['occupied_beds'] }} / {{ $summary['dormitory']['total_capacity'] }} ({{ $summary['dormitory']['occupancy_rate'] }}%)</td>
            </tr>
            <tr>
                <td>Absensi Santri</td>
                <td>Hadir / Sakit / Izin / Alpa</td>
                <td>{{ $summary['attendance']['hadir'] }} / {{ $summary['attendance']['sakit'] }} / {{ $summary['attendance']['izin'] }} / {{ $summary['attendance']['alpa'] }}</td>
            </tr>
            <tr>
                <td>Perizinan Pulang</td>
                <td>Menunggu / Sedang Keluar / Kembali Terlambat</td>
                <td>{{ $summary['permissions']['pending'] }} / {{ $summary['permissions']['approved_out'] }} / {{ $summary['permissions']['late_returns'] }}</td>
            </tr>
            <tr>
                <td>Tahfidz & Keagamaan</td>
                <td>Ziyadah / Murojaah / Kegiatan Keagamaan</td>
                <td>{{ $summary['tahfidz']['ziyadah'] }} / {{ $summary['tahfidz']['murojaah'] }} / {{ $summary['tahfidz']['activities'] }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
