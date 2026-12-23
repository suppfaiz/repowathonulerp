<?php

namespace App\Modules\RaporOnline\Services;

use App\Modules\RaporOnline\Models\ReportCard;

/**
 * Verifies cryptographic report card QR tokens and returns strictly non-sensitive validity metadata.
 */
class ReportCardVerificationService
{
    /**
     * @return array<string, mixed>
     */
    public function verifyToken(string $token): array
    {
        $cleanToken = strtolower(trim($token));
        if ($cleanToken === '' || strlen($cleanToken) < 16) {
            return ['valid' => false];
        }

        $card = ReportCard::query()
            ->with(['student', 'educationUnit', 'classroom', 'academicYear', 'semester', 'finalizer', 'approver'])
            ->where('verification_token', $cleanToken)
            ->first();

        if (! $card || ! $card->isLocked()) {
            return ['valid' => false];
        }

        $signatory = $card->finalizer?->name ?? $card->approver?->name ?? 'Pimpinan Pondok / Kepala Madrasah';

        return [
            'valid' => true,
            'document_number' => $card->document_number,
            'student_name' => $card->student?->full_name ?? '-',
            'masked_nis' => $this->maskNis((string) ($card->student?->nis ?? '')),
            'education_unit' => $card->educationUnit?->name ?? '-',
            'classroom' => $card->classroom?->name ?? '-',
            'academic_year' => $card->academicYear?->name ?? '-',
            'semester' => $card->semester?->name ?? '-',
            'status_label' => $card->statusLabel(),
            'finalized_at' => $card->finalized_at?->format('d M Y H:i'),
            'revision_number' => (int) $card->revision_number,
            'last_revised_at' => $card->last_revised_at?->format('d M Y H:i'),
            'signatory_name' => $signatory,
        ];
    }

    private function maskNis(string $nis): string
    {
        $length = strlen($nis);
        if ($length <= 4) {
            return str_repeat('*', max(4, $length));
        }

        $prefix = substr($nis, 0, 4);
        $suffix = substr($nis, -2);
        $maskedLength = max(2, $length - 6);

        return $prefix.str_repeat('*', $maskedLength).$suffix;
    }
}
