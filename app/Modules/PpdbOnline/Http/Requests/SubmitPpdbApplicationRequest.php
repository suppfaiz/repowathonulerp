<?php

namespace App\Modules\PpdbOnline\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates public online PPDB student & guardian application submissions and required documents.
 */
class SubmitPpdbApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'website_hp' => ['nullable', 'max:0'],
            'education_unit_id' => ['required', 'integer', Rule::exists('education_units', 'id')->where('is_active', true)],
            'full_name' => ['required', 'string', 'max:160'],
            'nickname' => ['nullable', 'string', 'max:80'],
            'nik' => ['nullable', 'string', 'max:32'],
            'nisn' => ['nullable', 'string', 'max:32'],
            'gender' => ['required', 'string', Rule::in(['L', 'P'])],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:today'],
            'child_order' => ['nullable', 'integer', 'min:1', 'max:30'],
            'siblings_count' => ['nullable', 'integer', 'min:1', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:160'],
            'address_line' => ['required', 'string', 'max:1000'],
            'rt_rw' => ['nullable', 'string', 'max:20'],
            'village' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:15'],
            'previous_school_name' => ['nullable', 'string', 'max:160'],
            'previous_school_year' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'guardian_name' => ['required', 'string', 'max:160'],
            'guardian_relationship' => ['required', 'string', Rule::in(['ayah', 'ibu', 'wali', 'saudara'])],
            'guardian_nik' => ['nullable', 'string', 'max:32'],
            'guardian_phone' => ['required', 'string', 'max:30'],
            'guardian_email' => ['nullable', 'email', 'max:160'],
            'guardian_occupation' => ['nullable', 'string', 'max:100'],
            'guardian_address_line' => ['nullable', 'string', 'max:1000'],
            'documents' => ['required', 'array'],
            'documents.kk' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'documents.akta_kelahiran' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'documents.pas_foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'documents.ijazah' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'documents.ktp_wali' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'education_unit_id.exists' => 'Pilih unit pendidikan yang masih aktif.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'documents.*.max' => 'Ukuran berkas melebihi batas yang diizinkan.',
            'documents.*.mimes' => 'Format berkas tidak sesuai. Periksa jenis berkas yang diizinkan.',
            'website_hp.max' => 'Pengiriman formulir ditolak oleh validasi keamanan.',
            'documents.kk.required' => 'Unggahan Kartu Keluarga (KK) wajib dilampirkan.',
            'documents.akta_kelahiran.required' => 'Unggahan Akta Kelahiran wajib dilampirkan.',
        ];
    }
}
