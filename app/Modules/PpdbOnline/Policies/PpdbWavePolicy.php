<?php

namespace App\Modules\PpdbOnline\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\PpdbOnline\Models\PpdbWave;

class PpdbWavePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ppdb.waves.view');
    }

    public function manage(User $user, ?PpdbWave $wave = null): bool
    {
        return $user->can('ppdb.waves.manage');
    }
}
