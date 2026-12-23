<?php

namespace App\Modules\KeuanganPondok\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\KeuanganPondok\Models\PaymentTransaction;
use App\Modules\MasterDataSantri\Models\Student;

/**
 * Authorizes viewing/downloading receipts and voiding payment transactions.
 */
class PaymentTransactionPolicy
{
    public function view(User $user, PaymentTransaction $paymentTransaction): bool
    {
        if ($user->can('finance.view')) {
            return true;
        }

        return $user->can('portal.operational.view')
            && Student::query()->forPortalUser($user)->whereKey($paymentTransaction->student_id)->exists();
    }

    public function void(User $user, PaymentTransaction $paymentTransaction): bool
    {
        return $user->can('finance.void');
    }
}
