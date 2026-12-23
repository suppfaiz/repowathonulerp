<?php

namespace App\Modules\MasterDataSantri\Http\Requests\Guardian;

use App\Modules\MasterDataSantri\Models\Guardian;
use Illuminate\Validation\Rule;

class UpdateGuardianRequest extends StoreGuardianRequest
{
    public function authorize(): bool
    {
        $guardian = $this->route('guardian');

        return $guardian instanceof Guardian
            && ($this->user()?->can('update', $guardian) ?? false);
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id'), Rule::unique('guardians', 'user_id')->ignore($this->route('guardian')->id)],
            'expected_updated_at' => ['nullable', 'string'],
        ];
    }
}
