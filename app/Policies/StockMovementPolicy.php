<?php

namespace App\Policies;

use App\Models\StockMovement;
use App\Models\User;

class StockMovementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'stock_manager']);
    }

    public function view(User $user, StockMovement $stockMovement): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'stock_manager']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'stock_manager']);
    }

    public function update(User $user, StockMovement $stockMovement): bool
    {
        return $user->hasRole('super_admin');
    }

    public function delete(User $user, StockMovement $stockMovement): bool
    {
        return $user->hasRole('super_admin');
    }
}
