<?php

namespace App\Modules\PortalSantriWali\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AbsensiPerizinan\Models\StudentAttendance;
use App\Modules\AbsensiPerizinan\Models\StudentPermission;
use App\Modules\CoreSystem\Models\User;
use App\Modules\KeuanganPondok\Models\PaymentTransaction;
use App\Modules\KeuanganPondok\Models\StudentInvoice;
use App\Modules\KeuanganPondok\Services\FinanceReceiptPdfService;
use App\Modules\ManajemenAsrama\Models\DormitoryPlacement;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\TahfidzKeagamaan\Models\TahfidzRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Read-only anti-IDOR operational portal for Santri and multi-child Wali Santri.
 */
class PortalOperasionalController extends Controller
{
    public function __construct(
        private readonly FinanceReceiptPdfService $receiptPdfService,
    ) {
    }

    public function profiles(Request $request): View
    {
        Gate::authorize('portal.students.view');
        $students = $this->resolveAuthorizedStudents($request->user());
        if ($request->user()->can('portal.documents.view')) {
            $students->load(['documents' => fn ($query) => $query->where('is_guardian_visible', true)]);
        }

        return view('modules.portal.profiles', compact('students'));
    }

    public function billing(Request $request): View
    {
        Gate::authorize('portal.operational.view');
        abort_unless($request->user()->hasRole('wali-santri'), 403);

        [$authorizedStudents, $selectedStudent] = $this->studentSelection($request);
        $invoices = null;
        $balance = 0;
        if ($selectedStudent) {
            $query = $this->invoicesFor($selectedStudent);
            $balance = (float) (clone $query)->whereIn('status', [StudentInvoice::STATUS_UNPAID, StudentInvoice::STATUS_PARTIAL])
                ->selectRaw('SUM(net_amount - paid_amount) as balance')->value('balance');
            $invoices = $query->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [StudentInvoice::STATUS_PAID])
                ->orderBy('due_date')->orderByDesc('id')->paginate(10)->appends(['student' => $selectedStudent->public_id]);
        }

        return view('modules.portal.billing', compact('authorizedStudents', 'selectedStudent', 'invoices', 'balance'));
    }

    /** @return array{Collection<int, Student>, ?Student} */
    private function studentSelection(Request $request): array
    {
        $students = $this->resolveAuthorizedStudents($request->user());
        $id = $request->string('student')->trim()->toString();
        $student = $id === '' ? $students->first() : $students->firstWhere('public_id', $id);
        abort_if($id !== '' && ! $student, 403, 'Anda tidak berhak melihat data santri lain.');

        return [$students, $student];
    }

    private function invoicesFor(Student $student): Builder
    {
        return StudentInvoice::query()
            ->with(['feeType', 'latestTransfer', 'payments' => fn ($q) => $q->where('status', PaymentTransaction::STATUS_VALID)])
            ->where('student_id', $student->id)
            ->where('status', '!=', StudentInvoice::STATUS_VOID);
    }

    public function index(Request $request): View
    {
        Gate::authorize('portal.operational.view');
        [$authorizedStudents, $selectedStudent] = $this->studentSelection($request);

        $invoices = collect();
        $activePlacement = null;
        $permissions = collect();
        $attendanceSummary = collect();
        $tahfidzRecords = collect();

        if ($selectedStudent) {
            $invoices = $this->invoicesFor($selectedStudent)
                ->latest('due_date')
                ->limit(15)
                ->get();

            $activePlacement = DormitoryPlacement::query()
                ->with(['room.building', 'room.musyrif'])
                ->where('student_id', $selectedStudent->id)
                ->where('status', DormitoryPlacement::STATUS_ACTIVE)
                ->first();

            $permissions = StudentPermission::query()
                ->where('student_id', $selectedStudent->id)
                ->latest('departure_at')
                ->limit(10)
                ->get();

            $attendanceSummary = StudentAttendance::query()
                ->where('student_id', $selectedStudent->id)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $tahfidzRecords = TahfidzRecord::query()
                ->with('mentor')
                ->where('student_id', $selectedStudent->id)
                ->latest('record_date')
                ->limit(15)
                ->get();
        }

        return view('modules.portal.operational', [
            'authorizedStudents' => $authorizedStudents,
            'selectedStudent' => $selectedStudent,
            'invoices' => $invoices,
            'activePlacement' => $activePlacement,
            'permissions' => $permissions,
            'attendanceSummary' => $attendanceSummary,
            'tahfidzRecords' => $tahfidzRecords,
        ]);
    }

    public function downloadReceipt(PaymentTransaction $paymentTransaction): Response
    {
        Gate::authorize('portal.operational.view');
        Gate::authorize('view', $paymentTransaction);

        /** @var User $user */
        $user = Auth::user();
        $authorizedStudentIds = $this->resolveAuthorizedStudents($user)->pluck('id')->all();

        if (! in_array((int) $paymentTransaction->student_id, $authorizedStudentIds, true)) {
            abort(403, 'Anda tidak berhak mengunduh kuitansi pembayaran santri lain.');
        }

        return $this->receiptPdfService->stream($paymentTransaction, $user);
    }

    /**
     * @return Collection<int, Student>
     */
    private function resolveAuthorizedStudents(User $user): Collection
    {
        return Student::query()->forPortalUser($user)->with('educationUnit')->orderBy('full_name')->get();
    }
}
