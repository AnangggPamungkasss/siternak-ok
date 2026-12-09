<?php

namespace App\Policies;

use App\Models\Calf;
use App\Models\User;

class CalfPolicy
{
    public function update(User $user, Calf $calf): bool
    {
        if ($user->isOperator() && !$user->isAdmin()) {
            return (int) $calf->pregnancyRecord?->operator_id === (int) $user->id;
        }

        return $this->delete($user, $calf);
    }

    public function delete(User $user, Calf $calf): bool
    {
        return $user->isAdminProvinsi()
            || ($user->isAdminKabupaten() && (int) $calf->motherCow?->regency_id === $user->getScopeRegencyId());
    }
}
