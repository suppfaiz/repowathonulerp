<?php

namespace App\Modules\MasterDataSantri\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\Student;

class StudentPolicy
{
    /**
     * Institutional roles permitted to browse student directories pondok-wide.
     *
     * @var list<string>
     */
    private const BROAD_ACCESS_ROLES = [
        'super-administrator',
        'administrator-pondok',
        'pengasuh',
        'kepala-sekolah',
        'admin-akademik',
        'guru-ustaz',
        'wali-kelas',
        'bendahara',
        'pengurus-asrama',
    ];

    public function viewAny(User $user): bool
    {
        return $user->can('students.view');
    }

    public function view(User $user, Student $student): bool
    {
        if (! $user->can('students.view')) {
            return $user->can('portal.students.view')
                && Student::query()->forPortalUser($user)->whereKey($student->id)->exists();
        }

        if ($this->hasBroadAccess($user)) {
            return true;
        }

        if ($student->user_id !== null && $student->user_id === $user->id) {
            return true;
        }

        if ($user->hasRole('wali-santri')) {
            return $student->guardians()
                ->where('user_id', $user->id)
                ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('students.create');
    }

    public function update(User $user, Student $student): bool
    {
        return $user->can('students.update');
    }

    public function archive(User $user, Student $student): bool
    {
        return $user->can('students.archive');
    }

    public function restore(User $user, Student $student): bool
    {
        return $user->can('students.archive');
    }

    public function import(User $user): bool
    {
        return $user->can('students.import');
    }

    public function export(User $user): bool
    {
        return $user->can('students.export');
    }

    public function exportBiodata(User $user, Student $student): bool
    {
        return $user->can('students.export') && $this->view($user, $student);
    }

    public function viewPhoto(User $user, Student $student): bool
    {
        return $this->view($user, $student);
    }

    public function hasBroadAccess(User $user): bool
    {
        $user->loadMissing('roles');

        return $user->isSuperAdmin() || $user->hasAnyRole(self::BROAD_ACCESS_ROLES);
    }
}
