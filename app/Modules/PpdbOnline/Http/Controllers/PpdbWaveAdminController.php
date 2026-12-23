<?php

namespace App\Modules\PpdbOnline\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\PpdbOnline\Http\Requests\StorePpdbWaveRequest;
use App\Modules\PpdbOnline\Models\PpdbWave;
use App\Modules\PpdbOnline\Services\PpdbWaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Manages PPDB admission waves, schedules, quotas, and active enrollment period.
 */
class PpdbWaveAdminController extends Controller
{
    public function __construct(
        private readonly PpdbWaveService $waveService,
    ) {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', PpdbWave::class);

        return view('modules.ppdb.admin.waves.index', [
            'waves' => PpdbWave::query()->with('academicYear')->withCount('applicants')->orderByDesc('is_active')->orderByDesc('id')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
        ]);
    }

    public function store(StorePpdbWaveRequest $request): RedirectResponse
    {
        $wave = $this->waveService->create($request->validated(), $request->user());

        return redirect()
            ->route('ppdb.admin.waves.index')
            ->with('status', "Gelombang PPDB '{$wave->name}' berhasil dibuat.");
    }

    public function update(StorePpdbWaveRequest $request, PpdbWave $ppdbWave): RedirectResponse
    {
        $updated = $this->waveService->update($ppdbWave, $request->validated(), $request->user());

        return redirect()
            ->route('ppdb.admin.waves.index')
            ->with('status', "Gelombang PPDB '{$updated->name}' berhasil diperbarui.");
    }

    public function activate(Request $request, PpdbWave $ppdbWave): RedirectResponse
    {
        Gate::authorize('manage', $ppdbWave);

        $activated = $this->waveService->activate($ppdbWave, $request->user());

        return redirect()
            ->route('ppdb.admin.waves.index')
            ->with('status', "Gelombang PPDB '{$activated->name}' kini aktif dibuka.");
    }
}
