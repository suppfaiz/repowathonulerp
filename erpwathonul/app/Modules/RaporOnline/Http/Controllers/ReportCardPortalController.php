<?php

namespace App\Modules\RaporOnline\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\RaporOnline\Models\ReportCard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Self-scoped and multi-child guardian report card portal exposing strictly published report cards.
 */
class ReportCardPortalController extends Controller
{
    public function myReportCards(Request $request): View
    {
        Gate::authorize('portal.report-cards.view');

        $user = $request->user();

        $students = Student::query()->forPortalUser($user)->with('educationUnit')->orderBy('full_name')->get();

        $requestedStudentPublicId = $request->string('student')->toString();
        $activeStudent = null;

        if ($requestedStudentPublicId !== '') {
            $activeStudent = $students->firstWhere('public_id', $requestedStudentPublicId);
            abort_if($activeStudent === null, 403);
        } else {
            $activeStudent = $students->first();
        }

        $publishedCards = collect();
        if ($activeStudent) {
            $publishedCards = ReportCard::query()
                ->with([
                    'academicYear',
                    'semester',
                    'educationUnit',
                    'classroom.homeroomTeacher.staffMember',
                    'subjectScores.subject',
                    'subjectScores.teacher.staffMember',
                ])
                ->published()
                ->where('student_id', $activeStudent->id)
                ->orderByDesc('academic_year_id')
                ->orderByDesc('semester_id')
                ->orderByDesc('id')
                ->get();
        }

        return view('modules.report-cards.my-report-cards', [
            'students' => $students,
            'activeStudent' => $activeStudent,
            'publishedCards' => $publishedCards,
        ]);
    }
}
