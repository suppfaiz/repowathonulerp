<?php

namespace App\Modules\RaporOnline\Http\Requests;

use App\Modules\RaporOnline\Models\ReportCard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Validates homeroom attendance summary, conduct evaluation, and homeroom notes prior to verification.
 */
class UpdateHomeroomReportCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ReportCard|null $reportCard */
        $reportCard = $this->route('reportCard');

        return $reportCard !== null && Gate::forUser($this->user())->allows('verify', $reportCard);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sick_days' => ['required', 'integer', 'min:0', 'max:180'],
            'excused_days' => ['required', 'integer', 'min:0', 'max:180'],
            'unexcused_days' => ['required', 'integer', 'min:0', 'max:180'],
            'conduct_grade' => ['nullable', 'string', 'max:30'],
            'conduct_notes' => ['nullable', 'string', 'max:1000'],
            'homeroom_notes' => ['nullable', 'string', 'max:1500'],
            'expected_updated_at' => ['nullable', 'string'],
        ];
    }
}
