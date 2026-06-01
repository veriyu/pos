<?php

namespace App\Policies;

use App\Models\User;
use App\Models\RawMaterial;

class RawMaterialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'stock_manager']);
    }

    public function view(User $user, RawMaterial $rawMaterial): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'stock_manager']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'stock_manager']);
    }

    public function update(User $user, RawMaterial $rawMaterial): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'stock_manager']);
    }

    public function delete(User $user, RawMaterial $rawMaterial): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'stock_manager']);
    }

    public function restore(User $user, RawMaterial $rawMaterial): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner']);
    }

    public function forceDelete(User $user, RawMaterial $rawMaterial): bool
    {
        return $user->hasRole('super_admin');
    }

    public function adjust(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'stock_manager']);
    }
}
