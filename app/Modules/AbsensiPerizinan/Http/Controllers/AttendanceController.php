<?php

namespace App\Modules\AbsensiPerizinan\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AbsensiPerizinan\Http\Requests\StoreAttendanceBatchRequest;
use App\Modules\AbsensiPerizinan\Models\StudentAttendance;
use App\Modules\AbsensiPerizinan\Services\AttendanceService;
use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Manages daily and session student attendance sheets.
 */
class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', StudentAttendance::class);

        $selectedDate = $request->string('date')->toString() ?: now()->toDateString();
        $sessionType = $request->string('session_type')->toString() ?: 'harian';
        $scopeKey = $request->string('scope_key')->toString() ?: 'pondok';

        $students = Student::query()
            ->with('educationUnit')
            ->where('status', 'aktif')
            ->orderBy('full_name')
            ->paginate(25)
            ->withQueryString();

        $existingByStudent = StudentAttendance::query()
            ->whereDate('attendance_date', $selectedDate)
            ->where('session_type', $sessionType)
            ->where('scope_key', $scopeKey)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        $summary = StudentAttendance::query()
            ->whereDate('attendance_date', $selectedDate)
            ->where('session_type', $sessionType)
            ->where('scope_key', $scopeKey)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('modules.attendance.index', [
            'students' => $students,
            'existingByStudent' => $existingByStudent,
            'summary' => $summary,
            'selectedDate' => $selectedDate,
            'sessionType' => $sessionType,
            'scopeKey' => $scopeKey,
            'sessionTypes' => StudentAttendance::SESSION_TYPES,
            'statuses' => StudentAttendance::STATUSES,
        ]);
    }

    public function store(StoreAttendanceBatchRequest $request): RedirectResponse
    {
        Gate::authorize('manage', StudentAttendance::class);

        /** @var User $actor */
        $actor = Auth::user();
        $validated = $request->validated();

        $saved = $this->attendanceService->saveBatch(
            attendanceDate: (string) $validated['attendance_date'],
            sessionType: (string) $validated['session_type'],
            scopeKey: (string) $validated['scope_key'],
            records: $validated['records'],
            actor: $actor,
        );

        return redirect()->route('attendance.index', [
            'date' => $validated['attendance_date'],
            'session_type' => $validated['session_type'],
            'scope_key' => $validated['scope_key'],
        ])->with('status', "{$saved} data absensi santri berhasil disimpan tanpa duplikasi.");
    }
}
