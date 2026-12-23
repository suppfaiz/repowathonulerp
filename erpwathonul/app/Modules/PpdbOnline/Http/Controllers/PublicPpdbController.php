<?php

namespace App\Modules\PpdbOnline\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\PpdbOnline\Http\Requests\CheckPpdbStatusRequest;
use App\Modules\PpdbOnline\Http\Requests\ReuploadPpdbDocumentsRequest;
use App\Modules\PpdbOnline\Http\Requests\SubmitPpdbApplicationRequest;
use App\Modules\PpdbOnline\Models\PpdbApplicant;
use App\Modules\PpdbOnline\Services\PpdbPublicRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Handles public PPDB Online landing, registration submission, receipt view, status lookup, and revisions.
 */
class PublicPpdbController extends Controller
{
    public function __construct(
        private readonly PpdbPublicRegistrationService $registrationService,
    ) {
    }

    public function landing(): View
    {
        return view('modules.ppdb.public.landing', $this->registrationService->registrationOverview());
    }

    public function form(): View
    {
        return view('modules.ppdb.public.register', $this->registrationService->registrationOverview());
    }

    public function submit(SubmitPpdbApplicationRequest $request): RedirectResponse
    {
        $files = $request->file('documents', []);

        $result = $this->registrationService->submitApplication(
            $request->validated(),
            is_array($files) ? $files : [],
        );

        $applicant = $result['applicant'];

        $request->session()->forget('ppdb_tracked_public_id');

        session([
            'ppdb_receipt' => [
                'registration_number' => $applicant->registration_number,
                'tracking_pin' => $result['tracking_pin'],
                'full_name' => $applicant->full_name,
                'unit_name' => $applicant->educationUnit?->name,
                'wave_name' => $applicant->wave?->name,
                'submitted_at' => $applicant->submitted_at?->format('d M Y H:i'),
            ],
        ]);

        return redirect()->route('ppdb.public.receipt');
    }

    public function receipt(Request $request): Response|RedirectResponse
    {
        $receipt = $request->session()->get('ppdb_receipt');
        if (! is_array($receipt)) {
            return redirect()->route('ppdb.public.landing');
        }

        return response()->view('modules.ppdb.public.receipt', [
            'receipt' => $receipt,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function statusForm(Request $request): Response
    {
        $trackedPublicId = $request->session()->get('ppdb_tracked_public_id');
        $trackedApplicant = is_string($trackedPublicId) && $trackedPublicId !== ''
            ? PpdbApplicant::query()->with(['wave', 'educationUnit', 'documents'])->where('public_id', $trackedPublicId)->first()
            : null;

        return response()->view('modules.ppdb.public.status', [
            'applicant' => $trackedApplicant,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function endSession(Request $request): RedirectResponse
    {
        $request->session()->forget(['ppdb_tracked_public_id', 'ppdb_receipt']);

        return redirect()->route('ppdb.public.landing');
    }

    public function checkStatus(CheckPpdbStatusRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $applicant = $this->registrationService->verifyTrackingCredentials(
            $validated['registration_number'],
            $validated['tracking_pin'],
        );

        if (! $applicant) {
            $request->session()->forget('ppdb_tracked_public_id');

            return redirect()
                ->route('ppdb.public.status')
                ->withInput($request->only('registration_number'))
                ->withErrors(['lookup' => 'Nomor registrasi atau kode pelacakan (PIN) tidak cocok.']);
        }

        $request->session()->put('ppdb_tracked_public_id', $applicant->public_id);

        return redirect()->route('ppdb.public.status');
    }

    public function reuploadDocuments(ReuploadPpdbDocumentsRequest $request): RedirectResponse
    {
        $trackedPublicId = (string) $request->session()->get('ppdb_tracked_public_id', '');
        $applicant = PpdbApplicant::query()->where('public_id', $trackedPublicId)->firstOrFail();

        $files = $request->file('documents', []);
        $this->registrationService->reuploadRevisionDocuments(
            $applicant,
            is_array($files) ? $files : [],
        );

        return redirect()
            ->route('ppdb.public.status')
            ->with('status', 'Berkas perbaikan berhasil diunggah dan status pendaftaran kembali antre untuk diperiksa panitia.');
    }
}
