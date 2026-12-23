<?php

namespace App\Modules\MasterDataSantri\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataPegawai\Models\StaffMember;
use App\Modules\MasterDataSantri\Models\PersonDocument;
use App\Modules\MasterDataSantri\Models\Student;
use Illuminate\Database\Eloquent\Model;

class PersonDocumentPolicy
{
    /**
     * Institutional roles allowed to access internal (non-guardian-visible) documents.
     *
     * @var list<string>
     */
    private const STAFF_SCOPED_ROLES = [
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

    public function view(User $user, PersonDocument $document): bool
    {
        $owner = $document->documentable;
        if (! $user->can('documents.view')) {
            return $user->can('portal.documents.view') && $document->is_guardian_visible
                && $owner instanceof Student && Student::query()->forPortalUser($user)->whereKey($owner->id)->exists();
        }

        if ($owner instanceof Student) {
            if (! $user->can('view', $owner)) {
                return false;
            }

            if ($user->hasAnyRole(self::STAFF_SCOPED_ROLES)) {
                return true;
            }

            return $document->is_guardian_visible;
        }

        if (class_exists(StaffMember::class) && $owner instanceof StaffMember) {
            return $user->can('view', $owner);
        }

        return false;
    }

    public function manage(User $user): bool
    {
        return $user->can('documents.manage');
    }

    public function createForOwner(User $user, Model $owner): bool
    {
        if (! $user->can('documents.manage')) {
            return false;
        }

        if ($owner instanceof Student) {
            return $user->can('view', $owner);
        }

        if (class_exists(StaffMember::class) && $owner instanceof StaffMember) {
            return $user->can('view', $owner);
        }

        return false;
    }

    public function delete(User $user, PersonDocument $document): bool
    {
        return $user->can('documents.manage');
    }
}
