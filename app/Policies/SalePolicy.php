<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;

class SalePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /** Dashboard, rekap, dan laporan seluruh tim. */
    public function viewReports(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, Sale $sale): bool
    {
        return $user->isSuperAdmin() || $sale->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isKaryawan();
    }

    /** Karyawan hanya bisa mengubah transaksinya sendiri di hari yang sama. */
    public function update(User $user, Sale $sale): bool
    {
        if ($sale->fieldReport()->exists()) {
            return false;
        }

        return $user->isSuperAdmin()
            || ($sale->user_id === $user->id && $sale->sold_at->isToday());
    }

    public function delete(User $user, Sale $sale): bool
    {
        return $this->update($user, $sale);
    }
}
