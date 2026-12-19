<?php

namespace App\Policies;

use App\Models\BookingPayment;
use App\Models\User;

class BookingPaymentPolicy extends AdminOnlyPolicy
{
    public function reverse(User $user, BookingPayment $bookingPayment): bool
    {
        return $this->isAdmin($user);
    }
}
