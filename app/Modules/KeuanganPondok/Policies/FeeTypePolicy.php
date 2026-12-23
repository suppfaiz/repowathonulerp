<?php

namespace App\Modules\KeuanganPondok\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\KeuanganPondok\Models\FeeType;

/**
 * Authorizes FeeType catalog viewing and management.
 */
class FeeTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('finance.view');
    }

    public function create(User $user): bool
    {
        return $user->can('finance.manage_fees');
    }

    public function update(User $user, FeeType $feeType): bool
    {
        return $user->can('finance.manage_fees');
    }
}
