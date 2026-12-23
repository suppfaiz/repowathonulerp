<?php

namespace App\Modules\MasterDataPegawai\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataPegawai\Models\StaffMember;

class StaffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('staff.view');
    }

    public function view(User $user, StaffMember $staffMember): bool
    {
        return $user->can('staff.view');
    }

    public function create(User $user): bool
    {
        return $user->can('staff.manage');
    }

    public function update(User $user, StaffMember $staffMember): bool
    {
        return $user->can('staff.manage');
    }

    public function archive(User $user, StaffMember $staffMember): bool
    {
        return $user->can('staff.manage');
    }

    public function restore(User $user, StaffMember $staffMember): bool
    {
        return $user->can('staff.manage');
    }

    public function export(User $user): bool
    {
        return $user->can('staff.export');
    }

    public function viewPhoto(User $user, StaffMember $staffMember): bool
    {
        return $user->can('staff.view');
    }
}
