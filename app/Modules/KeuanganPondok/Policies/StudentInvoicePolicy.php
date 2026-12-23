<?php

namespace App\Modules\KeuanganPondok\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\KeuanganPondok\Models\StudentInvoice;

/**
 * Authorizes StudentInvoice viewing, generation, payment collection, and voids.
 */
class StudentInvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('finance.view');
    }

    public function view(User $user, StudentInvoice $studentInvoice): bool
    {
        if ($user->can('finance.view')) {
            return true;
        }

        if ($user->can('portal.operational.view')) {
            return $this->belongsToPortalUser($user, $studentInvoice->student_id);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('finance.manage_fees');
    }

    public function collectPayment(User $user, StudentInvoice $studentInvoice): bool
    {
        return $user->can('finance.collect_payment');
    }

    public function void(User $user, StudentInvoice $studentInvoice): bool
    {
        return $user->can('finance.void');
    }

    private function belongsToPortalUser(User $user, int $studentId): bool
    {
        $studentProfile = $user->studentProfile()->first();
        if ($studentProfile && (int) $studentProfile->id === $studentId) {
            return true;
        }

        $guardian = $user->guardianProfile()->first();

        return $guardian !== null
            && $guardian->students()->where('students.id', $studentId)->exists();
    }
}
