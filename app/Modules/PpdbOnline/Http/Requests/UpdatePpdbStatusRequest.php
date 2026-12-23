<?php

namespace App\Modules\PpdbOnline\Http\Requests;

use App\Modules\PpdbOnline\Models\PpdbApplicant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates PPDB committee verification and admission selection status updates.
 */
class UpdatePpdbStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $targetStatus = (string) $this->input('status', '');
        if (in_array($targetStatus, [
            PpdbApplicant::STATUS_ACCEPTED,
            PpdbApplicant::STATUS_WAITLISTED,
            PpdbApplicant::STATUS_REJECTED,
        ], true)) {
            return $user->can('ppdb.applicants.decide');
        }

        return $user->can('ppdb.applicants.verify') || $user->can('ppdb.applicants.decide');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in([
                PpdbApplicant::STATUS_PENDING,
                PpdbApplicant::STATUS_NEEDS_REVISION,
                PpdbApplicant::STATUS_VERIFIED,
                PpdbApplicant::STATUS_ACCEPTED,
                PpdbApplicant::STATUS_WAITLISTED,
                PpdbApplicant::STATUS_REJECTED,
            ])],
            'review_notes' => ['nullable', 'string', 'max:2000'],
            'document_decisions' => ['nullable', 'array'],
            'document_decisions.*' => ['nullable', 'string', Rule::in(['pending', 'approved', 'rejected'])],
            'expected_updated_at' => ['nullable', 'string'],
        ];
    }
}
