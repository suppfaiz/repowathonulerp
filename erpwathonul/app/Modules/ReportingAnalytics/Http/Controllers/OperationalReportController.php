<?php

namespace App\Modules\ReportingAnalytics\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAsrama\Models\DormitoryBuilding;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\ReportingAnalytics\Services\OperationalReportService;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves cross-module operational analytics dashboard and formula-safe CSV / DomPDF exports.
 */
class OperationalReportController extends Controller
{
    public function __construct(
        private readonly OperationalReportService $reportService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('reports.view');

        $summary = $this->reportService->buildSummary($request->only([
            'date_from',
            'date_to',
            'education_unit_id',
            'dormitory_building_id',
        ]));

        return view('modules.reports.index', [
            'summary' => $summary,
            'educationUnits' => EducationUnit::query()->orderBy('name')->get(['id', 'name']),
            'dormitoryBuildings' => DormitoryBuilding::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function exportCsv(Request $request): Response
    {
        Gate::authorize('reports.export');

        /** @var User $actor */
        $actor = Auth::user();
        $summary = $this->reportService->buildSummary($request->only([
            'date_from',
            'date_to',
            'education_unit_id',
            'dormitory_building_id',
        ]));

        $csv = $this->reportService->buildCsvContent($summary);

        $this->auditLogService->record(
            event: 'reporting.csv_exported',
            module: 'reporting',
            description: "Mengekspor CSV laporan operasional periode {$summary['filters']['date_from']} s/d {$summary['filters']['date_to']}.",
            actor: $actor,
            newValues: $summary['filters'],
        );

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="laporan-operasional-pondok.csv"',
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        Gate::authorize('reports.export');

        /** @var User $actor */
        $actor = Auth::user();
        $summary = $this->reportService->buildSummary($request->only([
            'date_from',
            'date_to',
            'education_unit_id',
            'dormitory_building_id',
        ]));

        $binary = $this->reportService->renderPdfBinary($summary, $actor);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="laporan-operasional-pondok.pdf"',
        ]);
    }
}
