<?php

namespace App\Modules\ManajemenAkademik\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ManajemenAkademik\Http\Requests\StoreAcademicYearRequest;
use App\Modules\ManajemenAkademik\Http\Requests\StoreSemesterRequest;
use App\Modules\ManajemenAkademik\Http\Requests\UpdateAcademicYearRequest;
use App\Modules\ManajemenAkademik\Http\Requests\UpdateSemesterRequest;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Services\AcademicCalendarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Handles academic calendar management (academic years and semesters).
 */
class AcademicCalendarController extends Controller
{
    public function __construct(
        private readonly AcademicCalendarService $calendarService,
    ) {
    }

    public function index(): View
    {
        Gate::authorize('academic-years.view');

        $academicYears = AcademicYear::query()
            ->with(['semesters' => fn ($q) => $q->orderBy('term_order')])
            ->withCount(['classrooms', 'enrollments'])
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->get();

        $activeYear = $academicYears->firstWhere('is_active', true);
        $activeSemester = Semester::query()->with('academicYear')->active()->first();

        return view('modules.academic.calendar.index', [
            'academicYears' => $academicYears,
            'activeYear' => $activeYear,
            'activeSemester' => $activeSemester,
        ]);
    }

    public function storeYear(StoreAcademicYearRequest $request): RedirectResponse
    {
        $year = $this->calendarService->createYear($request->validated(), $request->user());

        return redirect()
            ->route('academic.calendar.index')
            ->with('status', "Tahun ajaran {$year->name} berhasil ditambahkan.");
    }

    public function updateYear(UpdateAcademicYearRequest $request, AcademicYear $academicYear): RedirectResponse
    {
        $updated = $this->calendarService->updateYear($academicYear, $request->validated(), $request->user());

        return redirect()
            ->route('academic.calendar.index')
            ->with('status', "Tahun ajaran {$updated->name} berhasil diperbarui.");
    }

    public function activateYear(AcademicYear $academicYear): RedirectResponse
    {
        Gate::authorize('academic-years.manage');

        $activated = $this->calendarService->activateYear($academicYear, request()->user());

        return redirect()
            ->route('academic.calendar.index')
            ->with('status', "Tahun ajaran {$activated->name} kini menjadi tahun ajaran aktif.");
    }

    public function destroyYear(AcademicYear $academicYear): RedirectResponse
    {
        Gate::authorize('academic-years.manage');

        $name = $academicYear->name;
        $this->calendarService->deleteYear($academicYear, request()->user());

        return redirect()
            ->route('academic.calendar.index')
            ->with('status', "Tahun ajaran {$name} berhasil dihapus.");
    }

    public function storeSemester(StoreSemesterRequest $request): RedirectResponse
    {
        $semester = $this->calendarService->createSemester($request->validated(), $request->user());

        return redirect()
            ->route('academic.calendar.index')
            ->with('status', "Semester {$semester->name} berhasil ditambahkan.");
    }

    public function updateSemester(UpdateSemesterRequest $request, Semester $semester): RedirectResponse
    {
        $updated = $this->calendarService->updateSemester($semester, $request->validated(), $request->user());

        return redirect()
            ->route('academic.calendar.index')
            ->with('status', "Semester {$updated->name} berhasil diperbarui.");
    }

    public function activateSemester(Semester $semester): RedirectResponse
    {
        Gate::authorize('academic-years.manage');

        $activated = $this->calendarService->activateSemester($semester, request()->user());

        return redirect()
            ->route('academic.calendar.index')
            ->with('status', "Semester {$activated->name} kini menjadi semester aktif.");
    }

    public function destroySemester(Semester $semester): RedirectResponse
    {
        Gate::authorize('academic-years.manage');

        $name = $semester->name;
        $this->calendarService->deleteSemester($semester, request()->user());

        return redirect()
            ->route('academic.calendar.index')
            ->with('status', "Semester {$name} berhasil dihapus.");
    }
}
