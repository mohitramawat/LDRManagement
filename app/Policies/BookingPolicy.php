<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy extends AdminOnlyPolicy
{
    public function permanentDelete(User $user, Booking $booking): bool
    {
        return $this->isAdmin($user);
    }
}
