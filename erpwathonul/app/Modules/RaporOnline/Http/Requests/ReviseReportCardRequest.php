<?php

namespace App\Modules\RaporOnline\Http\Requests;

use App\Modules\RaporOnline\Models\ReportCard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Validates audited post-finalization report card score revisions with mandatory reason.
 */
class ReviseReportCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ReportCard|null $reportCard */
        $reportCard = $this->route('reportCard');

        return $reportCard !== null && Gate::forUser($this->user())->allows('revise', $reportCard);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'subject_score_id' => ['required', 'integer', 'exists:subject_scores,id'],
            'assessment_component_id' => ['required', 'integer', 'exists:assessment_components,id'],
            'new_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'expected_updated_at' => ['nullable', 'string'],
        ];
    }
}
