<?php

namespace App\Actions;

use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;

class CreateTransactionAction
{
    public function __construct(private readonly TransactionService $service) {}

    /**
     * @throws \RuntimeException when no open register, insufficient stock, or invalid payment
     */
    public function execute(User $cashier, array $data): Transaction
    {
        return $this->service->create($cashier, $data);
    }
}
