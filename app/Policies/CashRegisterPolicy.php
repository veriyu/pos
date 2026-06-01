<?php

namespace App\Policies;

use App\Models\CashRegister;
use App\Models\User;

class CashRegisterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'cashier']);
    }

    public function view(User $user, CashRegister $register): bool
    {
        if ($user->hasAnyRole(['super_admin', 'owner'])) {
            return true;
        }

        return $user->id === $register->user_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'cashier']);
    }

    public function update(User $user, CashRegister $register): bool
    {
        if ($user->hasAnyRole(['super_admin', 'owner'])) {
            return true;
        }

        return $user->id === $register->user_id;
    }

    public function close(User $user, CashRegister $register): bool
    {
        if ($user->hasAnyRole(['super_admin', 'owner'])) {
            return true;
        }

        return $user->id === $register->user_id;
    }

    public function delete(User $user, CashRegister $register): bool
    {
        return $user->hasRole('super_admin');
    }
}
