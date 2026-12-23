<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Direktori Santri</title>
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
                    <p class="title">Direktori Santri — {{ $pondokName }}</p>
                    <p class="sub">{{ $pondokAddress }} | Total dicetak: {{ $students->count() }} santri</p>
                </td>
            </tr>
        </table>
    </div>

    <table class="grid">
        <thead>
            <tr>
                <th>No</th>
                <th>NIS</th>
                <th>NISN</th>
                <th>Nama Lengkap</th>
                <th>L/P</th>
                <th>Unit</th>
                <th>Kelas / Asrama</th>
                <th>Masuk</th>
                <th>Status</th>
                <th>Wali Utama</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($students as $idx => $student)
                @php $g = $student->guardians->first(); @endphp
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $student->nis }}</td>
                    <td>{{ $student->nisn ?? '-' }}</td>
                    <td>{{ $student->full_name }}</td>
                    <td>{{ $student->gender }}</td>
                    <td>{{ $student->educationUnit?->code ?? '-' }}</td>
                    <td>{{ collect([$student->current_class_label, $student->current_dormitory_label])->filter()->implode(' / ') ?: '-' }}</td>
                    <td>{{ $student->entry_year }}</td>
                    <td>{{ ucfirst($student->status) }}</td>
                    <td>{{ $g ? $g->full_name.' ('.$g->phone.')' : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">Dicetak {{ $printedAt }} oleh {{ $printedBy }}</div>
</body>
</html>
