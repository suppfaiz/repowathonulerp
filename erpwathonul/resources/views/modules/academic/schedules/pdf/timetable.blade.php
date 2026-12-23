<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <title>Jadwal Pelajaran — {{ $subtitle }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111827; margin: 16px; }
        .header { width: 100%; border-bottom: 2px solid #142B4B; padding-bottom: 10px; margin-bottom: 14px; }
        .header td { vertical-align: middle; }
        .logo { width: 52px; height: 52px; object-fit: contain; }
        .pondok-name { font-size: 15px; font-weight: bold; color: #142B4B; margin: 0; }
        .sub { font-size: 9px; color: #475569; margin: 2px 0 0; }
        .title-box { margin-bottom: 12px; }
        .title-box h1 { font-size: 13px; color: #142B4B; margin: 0 0 3px; }
        .title-box p { font-size: 9.5px; color: #475569; margin: 0; }
        table.grid { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.grid th { background: #142B4B; color: #ffffff; text-align: left; padding: 6px 8px; font-size: 9.5px; border: 1px solid #142B4B; }
        table.grid td { border: 1px solid #CBD5E1; padding: 5px 8px; vertical-align: top; }
        .day-cell { font-weight: bold; color: #142B4B; width: 75px; background: #F8FAFC; }
        .time-badge { font-weight: bold; color: #142B4B; }
        .footer { margin-top: 14px; font-size: 8.5px; color: #64748B; text-align: right; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            @if ($logoDataUri)
                <td style="width: 62px;">
                    <img src="{{ $logoDataUri }}" class="logo" alt="Logo" />
                </td>
            @endif
            <td>
                <p class="pondok-name">{{ $pondokName }}</p>
                @if ($pondokAddress)
                    <p class="sub">{{ $pondokAddress }}</p>
                @endif
            </td>
            <td style="text-align: right;">
                <p style="margin: 0; font-weight: bold; color: #142B4B;">JADWAL PELAJARAN MINGGUAN</p>
                <p class="sub">{{ $semester->academicYear?->name }} &bull; {{ $semester->name }}</p>
            </td>
        </tr>
    </table>

    <div class="title-box">
        <h1>{{ $subtitle }}</h1>
        @if ($classroom)
            <p>Wali Kelas: {{ $classroom->homeroomTeacher?->staffMember?->full_name ?? 'Belum ditetapkan' }} &bull; Kapasitas: {{ $classroom->capacity }} santri</p>
        @endif
    </div>

    <table class="grid">
        <thead>
            <tr>
                <th>Hari</th>
                <th>Waktu</th>
                <th>Mata Pelajaran</th>
                <th>Kelas</th>
                <th>Guru Pengampu</th>
                <th>Ruang</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($days as $dayNum => $dayName)
                @php
                    $daySlots = $slotsByDay->get($dayNum, collect());
                @endphp
                @if ($daySlots->isEmpty())
                    <tr>
                        <td class="day-cell">{{ $dayName }}</td>
                        <td colspan="5" style="color: #94A3B8; font-style: italic;">Tidak ada jam pelajaran</td>
                    </tr>
                @else
                    @foreach ($daySlots as $index => $slot)
                        <tr>
                            @if ($index === 0)
                                <td class="day-cell" rowspan="{{ $daySlots->count() }}">{{ $dayName }}</td>
                            @endif
                            <td class="time-badge">{{ $slot->start_time }} – {{ $slot->end_time }}</td>
                            <td>{{ $slot->subject?->name }} ({{ $slot->subject?->code }})</td>
                            <td>{{ $slot->classroom?->name }}</td>
                            <td>{{ $slot->teacher?->staffMember?->full_name }}</td>
                            <td>{{ $slot->room_label ?? '-' }}</td>
                        </tr>
                    @endforeach
                @endif
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Dicetak oleh {{ $printedBy }} pada {{ $printedAt }}
    </div>
</body>
</html>
