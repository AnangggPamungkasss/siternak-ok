<?php

namespace App\Policies;

use App\Models\Cow;
use App\Models\User;

class CowPolicy
{
    public function update(User $user, Cow $cow): bool
    {
        if ($user->isOperator() && !$user->isAdmin()) {
            return $cow->pregnancyRecords()->where('operator_id', $user->id)->exists();
        }

        return $this->delete($user, $cow);
    }

    public function recordInsemination(User $user, Cow $cow): bool
    {
        return $this->update($user, $cow)
            || ($user->isOperator() && !$user->isAdmin() && $user->regency_id !== null
                && (int) $user->regency_id === (int) $cow->regency_id);
    }

    public function delete(User $user, Cow $cow): bool
    {
        return $user->isAdminProvinsi()
            || ($user->isAdminKabupaten() && (int) $cow->regency_id === $user->getScopeRegencyId());
    }
}
