<?php

namespace App\Modules\ManajemenAkademik\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ManajemenAkademik\Http\Requests\StoreTeachingAssignmentRequest;
use App\Modules\ManajemenAkademik\Models\TeachingAssignment;
use App\Modules\ManajemenAkademik\Services\TeachingAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Manages teacher-subject assignments within classrooms and semesters.
 */
class TeachingAssignmentController extends Controller
{
    public function __construct(
        private readonly TeachingAssignmentService $assignmentService,
    ) {
    }

    public function store(StoreTeachingAssignmentRequest $request): RedirectResponse
    {
        $assignment = $this->assignmentService->assign($request->validated(), $request->user());

        return redirect()
            ->route('academic.classrooms.show', $assignment->classroom)
            ->with('status', 'Penugasan guru mengajar berhasil ditambahkan.');
    }

    public function destroy(TeachingAssignment $teachingAssignment): RedirectResponse
    {
        Gate::authorize('teaching-assignments.manage');

        $classroom = $teachingAssignment->classroom;
        $this->assignmentService->remove($teachingAssignment, request()->user());

        return redirect()
            ->route('academic.classrooms.show', $classroom)
            ->with('status', 'Penugasan guru mengajar berhasil dihapus.');
    }
}
