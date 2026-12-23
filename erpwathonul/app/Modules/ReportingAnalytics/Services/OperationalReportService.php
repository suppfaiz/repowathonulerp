<?php

namespace App\Modules\ReportingAnalytics\Services;

use App\Modules\AbsensiPerizinan\Models\StudentAttendance;
use App\Modules\AbsensiPerizinan\Models\StudentPermission;
use App\Modules\CoreSystem\Models\User;
use App\Modules\KeuanganPondok\Models\PaymentTransaction;
use App\Modules\KeuanganPondok\Models\StudentInvoice;
use App\Modules\ManajemenAsrama\Models\DormitoryBuilding;
use App\Modules\ManajemenAsrama\Models\DormitoryPlacement;
use App\Modules\ManajemenAsrama\Models\DormitoryRoom;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use App\Modules\TahfidzKeagamaan\Models\ReligiousActivity;
use App\Modules\TahfidzKeagamaan\Models\TahfidzRecord;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;

/**
 * Computes indexed shared-hosting SQL aggregates across Finance, Dormitory, Attendance/Permissions, and Tahfidz, with formula-safe CSV and DomPDF export.
 */
class OperationalReportService
{
    public function __construct(
        private readonly SettingService $settingService,
        private readonly PrivateStorageService $privateStorageService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildSummary(array $filters = []): array
    {
        $dateFrom = ! empty($filters['date_from'])
            ? Carbon::parse((string) $filters['date_from'])->toDateString()
            : now()->startOfMonth()->toDateString();
        $dateTo = ! empty($filters['date_to'])
            ? Carbon::parse((string) $filters['date_to'])->toDateString()
            : now()->toDateString();
        $educationUnitId = ! empty($filters['education_unit_id']) ? (int) $filters['education_unit_id'] : null;
        $buildingId = ! empty($filters['dormitory_building_id']) ? (int) $filters['dormitory_building_id'] : null;

        $studentUnitFilter = function ($query) use ($educationUnitId): void {
            if ($educationUnitId !== null) {
                $query->whereHas('student', fn ($sq) => $sq->where('education_unit_id', $educationUnitId));
            }
        };

        $collectedAmount = (float) PaymentTransaction::query()
            ->where('status', PaymentTransaction::STATUS_VALID)
            ->whereDate('paid_at', '>=', $dateFrom)
            ->whereDate('paid_at', '<=', $dateTo)
            ->tap($studentUnitFilter)
            ->sum('amount');

        $receivablesQuery = StudentInvoice::query()
            ->whereIn('status', [StudentInvoice::STATUS_UNPAID, StudentInvoice::STATUS_PARTIAL])
            ->tap($studentUnitFilter);

        $receivablesAmount = (float) (clone $receivablesQuery)
            ->selectRaw('COALESCE(SUM(net_amount - paid_amount), 0) as total')
            ->value('total');

        $overdueCount = (clone $receivablesQuery)
            ->whereDate('due_date', '<', today())
            ->whereColumn('paid_amount', '<', 'net_amount')
            ->count();

        $roomsQuery = DormitoryRoom::query()
            ->where('is_active', true)
            ->when($buildingId !== null, fn ($q) => $q->where('dormitory_building_id', $buildingId));

        $totalCapacity = (int) (clone $roomsQuery)->sum('capacity');
        $occupiedBeds = (int) DormitoryPlacement::query()
            ->where('status', DormitoryPlacement::STATUS_ACTIVE)
            ->when($buildingId !== null, fn ($q) => $q->whereHas('room', fn ($rq) => $rq->where('dormitory_building_id', $buildingId)))
            ->tap($studentUnitFilter)
            ->count();

        $buildingBreakdown = DormitoryBuilding::query()
            ->withCount(['rooms'])
            ->when($buildingId !== null, fn ($q) => $q->where('id', $buildingId))
            ->orderBy('name')
            ->get()
            ->map(function (DormitoryBuilding $building): array {
                $capacity = (int) $building->rooms()->where('is_active', true)->sum('capacity');
                $occupied = (int) DormitoryPlacement::query()
                    ->where('status', DormitoryPlacement::STATUS_ACTIVE)
                    ->whereHas('room', fn ($q) => $q->where('dormitory_building_id', $building->id))
                    ->count();

                return [
                    'name' => $building->name,
                    'gender_policy' => $building->gender_policy,
                    'capacity' => $capacity,
                    'occupied' => $occupied,
                ];
            })
            ->all();

        $attendanceCounts = StudentAttendance::query()
            ->whereDate('attendance_date', '>=', $dateFrom)
            ->whereDate('attendance_date', '<=', $dateTo)
            ->tap($studentUnitFilter)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $permissionQuery = StudentPermission::query()
            ->whereDate('departure_at', '>=', $dateFrom)
            ->whereDate('departure_at', '<=', $dateTo)
            ->tap($studentUnitFilter);

        $lateReturns = (clone $permissionQuery)->where('is_late', true)->count();
        $approvedOut = (clone $permissionQuery)->where('status', StudentPermission::STATUS_APPROVED)->count();
        $pendingPermissions = (clone $permissionQuery)->where('status', StudentPermission::STATUS_PENDING)->count();

        $tahfidzQuery = TahfidzRecord::query()
            ->whereDate('record_date', '>=', $dateFrom)
            ->whereDate('record_date', '<=', $dateTo)
            ->tap($studentUnitFilter);

        $ziyadahCount = (clone $tahfidzQuery)->where('record_type', 'ziyadah')->count();
        $murojaahCount = (clone $tahfidzQuery)->where('record_type', 'murojaah')->count();

        $activitiesCount = ReligiousActivity::query()
            ->whereDate('activity_date', '>=', $dateFrom)
            ->whereDate('activity_date', '<=', $dateTo)
            ->when($educationUnitId !== null, fn ($q) => $q->where('education_unit_id', $educationUnitId))
            ->when($buildingId !== null, fn ($q) => $q->where('dormitory_building_id', $buildingId))
            ->count();

        return [
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'education_unit_id' => $educationUnitId,
                'dormitory_building_id' => $buildingId,
            ],
            'finance' => [
                'collected_amount' => $collectedAmount,
                'receivables_amount' => $receivablesAmount,
                'overdue_count' => $overdueCount,
            ],
            'dormitory' => [
                'total_capacity' => $totalCapacity,
                'occupied_beds' => $occupiedBeds,
                'occupancy_rate' => $totalCapacity > 0 ? round(($occupiedBeds / $totalCapacity) * 100, 1) : 0.0,
                'buildings' => $buildingBreakdown,
            ],
            'attendance' => [
                'hadir' => (int) ($attendanceCounts['hadir'] ?? 0),
                'sakit' => (int) ($attendanceCounts['sakit'] ?? 0),
                'izin' => (int) ($attendanceCounts['izin'] ?? 0),
                'alpa' => (int) ($attendanceCounts['alpa'] ?? 0),
            ],
            'permissions' => [
                'pending' => $pendingPermissions,
                'approved_out' => $approvedOut,
                'late_returns' => $lateReturns,
            ],
            'tahfidz' => [
                'ziyadah' => $ziyadahCount,
                'murojaah' => $murojaahCount,
                'activities' => $activitiesCount,
            ],
        ];
    }

