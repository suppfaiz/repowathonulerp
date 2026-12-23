<?php

namespace App\Modules\RaporOnline\Http\Requests;

use App\Modules\ManajemenAkademik\Models\TeachingAssignment;
use App\Modules\RaporOnline\Models\SubjectScore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Validates assignment-scoped teacher grade submissions with strict 0-100 component score bounds.
 */
class SaveSubjectScoresRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var TeachingAssignment|null $assignment */
        $assignment = $this->route('teachingAssignment');
        if (! $assignment) {
            return false;
        }

        return Gate::forUser($this->user())->allows('enterForAssignment', [SubjectScore::class, $assignment]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'expected_updated_at' => ['nullable', 'string'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.student_enrollment_id' => ['required', 'integer', 'exists:student_enrollments,id'],
            'rows.*.competency_notes' => ['nullable', 'string', 'max:1000'],
            'rows.*.scores' => ['required', 'array', 'min:1'],
            'rows.*.scores.*' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
