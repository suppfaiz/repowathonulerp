<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Biodata Santri - {{ $student->nis }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1E293B; line-height: 1.4; }
        .header { border-bottom: 2px solid #142B4B; padding-bottom: 10px; margin-bottom: 14px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .logo { width: 58px; height: 58px; object-fit: contain; }
        .pondok-name { font-size: 15px; font-weight: bold; color: #142B4B; margin: 0; }
        .pondok-meta { font-size: 9px; color: #475569; margin: 2px 0 0; }
        .doc-title { text-align: center; font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; color: #142B4B; margin: 10px 0 14px; }
        .identity-box { border: 1px solid #CBD5E1; background: #F8FAFC; padding: 10px; margin-bottom: 14px; }
        .photo { width: 85px; height: 110px; object-fit: cover; border: 1px solid #CBD5E1; }
        .photo-placeholder { width: 85px; height: 110px; border: 1px solid #CBD5E1; background: #E2E8F0; text-align: center; vertical-align: middle; font-size: 9px; color: #64748B; }
        .section-title { font-size: 11px; font-weight: bold; color: #FFFFFF; background: #142B4B; padding: 4px 8px; margin-top: 12px; margin-bottom: 6px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.data td { padding: 4px 6px; vertical-align: top; border-bottom: 1px solid #E2E8F0; }
        table.data td.label { width: 32%; color: #475569; font-weight: bold; }
        table.guardians { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.guardians th, table.guardians td { border: 1px solid #CBD5E1; padding: 5px 6px; text-align: left; font-size: 10px; }
        table.guardians th { background: #F1F5F9; color: #142B4B; }
        .footer { margin-top: 20px; border-top: 1px solid #CBD5E1; padding-top: 6px; font-size: 9px; color: #64748B; }
        .badge { display: inline-block; padding: 2px 6px; font-size: 9px; font-weight: bold; background: #CCFBF1; color: #0F766E; border-radius: 3px; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                @if ($logoDataUri)
                    <td style="width: 70px;">
                        <img src="{{ $logoDataUri }}" alt="Logo Pondok" class="logo">
                    </td>
                @endif
                <td>
                    <p class="pondok-name">{{ $pondokName }}</p>
                    @if ($pondokAddress)
                        <p class="pondok-meta">{{ $pondokAddress }}</p>
                    @endif
                    <p class="pondok-meta">
                        {{ collect([$pondokPhone ? 'Telp: '.$pondokPhone : null, $pondokEmail ? 'Email: '.$pondokEmail : null])->filter()->implode(' | ') }}
                    </p>
                </td>
            </tr>
        </table>
    </div>

    <div class="doc-title">Biodata Induk Santri</div>

    <div class="identity-box">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 96px; vertical-align: top;">
                    @if ($studentPhotoDataUri)
                        <img src="{{ $studentPhotoDataUri }}" alt="Foto Santri" class="photo">
                    @else
                        <div class="photo-placeholder"><br><br><br>Pas Foto</div>
                    @endif
                </td>
                <td style="vertical-align: top; padding-left: 10px;">
                    <div style="font-size: 14px; font-weight: bold; color: #111827;">{{ $student->full_name }}</div>
                    <div style="margin: 4px 0;">
                        <span class="badge">Status: {{ strtoupper($student->status) }}</span>
                    </div>
                    <table style="width: 100%; border-collapse: collapse; font-size: 10px; margin-top: 4px;">
                        <tr>
                            <td style="width: 28%; color: #475569;">ID Permanen</td>
                            <td>: <strong>{{ $student->public_id }}</strong></td>
                        </tr>
                        <tr>
                            <td style="color: #475569;">NIS / NISN</td>
                            <td>: {{ $student->nis }} / {{ $student->nisn ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td style="color: #475569;">Unit Pendidikan</td>
                            <td>: {{ $student->educationUnit?->code }} — {{ $student->educationUnit?->name }}</td>
                        </tr>
                        <tr>
                            <td style="color: #475569;">Tahun Masuk</td>
                            <td>: {{ $student->entry_year }}</td>
                        </tr>
                        <tr>
                            <td style="color: #475569;">Kelas / Asrama</td>
                            <td>: {{ $student->current_class_label ?? '-' }} / {{ $student->current_dormitory_label ?? '-' }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">I. Biodata Pribadi</div>
    <table class="data">
        <tr><td class="label">Nama Panggilan</td><td>{{ $student->nickname ?? '-' }}</td></tr>
        <tr><td class="label">NIK</td><td>{{ $student->nik ?? '-' }}</td></tr>
        <tr><td class="label">Jenis Kelamin</td><td>{{ $student->gender === 'L' ? 'Laki-laki (Putra)' : 'Perempuan (Putri)' }}</td></tr>
        <tr><td class="label">Tempat, Tanggal Lahir</td><td>{{ $student->birth_place ?? '-' }}, {{ $student->birth_date?->format('d F Y') ?? '-' }}</td></tr>
        <tr><td class="label">Anak Ke / Jumlah Saudara</td><td>{{ $student->child_order ?? '-' }} / {{ $student->siblings_count ?? '-' }}</td></tr>
        <tr><td class="label">Golongan Darah & Catatan Kesehatan</td><td>{{ $student->blood_type ?? '-' }} {{ $student->health_notes ? '— '.$student->health_notes : '' }}</td></tr>
    </table>

    <div class="section-title">II. Alamat Domisili & Kontak</div>
    <table class="data">
        <tr><td class="label">Alamat Jalan</td><td>{{ $student->address_line ?? '-' }} {{ $student->rt_rw ? '(RT/RW '.$student->rt_rw.')' : '' }}</td></tr>
        <tr><td class="label">Kelurahan / Kecamatan</td><td>{{ $student->village ?? '-' }} / {{ $student->district ?? '-' }}</td></tr>
        <tr><td class="label">Kota / Kabupaten & Provinsi</td><td>{{ $student->city ?? '-' }}, {{ $student->province ?? '-' }} {{ $student->postal_code ?? '' }}</td></tr>
        <tr><td class="label">Telepon / Email</td><td>{{ $student->phone ?? '-' }} / {{ $student->email ?? '-' }}</td></tr>
    </table>

    <div class="section-title">III. Riwayat Pendidikan Asal</div>
    <table class="data">
        <tr><td class="label">Sekolah / Madrasah Asal</td><td>{{ $student->previous_school_name ?? '-' }}</td></tr>
        <tr><td class="label">Tahun Lulus / Nomor Ijazah</td><td>{{ $student->previous_school_year ?? '-' }} / {{ $student->previous_certificate_number ?? '-' }}</td></tr>
    </table>

    <div class="section-title">IV. Data Orang Tua & Wali Santri</div>
    @if ($student->guardians->isEmpty())
        <p style="font-size: 10px; color: #64748B;">Belum ada wali santri tertaut.</p>
    @else
        <table class="guardians">
            <thead>
                <tr>
                    <th>Hubungan</th>
                    <th>Nama Lengkap</th>
                    <th>Telepon / WhatsApp</th>
                    <th>Pekerjaan</th>
                    <th>Peran Kontak</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($student->guardians as $guardian)
                    <tr>
                        <td>{{ ucfirst($guardian->pivot->relationship_type) }}</td>
                        <td>{{ $guardian->full_name }}</td>
                        <td>{{ $guardian->phone }}</td>
                        <td>{{ $guardian->occupation ?? '-' }}</td>
                        <td>
                            {{ collect([
                                $guardian->pivot->is_primary_contact ? 'Kontak Utama' : null,
                                $guardian->pivot->is_financial_responsible ? 'Penanggung Biaya' : null,
                            ])->filter()->implode(', ') ?: '-' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        Dicetak pada {{ $printedAt }} oleh {{ $printedBy }} • Sistem Informasi Terpadu {{ $pondokName }}
    </div>
</body>
</html>
