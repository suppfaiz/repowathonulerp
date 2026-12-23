<?php

namespace App\Modules\KeuanganPondok\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\KeuanganPondok\Models\PaymentTransaction;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Streams lightweight official A5/A4 DomPDF payment receipts.
 */
class FinanceReceiptPdfService
{
    public function __construct(
        private readonly SettingService $settingService,
        private readonly PrivateStorageService $privateStorageService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function renderPdfBinary(PaymentTransaction $payment): string
    {
        $payment->loadMissing([
            'student.educationUnit',
            'invoice.feeType',
            'invoice.academicYear',
            'receiver',
        ]);

        $timezone = (string) $this->settingService->get('pondok.timezone', 'Asia/Jakarta');

        $pdf = Pdf::loadView('modules.finance.pdf.receipt', [
            'payment' => $payment,
            'pondokName' => (string) $this->settingService->get('pondok.name', 'Pondok Pesantren'),
            'pondokAddress' => (string) $this->settingService->get('pondok.address', ''),
            'logoDataUri' => $this->privateStorageService->readPrivateAsDataUri($this->settingService->get('branding.logo_path')),
            'printedAt' => now()->timezone($timezone)->format('d M Y H:i').' WIB',
        ])->setPaper('a4', 'portrait');

        return $pdf->output();
    }

    public function stream(PaymentTransaction $payment, User $actor): Response
    {
        $binary = $this->renderPdfBinary($payment);
        $payment->loadMissing('student');

        $this->auditLogService->record(
            event: 'finance.receipt_downloaded',
            module: 'finance',
            description: "Mengunduh kuitansi PDF {$payment->receipt_number} untuk {$payment->student?->full_name}.",
            actor: $actor,
            auditableType: PaymentTransaction::class,
            auditableId: $payment->public_id,
        );

        $filename = 'kuitansi-'.strtolower(str_replace(['/', ' '], '-', $payment->receipt_number)).'.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }
}
