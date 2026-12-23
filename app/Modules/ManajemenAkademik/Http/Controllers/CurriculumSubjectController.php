<?php

namespace App\Modules\ManajemenAkademik\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ManajemenAkademik\Http\Requests\StoreCurriculumRequest;
use App\Modules\ManajemenAkademik\Http\Requests\StoreSubjectRequest;
use App\Modules\ManajemenAkademik\Http\Requests\UpdateSubjectRequest;
use App\Modules\ManajemenAkademik\Models\Curriculum;
use App\Modules\ManajemenAkademik\Models\Subject;
use App\Modules\ManajemenAkademik\Services\CurriculumSubjectService;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Manages curricula and subjects across formal, diniyah, and tahfidz tracks.
 */
class CurriculumSubjectController extends Controller
{
    public function __construct(
        private readonly CurriculumSubjectService $curriculumSubjectService,
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('curricula.view');

        $selectedTrack = $request->string('track')->toString();
        $selectedUnitId = $request->integer('education_unit_id');

        $curricula = Curriculum::query()
            ->with([
                'educationUnit',
                'subjects' => fn ($q) => $q->orderBy('grade_level')->orderBy('code'),
            ])
            ->when(in_array($selectedTrack, array_keys(Curriculum::TRACKS), true), fn ($q) => $q->where('track', $selectedTrack))
            ->when($selectedUnitId > 0, fn ($q) => $q->where('education_unit_id', $selectedUnitId))
            ->orderByDesc('is_active')
            ->orderBy('education_unit_id')
            ->orderBy('code')
            ->get();

        $educationUnits = EducationUnit::query()
            ->where('is_active', true)
            ->orderBy('level_order')
            ->get();

        return view('modules.academic.curricula.index', [
            'curricula' => $curricula,
            'educationUnits' => $educationUnits,
            'tracks' => Curriculum::TRACKS,
            'subjectCategories' => Subject::CATEGORIES,
            'selectedTrack' => $selectedTrack,
            'selectedUnitId' => $selectedUnitId,
        ]);
    }

    public function storeCurriculum(StoreCurriculumRequest $request): RedirectResponse
    {
        $curriculum = $this->curriculumSubjectService->createCurriculum($request->validated(), $request->user());

        return redirect()
            ->route('academic.curricula.index')
            ->with('status', "Kurikulum {$curriculum->name} berhasil ditambahkan.");
    }

    public function updateCurriculum(StoreCurriculumRequest $request, Curriculum $curriculum): RedirectResponse
    {
        $updated = $this->curriculumSubjectService->updateCurriculum($curriculum, $request->validated(), $request->user());

        return redirect()
            ->route('academic.curricula.index')
            ->with('status', "Kurikulum {$updated->name} berhasil diperbarui.");
    }

    public function storeSubject(StoreSubjectRequest $request): RedirectResponse
    {
        $subject = $this->curriculumSubjectService->createSubject($request->validated(), $request->user());

        return redirect()
            ->route('academic.curricula.index')
            ->with('status', "Mata pelajaran {$subject->name} berhasil ditambahkan.");
    }

    public function updateSubject(UpdateSubjectRequest $request, Subject $subject): RedirectResponse
    {
        $updated = $this->curriculumSubjectService->updateSubject($subject, $request->validated(), $request->user());

        return redirect()
            ->route('academic.curricula.index')
            ->with('status', "Mata pelajaran {$updated->name} berhasil diperbarui.");
    }

    public function toggleSubjectStatus(Subject $subject): RedirectResponse
    {
        Gate::authorize('subjects.manage');

        $updated = $this->curriculumSubjectService->toggleSubjectStatus($subject, request()->user());
        $label = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('academic.curricula.index')
            ->with('status', "Mata pelajaran {$updated->name} berhasil {$label}.");
    }
}
