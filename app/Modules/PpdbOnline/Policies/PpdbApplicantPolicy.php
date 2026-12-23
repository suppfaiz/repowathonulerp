<?php

namespace App\Modules\PpdbOnline\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\PpdbOnline\Models\PpdbApplicant;

class PpdbApplicantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ppdb.applicants.view');
    }

    public function view(User $user, PpdbApplicant $applicant): bool
    {
        return $user->can('ppdb.applicants.view');
    }

    public function verify(User $user, ?PpdbApplicant $applicant = null): bool
    {
        return $user->can('ppdb.applicants.verify');
    }

    public function decide(User $user, ?PpdbApplicant $applicant = null): bool
    {
        return $user->can('ppdb.applicants.decide');
    }

    public function convert(User $user, ?PpdbApplicant $applicant = null): bool
    {
        return $user->can('ppdb.applicants.convert');
    }

    public function downloadDocument(User $user, PpdbApplicant $applicant): bool
    {
        return $user->can('ppdb.applicants.view');
    }
}
