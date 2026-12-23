<?php

namespace App\Modules\TahfidzKeagamaan\Policies;

use App\Modules\CoreSystem\Models\User;

class TahfidzRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('tahfidz.view');
    }

    public function create(User $user): bool
    {
        return $user->can('tahfidz.manage');
    }
}
