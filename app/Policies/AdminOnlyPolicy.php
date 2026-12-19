<?php

namespace App\Policies;

use App\Models\User;

abstract class AdminOnlyPolicy
{
    protected function isAdmin(User $user): bool
    {
        return $user->hasRole('Admin');
    }

    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, mixed $model): bool
    {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, mixed $model): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(User $user, mixed $model): bool
    {
        return $this->isAdmin($user);
    }
}
