<?php

namespace App\Policies;

use App\Models\User;

/** Pengelolaan karyawan. Akun super admin tidak bisa diubah lewat menu Karyawan. */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, User $employee): bool
    {
        return $user->isSuperAdmin() && $employee->isKaryawan();
    }

    public function delete(User $user, User $employee): bool
    {
        return $this->update($user, $employee);
    }
}
