<?php

namespace App\Modules\RaporOnline\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\RaporOnline\Http\Requests\StoreGradingSchemeRequest;
use App\Modules\RaporOnline\Models\GradingScheme;
use App\Modules\RaporOnline\Services\GradingSchemeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Manages assessment components, percentage weights, and predicate scales per education unit.
 */
class GradingSchemeController extends Controller
{
    public function __construct(
        private readonly GradingSchemeService $gradingSchemeService,
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('grading-schemes.view');

        $selectedUnitId = $request->integer('education_unit_id') ?: null;

        $schemes = GradingScheme::query()
            ->with(['educationUnit', 'components', 'predicates'])
            ->when($selectedUnitId, fn ($q) => $q->where('education_unit_id', $selectedUnitId))
            ->orderByDesc('is_active')
            ->orderBy('education_unit_id')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('modules.report-cards.schemes.index', [
            'schemes' => $schemes,
            'educationUnits' => EducationUnit::query()->active()->orderBy('level_order')->get(),
            'tracks' => GradingScheme::TRACKS,
            'selectedUnitId' => $selectedUnitId,
        ]);
    }

    public function store(StoreGradingSchemeRequest $request): RedirectResponse
    {
        $scheme = $this->gradingSchemeService->create($request->validated(), $request->user());

        return redirect()
            ->route('report-cards.schemes.index')
            ->with('status', "Skema penilaian {$scheme->name} berhasil dibuat. Aktifkan setelah total bobot komponen tepat 100%.");
    }

    public function update(StoreGradingSchemeRequest $request, GradingScheme $gradingScheme): RedirectResponse
    {
        $updated = $this->gradingSchemeService->update($gradingScheme, $request->validated(), $request->user());

        return redirect()
            ->route('report-cards.schemes.index')
            ->with('status', "Skema penilaian {$updated->name} berhasil diperbarui.");
    }

    public function activate(Request $request, GradingScheme $gradingScheme): RedirectResponse
    {
        Gate::authorize('grading-schemes.manage');

        $activated = $this->gradingSchemeService->activate($gradingScheme, $request->user());

        return redirect()
            ->route('report-cards.schemes.index')
            ->with('status', "Skema penilaian {$activated->name} kini aktif digunakan.");
    }
}
