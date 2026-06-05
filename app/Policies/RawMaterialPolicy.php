<?php

namespace App\Policies;

use App\Models\RawMaterial;
use App\Models\User;

class RawMaterialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'purchasing']);
    }

    public function view(User $user, RawMaterial $rawMaterial): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'purchasing']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'purchasing']);
    }

    public function update(User $user, RawMaterial $rawMaterial): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'purchasing']);
    }

    public function delete(User $user, RawMaterial $rawMaterial): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner']);
    }

    public function restore(User $user, RawMaterial $rawMaterial): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner']);
    }

    public function forceDelete(User $user, RawMaterial $rawMaterial): bool
    {
        return $user->hasRole('super_admin');
    }
}

