<?php

namespace App\Modules\RaporOnline\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Renders individual report card PDFs via DomPDF with pure-PHP embedded verification QR codes.
 */
class ReportCardPdfService
{
    public function __construct(
        private readonly SettingService $settingService,
        private readonly PrivateStorageService $privateStorageService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function renderPdfBinary(ReportCard $reportCard): string
    {
        $reportCard->loadMissing([
            'student',
            'educationUnit',
            'academicYear',
            'semester',
            'classroom.homeroomTeacher.staffMember',
            'gradingScheme',
            'subjectScores.subject',
            'subjectScores.teacher.staffMember',
            'verifier',
            'approver',
            'finalizer',
        ]);

        $isOfficial = $reportCard->isLocked();
        $qrDataUri = $isOfficial && ! empty($reportCard->verification_token)
            ? $this->buildQrDataUri(route('report-cards.verify-qr', ['token' => $reportCard->verification_token]))
            : null;

        $timezone = (string) $this->settingService->get('pondok.timezone', 'Asia/Jakarta');

        $pdf = Pdf::loadView('modules.report-cards.pdf.report-card', [
            'reportCard' => $reportCard,
            'isOfficial' => $isOfficial,
            'qrDataUri' => $qrDataUri,
            'pondokName' => (string) $this->settingService->get('pondok.name', 'Pondok Pesantren'),
            'pondokAddress' => (string) $this->settingService->get('pondok.address', ''),
            'logoDataUri' => $this->privateStorageService->readPrivateAsDataUri($this->settingService->get('branding.logo_path')),
            'printedAt' => now()->timezone($timezone)->format('d M Y H:i').' WIB',
        ])->setPaper('a4', 'portrait');

        return $pdf->output();
    }

    public function streamSingle(ReportCard $reportCard, User $actor): Response
    {
        if ($reportCard->status === ReportCard::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Rapor berstatus Draft Nilai belum dapat dicetak. Selesaikan Verifikasi Wali Kelas terlebih dahulu.',
            ]);
        }

        $binary = $this->renderPdfBinary($reportCard);
        $reportCard->loadMissing('student');

        $this->auditLogService->record(
            event: 'report_card.pdf_downloaded',
            module: 'report-cards',
            description: "Mengunduh PDF rapor {$reportCard->student?->full_name} ({$reportCard->statusLabel()})",
            actor: $actor,
            auditableType: ReportCard::class,
            auditableId: (string) $reportCard->id,
        );

        $safeNis = preg_replace('/[^A-Za-z0-9\-]/', '', (string) ($reportCard->student?->nis ?? $reportCard->public_id));
        $filename = "rapor-{$safeNis}-{$reportCard->public_id}.pdf";

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    private function buildQrDataUri(string $url): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(110, 1),
            new SvgImageBackEnd(),
        );
        $svg = (new Writer($renderer))->writeString($url);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
