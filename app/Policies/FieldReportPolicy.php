<?php

namespace App\Policies;

use App\Models\FieldReport;
use App\Models\User;

class FieldReportPolicy
{
    public function view(User $user, FieldReport $fieldReport): bool
    {
        return $user->isSuperAdmin() || $fieldReport->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isKaryawan();
    }

    public function update(User $user, FieldReport $fieldReport): bool
    {
        return $user->isKaryawan() && $fieldReport->user_id === $user->id && $fieldReport->editable();
    }

    public function review(User $user, FieldReport $fieldReport): bool
    {
        return $user->isSuperAdmin() && $fieldReport->status === 'submitted';
    }
}
