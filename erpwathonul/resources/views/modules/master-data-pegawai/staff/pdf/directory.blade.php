<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Direktori Guru & Pegawai</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1E293B; }
        .header { border-bottom: 2px solid #142B4B; padding-bottom: 8px; margin-bottom: 10px; }
        .title { font-size: 13px; font-weight: bold; color: #142B4B; margin: 0; }
        .sub { font-size: 9px; color: #475569; margin: 2px 0 0; }
        table.grid { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.grid th, table.grid td { border: 1px solid #CBD5E1; padding: 4px 5px; text-align: left; }
        table.grid th { background: #142B4B; color: #FFFFFF; font-size: 8.5px; }
        .footer { margin-top: 10px; font-size: 8px; color: #64748B; }
    </style>
</head>
<body>
    <div class="header">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                @if ($logoDataUri)
                    <td style="width: 48px;"><img src="{{ $logoDataUri }}" style="width: 40px; height: 40px; object-fit: contain;" alt="Logo"></td>
                @endif
                <td>
                    <p class="title">Direktori Guru / Ustaz & Pegawai — {{ $pondokName }}</p>
                    <p class="sub">{{ $pondokAddress }} | Total dicetak: {{ $staffMembers->count() }} SDM</p>
                </td>
            </tr>
        </table>
    </div>

    <table class="grid">
        <thead>
            <tr>
                <th>No</th>
                <th>NIP/NIY</th>
                <th>Nama Lengkap</th>
                <th>L/P</th>
                <th>Kategori</th>
                <th>Status</th>
                <th>Unit / Bidang Ajar</th>
                <th>Departemen / Jabatan</th>
                <th>Telepon</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($staffMembers as $idx => $staff)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $staff->employee_number ?? '-' }}</td>
                    <td>{{ $staff->full_name }}</td>
                    <td>{{ $staff->gender }}</td>
                    <td>{{ \App\Modules\MasterDataPegawai\Models\StaffMember::PERSONNEL_CATEGORIES[$staff->personnel_category] ?? $staff->personnel_category }}</td>
                    <td>{{ \App\Modules\MasterDataPegawai\Models\StaffMember::EMPLOYMENT_STATUSES[$staff->employment_status] ?? $staff->employment_status }}</td>
                    <td>{{ $staff->teacher ? collect([$staff->teacher->primaryEducationUnit?->code, $staff->teacher->teaching_specialty])->filter()->implode(' — ') : '-' }}</td>
                    <td>{{ $staff->employee ? collect([$staff->employee->department, $staff->employee->position_title])->filter()->implode(' / ') : '-' }}</td>
                    <td>{{ $staff->phone ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">Dicetak {{ $printedAt }} oleh {{ $printedBy }}</div>
</body>
</html>
