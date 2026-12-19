<?php

namespace App\Policies;

use App\Models\OtherOffice;
use App\Models\User;

class OtherOfficePolicy extends AdminOnlyPolicy
{
    public function toggleSettled(User $user, OtherOffice $otherOffice): bool
    {
        return $this->isAdmin($user);
    }
}
