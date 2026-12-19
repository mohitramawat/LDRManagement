<?php

namespace App\Policies;

use App\Models\OwnerVoucher;
use App\Models\User;

class OwnerVoucherPolicy extends AdminOnlyPolicy
{
    public function finalize(User $user, OwnerVoucher $ownerVoucher): bool
    {
        return $this->isAdmin($user);
    }

    public function reopen(User $user, OwnerVoucher $ownerVoucher): bool
    {
        return $this->isAdmin($user);
    }

    public function exportPdf(User $user, OwnerVoucher $ownerVoucher): bool
    {
        return $this->isAdmin($user);
    }
}
