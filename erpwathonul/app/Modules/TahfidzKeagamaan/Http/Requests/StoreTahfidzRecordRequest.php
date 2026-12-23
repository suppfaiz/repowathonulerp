<?php

namespace App\Modules\TahfidzKeagamaan\Http\Requests;

use App\Modules\TahfidzKeagamaan\Models\TahfidzRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTahfidzRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('tahfidz.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'record_date' => ['required', 'date'],
            'record_type' => ['required', Rule::in(TahfidzRecord::RECORD_TYPES)],
            'juz_number' => ['required', 'integer', 'between:1,30'],
            'surah_name' => ['required', 'string', 'max:80'],
            'ayah_start' => ['required', 'integer', 'min:1'],
            'ayah_end' => ['required', 'integer', 'gte:ayah_start'],
            'quality_grade' => ['required', Rule::in(TahfidzRecord::QUALITY_GRADES)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
