<?php

namespace App\Policies;

use App\Models\User;

class AttendancePolicy
{
    /** Menekan "Masuk kerja" untuk diri sendiri. */
    public function create(User $user): bool
    {
        return $user->isKaryawan();
    }

    /** Melihat insentif semua sales dan mengoreksi hari masuk beserta uang hariannya. */
    public function manage(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}
