<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'cashier']);
    }

    public function view(User $user, Transaction $transaction): bool
    {
        if ($user->hasAnyRole(['super_admin', 'owner'])) {
            return true;
        }

        return $user->id === $transaction->user_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'cashier']);
    }

    public function update(User $user, Transaction $transaction): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner']);
    }

    public function void(User $user, Transaction $transaction): bool
    {
        return $user->hasAnyRole(['super_admin', 'owner']);
    }

    public function delete(User $user, Transaction $transaction): bool
    {
        return $user->hasRole('super_admin');
    }
}

