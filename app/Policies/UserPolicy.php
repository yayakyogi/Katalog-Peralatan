<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function updateDepartment(User $user, User $managedUser): bool
    {
        return $user->isAdmin();
    }
}
