<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kuitansi {{ $payment->receipt_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 11px; margin: 24px; }
        .header { border-bottom: 2px solid #142B4B; padding-bottom: 12px; margin-bottom: 18px; }
        .header table { width: 100%; border-collapse: collapse; }
        .pondok-name { font-size: 15px; font-weight: bold; color: #142B4B; }
        .muted { color: #475569; font-size: 10px; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: bold; }
        .badge-valid { background-color: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .badge-void { background-color: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 14px; margin-bottom: 16px; }
        .detail-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .detail-table td, .detail-table th { padding: 6px 8px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        .amount-highlight { font-size: 14px; font-weight: bold; color: #142B4B; }
        .footer { margin-top: 28px; width: 100%; border-collapse: collapse; }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td style="width: 60px; vertical-align: middle;">
                    @if ($logoDataUri)
                        <img src="{{ $logoDataUri }}" alt="Logo" style="width: 48px; height: 48px; object-fit: contain;">
                    @endif
                </td>
                <td style="vertical-align: middle;">
                    <div class="pondok-name">{{ $pondokName }}</div>
                    @if ($pondokAddress)
                        <div class="muted">{{ $pondokAddress }}</div>
                    @endif
                </td>
                <td style="text-align: right; vertical-align: middle;">
                    <div style="font-size: 13px; font-weight: bold; color: #142B4B;">KUITANSI PEMBAYARAN</div>
                    <div class="muted">No: {{ $payment->receipt_number }}</div>
                    <span class="badge {{ $payment->status === 'valid' ? 'badge-valid' : 'badge-void' }}">
                        {{ strtoupper($payment->statusLabel()) }}
                    </span>
                </td>
            </tr>
        </table>
    </div>

    <div class="box">
        <table class="detail-table">
            <tr>
                <th style="width: 28%;">Nama Santri</th>
                <td>{{ $payment->student?->full_name }} (NIS: {{ $payment->student?->nis }})</td>
            </tr>
            <tr>
                <th>Unit Pendidikan</th>
                <td>{{ $payment->student?->educationUnit?->name ?? '-' }}</td>
            </tr>
            <tr>
                <th>Nomor Tagihan</th>
                <td>{{ $payment->invoice?->invoice_number }} ({{ $payment->invoice?->feeType?->name }})</td>
            </tr>
            <tr>
                <th>Periode Tagihan</th>
                <td>{{ $payment->invoice?->billing_period ?? '-' }}</td>
            </tr>
            <tr>
                <th>Metode / Kanal</th>
                <td>{{ strtoupper(str_replace('_', ' ', $payment->payment_method)) }} ({{ $payment->channel }})</td>
            </tr>
            @if ($payment->reference_number)
                <tr>
                    <th>Referensi Transfer</th>
                    <td>{{ $payment->reference_number }}</td>
                </tr>
            @endif
            <tr>
                <th>Tanggal Pembayaran</th>
                <td>{{ $payment->paid_at?->format('d M Y H:i') }}</td>
            </tr>
            <tr>
                <th>Nominal Dibayar</th>
                <td class="amount-highlight">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <th>Sisa Tagihan Saat Ini</th>
                <td>Rp {{ number_format((float) ($payment->invoice?->remaining_balance ?? 0), 0, ',', '.') }} ({{ $payment->invoice?->statusLabel() }})</td>
            </tr>
            @if ($payment->status === 'voided' && $payment->void_reason)
                <tr>
                    <th>Alasan Pembatalan</th>
                    <td style="color: #991b1b;">{{ $payment->void_reason }}</td>
                </tr>
            @endif
        </table>
    </div>

    <table class="footer">
        <tr>
            <td style="width: 60%;" class="muted">
                Dicetak oleh sistem pada {{ $printedAt }}.<br>
                Bukti ini sah sebagai tanda terima pembayaran resmi pesantren.
            </td>
            <td style="width: 40%; text-align: center;">
                <div class="muted">Bendahara / Kasir Penerima</div>
                <div style="height: 44px;"></div>
                <div style="font-weight: bold;">{{ $payment->receiver?->name ?? 'Kasir Pondok' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
