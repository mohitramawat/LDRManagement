<?php

namespace App\Policies;

use App\Models\CustomerCredit;
use App\Models\User;

class CustomerCreditPolicy extends AdminOnlyPolicy
{
    public function confirmExcess(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function resolve(User $user, CustomerCredit $customerCredit): bool
    {
        return $this->isAdmin($user);
    }
}
