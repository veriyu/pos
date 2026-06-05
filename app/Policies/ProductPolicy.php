<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Product;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'purchasing', 'cashier', 'finance']);
    }

    public function view(User $user, Product $product): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'purchasing', 'cashier', 'finance']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner']);
    }

    public function update(User $user, Product $product): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner']);
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner']);
    }

    public function restore(User $user, Product $product): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner']);
    }

    public function forceDelete(User $user, Product $product): bool
    {
        return $user->hasRole('super_admin');
    }
}

