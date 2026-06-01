<?php

namespace App\Actions;

use App\Models\CashRegister;
use App\Models\JournalEntry;
use App\Services\AccountingService;
use Illuminate\Support\Facades\DB;
use Exception;

class GenerateRegisterJournalAction
{
    public function __construct(
        protected AccountingService $accountingService
    ) {}

    /**
     * Close the register and generate its journal entry.
     * 
     * @param CashRegister $register
     * @param float $closingCash
     * @param string|null $notes
     * @return JournalEntry
     * @throws Exception
     */
    public function execute(CashRegister $register, float $closingCash, ?string $notes = null): JournalEntry
    {
        return DB::transaction(function () use ($register, $closingCash, $notes) {
            // 1. Calculate expected cash
            // expected_cash = opening_cash + sum of completed cash payments
            $openingCash = (float) $register->opening_cash;
            $cashPayments = (float) $register->totalCashReceived();
            $expectedCash = $openingCash + $cashPayments;
            
            $cashDifference = $closingCash - $expectedCash;

            // 2. Update cash register record
            $register->update([
                'closed_at' => now(),
                'closing_cash' => $closingCash,
                'expected_cash' => $expectedCash,
                'cash_difference' => $cashDifference,
                'status' => \App\Enums\RegisterStatus::Closed,
                'notes' => $notes,
            ]);

            // 3. Generate journal entry
            return $this->accountingService->generateJournalForRegister($register);
        });
    }
}
