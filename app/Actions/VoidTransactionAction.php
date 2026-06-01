<?php

namespace App\Actions;

use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;

class VoidTransactionAction
{
    public function __construct(private readonly TransactionService $service) {}

    /**
     * @throws \RuntimeException when transaction is not voidable
     */
    public function execute(Transaction $transaction, User $actor, string $reason): Transaction
    {
        return $this->service->void($transaction, $actor, $reason);
    }
}
