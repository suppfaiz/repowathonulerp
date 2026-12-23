<?php

namespace App\Modules\SystemSettingsAudit\Http\Requests;

use App\Modules\SystemSettingsAudit\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Setting::class) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pondok_name' => ['required', 'string', 'max:150'],
            'pondok_short_name' => ['required', 'string', 'max:60'],
            'pondok_address' => ['required', 'string', 'max:500'],
            'pondok_phone' => ['required', 'string', 'max:40'],
            'pondok_email' => ['required', 'email:rfc', 'max:190'],
            'pondok_motto' => ['nullable', 'string', 'max:255'],
            'pondok_pengasuh_name' => ['required', 'string', 'max:150'],
            'pondok_pengasuh_greeting' => ['nullable', 'string', 'max:1000'],
            'pondok_timezone' => ['required', 'timezone:all'],
            'pondok_locale' => ['required', 'string', Rule::in(['id', 'en'])],
            'security_session_timeout_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'security_admin_mfa_policy' => ['required', 'string', Rule::in(['optional', 'required_for_admins', 'required_for_all'])],
            'backup_enabled' => ['nullable', 'boolean'],
            'backup_retention_days' => ['required', 'integer', 'min:1', 'max:365'],
            'backup_schedule_time' => ['required', 'date_format:H:i'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
            'logo' => ['prohibited_if:remove_logo,1', 'nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'favicon' => ['prohibited_if:remove_favicon,1', 'nullable', 'file', 'mimes:png,ico', 'max:512'],
            'expected_updated_at' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'logo.prohibited_if' => 'Pilih unggah atau hapus logo, salah satu saja.',
            'favicon.prohibited_if' => 'Pilih unggah atau hapus favicon, salah satu saja.',
            'logo.mimes' => 'Gunakan gambar PNG, JPG, atau WebP.',
            'favicon.mimes' => 'Gunakan favicon PNG atau ICO.',
            'backup_schedule_time.date_format' => 'Masukkan waktu dengan format jam dan menit.',
            'pondok_email.email' => 'Email resmi tidak valid.',
        ];
    }
}
