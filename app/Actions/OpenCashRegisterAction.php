<?php

namespace App\Actions;

use App\Models\CashRegister;
use App\Models\User;
use App\Services\CashRegisterService;

class OpenCashRegisterAction
{
    public function __construct(private readonly CashRegisterService $service) {}

    /**
     * @throws \RuntimeException when user already has an open register
     */
    public function execute(User $user, string $openingCash, ?string $notes = null): CashRegister
    {
        return $this->service->open($user, $openingCash, $notes);
    }
}
