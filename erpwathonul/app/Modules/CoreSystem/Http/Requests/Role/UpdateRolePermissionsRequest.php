<?php

namespace App\Modules\CoreSystem\Http\Requests\Role;

use App\Modules\CoreSystem\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRolePermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->route('role');

        if ($this->routeIs('system.roles.store')) {
            return $this->user()?->can('create', Role::class) === true;
        }

        return $role instanceof Role && $this->user()?->can('update', $role) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $role = $this->route('role');
        $fields = [];
        if (! $role?->is_system) {
            $fields['name'] = ['required', 'string', 'max:120', Rule::unique('roles', 'name')->ignore($role?->id)];
            $fields['description'] = ['nullable', 'string', 'max:255'];
        }
        if (! $role) {
            $fields['slug'] = ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'unique:roles,slug'];
        }

        return $fields + [
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', Rule::exists('permissions', 'id')->where(
                fn ($query) => $role?->isPortalRole()
                    ? $query->whereIn('slug', Role::PORTAL_PERMISSIONS)
                    : $query->where('slug', 'not like', 'portal.%')
            )],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Nama peran sudah digunakan.',
            'slug.unique' => 'Kode peran sudah digunakan.',
            'slug.regex' => 'Gunakan huruf kecil, angka, dan tanda hubung di antara kata.',
            'permissions.*.exists' => 'Izin tidak tersedia untuk peran ini.',
        ];
    }
}
