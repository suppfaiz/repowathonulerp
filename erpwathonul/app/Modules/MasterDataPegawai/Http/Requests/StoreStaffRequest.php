<?php

namespace App\Modules\MasterDataPegawai\Http\Requests;

use App\Modules\MasterDataPegawai\Models\StaffMember;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', StaffMember::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer', 'exists:users,id', Rule::unique('staff_members', 'user_id')],
            'employee_number' => ['nullable', 'string', 'max:40', Rule::unique('staff_members', 'employee_number')],
            'full_name' => ['required', 'string', 'max:150'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'nik' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:1000'],
            'last_education' => ['nullable', 'string', 'max:100'],
            'major_field' => ['nullable', 'string', 'max:120'],
            'personnel_category' => ['required', Rule::in(array_keys(StaffMember::PERSONNEL_CATEGORIES))],
            'employment_status' => ['required', Rule::in(array_keys(StaffMember::EMPLOYMENT_STATUSES))],
            'join_date' => ['nullable', 'date'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'primary_education_unit_id' => ['nullable', 'integer', 'exists:education_units,id'],
            'nuptk' => ['nullable', 'string', 'max:30', Rule::unique('teachers', 'nuptk')],
            'teaching_specialty' => ['nullable', 'string', 'max:150'],
            'certification_status' => ['nullable', 'string', 'max:40'],
            'is_tahfidz_mentor' => ['nullable', 'boolean'],
            'department' => ['nullable', 'string', 'max:100'],
            'position_title' => ['nullable', 'string', 'max:120'],
            'work_shift' => ['nullable', 'string', 'max:40'],
        ];
    }
}
