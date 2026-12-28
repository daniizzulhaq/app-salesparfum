<?php

namespace App\Policies;

use App\Models\User;

class SalesTargetPolicy
{
    public function manage(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}
