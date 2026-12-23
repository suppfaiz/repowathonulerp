<?php

namespace App\Modules\RaporOnline\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\RaporOnline\Models\ReportCard;

/**
 * Enforces sequential role permissions, homeroom scoping, and strict portal anti-IDOR ownership on report cards.
 */
class ReportCardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('report-cards.view');
    }

    public function view(User $user, ReportCard $reportCard): bool
    {
        if (! $user->can('report-cards.view')) {
            return $this->ownsPublishedReportCard($user, $reportCard);
        }

        if ($this->isPortalRoleOnly($user)) {
            return $this->ownsPublishedReportCard($user, $reportCard);
        }

        if ($this->isAdministrativeOrLeadership($user)) {
            return true;
        }

        if ($user->hasRole('wali-kelas')) {
            return $this->isHomeroomOwner($user, $reportCard->classroom);
        }

        return false;
    }

    public function verify(User $user, ReportCard $reportCard): bool
    {
        if (! $user->can('report-cards.verify')) {
            return false;
        }

        if ($this->hasUnscopedAcademicAdminAccess($user)) {
            return true;
        }

        return $this->isHomeroomOwner($user, $reportCard->classroom);
    }

    public function verifyClassroom(User $user, Classroom $classroom): bool
    {
        if (! $user->can('report-cards.verify')) {
            return false;
        }

        if ($this->hasUnscopedAcademicAdminAccess($user)) {
            return true;
        }

        return $this->isHomeroomOwner($user, $classroom);
    }

    public function returnToDraft(User $user, ReportCard $reportCard): bool
    {
        if ($user->can('report-cards.approve')) {
            return true;
        }

        return $this->verify($user, $reportCard);
    }

    public function approve(User $user, ?ReportCard $reportCard = null): bool
    {
        return $user->can('report-cards.approve');
    }

    public function finalize(User $user, ?ReportCard $reportCard = null): bool
    {
        return $user->can('report-cards.finalize');
    }

    public function publish(User $user, ?ReportCard $reportCard = null): bool
    {
        return $user->can('report-cards.publish');
    }

    public function revise(User $user, ReportCard $reportCard): bool
    {
        return $user->can('report-cards.revise') && $reportCard->isLocked();
    }

    public function exportPdf(User $user, ReportCard $reportCard): bool
    {
        if (! $user->can('report-cards.export')) {
            return $user->can('portal.report-cards.export') && $this->ownsPublishedReportCard($user, $reportCard);
        }

        if ($this->isPortalRoleOnly($user)) {
            return $this->ownsPublishedReportCard($user, $reportCard);
        }

        if ($this->isAdministrativeOrLeadership($user)) {
            return true;
        }

        if ($user->hasRole('wali-kelas')) {
            return $this->isHomeroomOwner($user, $reportCard->classroom);
        }

        return false;
    }

    private function hasUnscopedAcademicAdminAccess(User $user): bool
    {
        return $user->hasAnyRole(['super-administrator', 'administrator-pondok', 'admin-akademik']);
    }

    private function isAdministrativeOrLeadership(User $user): bool
    {
        return $user->hasAnyRole([
            'super-administrator',
            'administrator-pondok',
            'admin-akademik',
            'pengasuh',
            'kepala-sekolah',
        ]);
    }

    private function isPortalRoleOnly(User $user): bool
    {
        return ($user->hasRole('santri') || $user->hasRole('wali-santri'))
            && ! $this->isAdministrativeOrLeadership($user)
            && ! $user->hasRole('wali-kelas');
    }

    private function isHomeroomOwner(User $user, ?Classroom $classroom): bool
    {
        if (! $classroom) {
            return false;
        }

        $classroom->loadMissing('homeroomTeacher.staffMember');

        return $classroom->homeroomTeacher?->staffMember?->user_id === $user->id;
    }

    private function ownsPublishedReportCard(User $user, ReportCard $reportCard): bool
    {
        if ($reportCard->status !== ReportCard::STATUS_PUBLISHED) {
            return false;
        }

        return $user->can('portal.report-cards.view')
            && $reportCard->student()->forPortalUser($user)->exists();
    }
}
