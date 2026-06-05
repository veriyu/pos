<?php

namespace App\Policies;

use App\Models\StockMovement;
use App\Models\User;

class StockMovementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'purchasing']);
    }

    public function view(User $user, StockMovement $stockMovement): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'purchasing']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'purchasing']);
    }

    public function update(User $user, StockMovement $stockMovement): bool
    {
        return false; // Stock movements should generally not be updated once logged
    }

    public function delete(User $user, StockMovement $stockMovement): bool
    {
        return $user->hasRole('super_admin');
    }

    public function restore(User $user, StockMovement $stockMovement): bool
    {
        return $user->hasRole('super_admin');
    }

    public function forceDelete(User $user, StockMovement $stockMovement): bool
    {
        return $user->hasRole('super_admin');
    }
}