    public function escapeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$str;
        }

        return $str;
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    public function buildCsvContent(array $summary): string
    {
        $rows = [
            ['Kategori', 'Indikator', 'Nilai', 'Keterangan'],
            ['Keuangan', 'Pemasukan Sah Periode', number_format((float) $summary['finance']['collected_amount'], 2, '.', ''), 'Rupiah'],
            ['Keuangan', 'Sisa Piutang / Tagihan', number_format((float) $summary['finance']['receivables_amount'], 2, '.', ''), 'Rupiah'],
            ['Keuangan', 'Tagihan Jatuh Tempo', (string) $summary['finance']['overdue_count'], 'Tagihan'],
            ['Asrama', 'Kapasitas Total', (string) $summary['dormitory']['total_capacity'], 'Tempat Tidur'],
            ['Asrama', 'Penghuni Aktif', (string) $summary['dormitory']['occupied_beds'], 'Santri'],
            ['Asrama', 'Tingkat Okupansi', (string) $summary['dormitory']['occupancy_rate'], 'Persen'],
            ['Absensi', 'Hadir', (string) $summary['attendance']['hadir'], 'Catatan'],
            ['Absensi', 'Sakit', (string) $summary['attendance']['sakit'], 'Catatan'],
            ['Absensi', 'Izin', (string) $summary['attendance']['izin'], 'Catatan'],
            ['Absensi', 'Alpa', (string) $summary['attendance']['alpa'], 'Catatan'],
            ['Perizinan', 'Izin Menunggu Persetujuan', (string) $summary['permissions']['pending'], 'Pengajuan'],
            ['Perizinan', 'Santri Sedang Keluar', (string) $summary['permissions']['approved_out'], 'Pengajuan'],
            ['Perizinan', 'Kepulangan Terlambat', (string) $summary['permissions']['late_returns'], 'Kejadian'],
            ['Tahfidz', 'Setoran Ziyadah', (string) $summary['tahfidz']['ziyadah'], 'Setoran'],
            ['Tahfidz', 'Setoran Murojaah', (string) $summary['tahfidz']['murojaah'], 'Setoran'],
            ['Keagamaan', 'Kegiatan Keagamaan', (string) $summary['tahfidz']['activities'], 'Agenda'],
        ];

        foreach ($summary['dormitory']['buildings'] as $building) {
            $rows[] = [
                'Gedung Asrama',
                $building['name'].' ('.$building['gender_policy'].')',
                $building['occupied'].'/'.$building['capacity'],
                'Terisi/Kapasitas',
            ];
        }

        $handle = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn ($cell) => $this->escapeCsvCell($cell), $row));
        }
        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    public function renderPdfBinary(array $summary, User $actor): string
    {
        $timezone = (string) $this->settingService->get('pondok.timezone', 'Asia/Jakarta');

        $pdf = Pdf::loadView('modules.reports.pdf.operational-summary', [
            'summary' => $summary,
            'pondokName' => (string) $this->settingService->get('pondok.name', 'Pondok Pesantren'),
            'pondokAddress' => (string) $this->settingService->get('pondok.address', ''),
            'logoDataUri' => $this->privateStorageService->readPrivateAsDataUri($this->settingService->get('branding.logo_path')),
            'printedAt' => now()->timezone($timezone)->format('d M Y H:i').' WIB',
            'printedBy' => $actor->name,
        ])->setPaper('a4', 'portrait');

        $this->auditLogService->record(
            event: 'reporting.pdf_exported',
            module: 'reporting',
            description: "Mengekspor PDF laporan operasional periode {$summary['filters']['date_from']} s/d {$summary['filters']['date_to']}.",
            actor: $actor,
            newValues: $summary['filters'],
        );

        return $pdf->output();
    }
}
