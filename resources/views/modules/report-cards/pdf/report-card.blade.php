<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <title>Rapor Santri — {{ $reportCard->student?->full_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111827; margin: 18px; position: relative; }
        .watermark {
            position: fixed;
            top: 38%;
            left: 12%;
            transform: rotate(-28deg);
            font-size: 46px;
            font-weight: bold;
            color: rgba(220, 38, 38, 0.14);
            letter-spacing: 3px;
            z-index: 0;
        }
        .header { width: 100%; border-bottom: 2px solid #142B4B; padding-bottom: 8px; margin-bottom: 12px; }
        .header td { vertical-align: middle; }
        .logo { width: 52px; height: 52px; object-fit: contain; }
        .pondok-name { font-size: 15px; font-weight: bold; color: #142B4B; margin: 0; }
        .sub { font-size: 8.5px; color: #475569; margin: 2px 0 0; }
        .doc-title { text-align: center; margin-bottom: 10px; }
        .doc-title h1 { font-size: 13px; color: #142B4B; margin: 0; letter-spacing: 0.5px; }
        .doc-title p { font-size: 9px; color: #475569; margin: 2px 0 0; }
        .meta { width: 100%; margin-bottom: 10px; border-collapse: collapse; }
        .meta td { padding: 2px 4px; font-size: 9.5px; vertical-align: top; }
        table.scores { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.scores th { background: #142B4B; color: #ffffff; padding: 5px 7px; text-align: left; font-size: 9px; border: 1px solid #142B4B; }
        table.scores td { border: 1px solid #CBD5E1; padding: 5px 7px; font-size: 9.5px; vertical-align: top; }
        table.scores tfoot td { background: #F8FAFC; font-weight: bold; color: #142B4B; }
        .box { border: 1px solid #CBD5E1; padding: 7px 9px; margin-bottom: 10px; background: #F8FAFC; }
        .box-title { font-size: 9px; font-weight: bold; color: #142B4B; text-transform: uppercase; margin: 0 0 4px; }
        .signatures { width: 100%; margin-top: 14px; border-collapse: collapse; }
        .signatures td { vertical-align: top; text-align: center; font-size: 9.5px; padding: 4px; }
        .qr-box { text-align: center; border: 1px solid #E2E8F0; padding: 6px; border-radius: 4px; }
        .footer { margin-top: 10px; font-size: 8px; color: #64748B; text-align: right; }
    </style>
</head>
<body>
    @if (! $isOfficial)
        <div class="watermark">DRAF — BELUM FINAL</div>
    @endif

    <table class="header">
        <tr>
            @if ($logoDataUri)
                <td style="width: 60px;"><img src="{{ $logoDataUri }}" class="logo" alt="Logo" /></td>
            @endif
            <td>
                <p class="pondok-name">{{ $pondokName }}</p>
                @if ($pondokAddress)
                    <p class="sub">{{ $pondokAddress }}</p>
                @endif
            </td>
            <td style="text-align: right;">
                <p style="margin: 0; font-weight: bold; color: #142B4B;">LAPORAN HASIL BELAJAR SANTRI</p>
                <p class="sub">{{ $reportCard->academicYear?->name }} &bull; {{ $reportCard->semester?->name }}</p>
            </td>
        </tr>
    </table>

    <div class="doc-title">
        <h1>RAPOR PENILAIAN SEMESTER</h1>
        <p>
            @if ($isOfficial && $reportCard->document_number)
                No. Dokumen: {{ $reportCard->document_number }}
                @if ($reportCard->revision_number > 0)
                    (Revisi #{{ $reportCard->revision_number }})
                @endif
            @else
                Pratinjau Verifikasi — Belum Difinalisasi
            @endif
        </p>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 18%;">Nama Santri</td>
            <td style="width: 34%;">: <strong>{{ $reportCard->student?->full_name }}</strong></td>
            <td style="width: 18%;">Unit Pendidikan</td>
            <td style="width: 30%;">: {{ $reportCard->educationUnit?->name }}</td>
        </tr>
        <tr>
            <td>NIS / Identitas</td>
            <td>: {{ $reportCard->student?->nis }}</td>
            <td>Kelas / Rombel</td>
            <td>: {{ $reportCard->classroom?->name }}</td>
        </tr>
    </table>

    <table class="scores">
        <thead>
            <tr>
                <th style="width: 28px; text-align: center;">No</th>
                <th>Mata Pelajaran</th>
                <th style="width: 65px; text-align: center;">Nilai Akhir</th>
                <th style="width: 55px; text-align: center;">Predikat</th>
                <th>Deskripsi Capaian Kompetensi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($reportCard->subjectScores as $idx => $ss)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td>{{ $ss->subject?->name }}</td>
                    <td style="text-align: center; font-weight: bold;">{{ $ss->final_score !== null ? number_format((float) $ss->final_score, 2) : '-' }}</td>
                    <td style="text-align: center; font-weight: bold;">{{ $ss->predicate_letter ?? '-' }}</td>
                    <td>{{ $ss->competency_notes ?: ($ss->predicate_description ?? '-') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #64748B;">Belum ada nilai mata pelajaran tercatat.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" style="text-align: right;">Rata-rata Nilai Akhir</td>
                <td style="text-align: center;">{{ $reportCard->final_average !== null ? number_format((float) $reportCard->final_average, 2) : '-' }}</td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
    </table>

    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 48%; vertical-align: top; padding-right: 8px;">
                <div class="box">
                    <p class="box-title">Ketidakhadiran Semester</p>
                    <div>Sakit: <strong>{{ $reportCard->sick_days }}</strong> hari &bull; Izin: <strong>{{ $reportCard->excused_days }}</strong> hari &bull; Tanpa Keterangan: <strong>{{ $reportCard->unexcused_days }}</strong> hari</div>
                </div>
            </td>
            <td style="width: 52%; vertical-align: top;">
                <div class="box">
                    <p class="box-title">Sikap &amp; Adab Kepesantrenan</p>
                    <div>Predikat: <strong>{{ $reportCard->conduct_grade ?: '-' }}</strong></div>
                    @if ($reportCard->conduct_notes)
                        <div style="margin-top: 2px;">{{ $reportCard->conduct_notes }}</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    @if ($reportCard->homeroom_notes)
        <div class="box">
            <p class="box-title">Catatan Wali Kelas</p>
            <div>{{ $reportCard->homeroom_notes }}</div>
        </div>
    @endif

    <table class="signatures">
        <tr>
            <td style="width: 34%;">
                <div>Mengetahui,<br />Wali Kelas</div>
                <div style="height: 44px;"></div>
                <strong>{{ $reportCard->classroom?->homeroomTeacher?->staffMember?->full_name ?? '.........................' }}</strong>
            </td>
            <td style="width: 32%;">
                @if ($isOfficial && $qrDataUri)
                    <div class="qr-box">
                        <img src="{{ $qrDataUri }}" style="width: 78px; height: 78px;" alt="QR Verifikasi" />
                        <div style="font-size: 7.5px; color: #475569; margin-top: 2px;">Pindai untuk verifikasi keaslian dokumen</div>
                    </div>
                @else
                    <div style="font-size: 8px; color: #DC2626; font-weight: bold;">DRAF BELUM DISAHKAN</div>
                @endif
            </td>
            <td style="width: 34%;">
                <div>Disahkan Oleh,<br />Kepala Sekolah / Pengasuh</div>
                <div style="height: 44px;"></div>
                <strong>{{ $reportCard->finalizer?->name ?? $reportCard->approver?->name ?? '.........................' }}</strong>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dicetak pada {{ $printedAt }}
    </div>
</body>
</html>
