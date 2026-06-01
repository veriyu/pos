<?php

namespace App\Actions;

use App\Models\CashRegister;
use App\Services\CashRegisterService;
use App\Models\User;

class CloseCashRegisterAction
{
    public function __construct(private readonly CashRegisterService $service) {}

    /**
     * @throws \RuntimeException when register is already closed
     */
    public function execute(CashRegister $register, string $closingCash, ?string $notes = null): CashRegister
    {
        return $this->service->close($register, $closingCash, $notes);
    }
}
