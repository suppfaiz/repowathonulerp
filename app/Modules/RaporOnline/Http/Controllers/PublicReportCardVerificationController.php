<?php

namespace App\Modules\RaporOnline\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\RaporOnline\Services\ReportCardVerificationService;
use Illuminate\View\View;

/**
 * Unauthenticated rate-limited endpoint exposing limited authenticity metadata for QR verification.
 */
class PublicReportCardVerificationController extends Controller
{
    public function __construct(
        private readonly ReportCardVerificationService $verificationService,
    ) {
    }

    public function show(string $token): View
    {
        return view('modules.report-cards.verify-public', [
            'verification' => $this->verificationService->verifyToken($token),
        ]);
    }
}
