<?php

namespace App\Modules\PpdbOnline\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creating and updating PPDB admission waves with valid date bounds.
 */
class StorePpdbWaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('ppdb.waves.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $wave = $this->route('ppdbWave');
        $waveId = is_object($wave) ? $wave->id : null;

        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'code' => ['required', 'string', 'max:40', Rule::unique('ppdb_waves', 'code')->ignore($waveId)],
            'name' => ['required', 'string', 'max:140'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'registration_fee' => ['nullable', 'numeric', 'min:0'],
            'requirements_summary' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'expected_updated_at' => ['nullable', 'string'],
        ];
    }
}
