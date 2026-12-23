<?php

namespace App\Modules\RaporOnline\Http\Requests;

use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\RaporOnline\Models\ReportCard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Validates starting a shared-hosting chunked PDF batch export for an authorized classroom.
 */
class StartPdfBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || ! $user->can('report-cards.export')) {
            return false;
        }

        if (($user->hasRole('santri') || $user->hasRole('wali-santri'))
            && ! $user->hasAnyRole(['super-administrator', 'administrator-pondok', 'admin-akademik', 'pengasuh', 'kepala-sekolah', 'wali-kelas'])) {
            return false;
        }

        $classroomId = $this->integer('classroom_id');
        if ($classroomId > 0) {
            $classroom = Classroom::query()->find($classroomId);
            if ($classroom
                && $user->hasRole('wali-kelas')
                && ! $user->hasAnyRole(['super-administrator', 'administrator-pondok', 'admin-akademik', 'pengasuh', 'kepala-sekolah'])) {
                return Gate::forUser($user)->allows('verifyClassroom', [ReportCard::class, $classroom]);
            }
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'chunk_size' => ['nullable', 'integer', 'min:1', 'max:10'],
        ];
    }
}
