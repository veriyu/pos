<?php

namespace App\Services;

use App\Enums\RegisterStatus;
use App\Models\CashRegister;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CashRegisterService
{
    /**
     * Open a new cash register for the given user.
     *
     * @throws \RuntimeException if user already has an open register
     */
    public function open(User $user, string $openingCash, ?string $notes = null): CashRegister
    {
        return DB::transaction(function () use ($user, $openingCash, $notes) {
            $existing = CashRegister::where('user_id', $user->id)
                ->where('status', RegisterStatus::Open)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw new \RuntimeException(
                    "You already have an open register ({$existing->register_code}). Please close it first."
                );
            }

            $code = $this->generateCode($user->id);
            $branchId = $user->branch_id ?? \App\Helpers\BranchSessionHelper::getActiveBranchId();

            return CashRegister::create([
                'register_code' => $code,
                'user_id'       => $user->id,
                'branch_id'     => $branchId,
                'opened_at'     => now(),
                'opening_cash'  => $openingCash,
                'status'        => RegisterStatus::Open,
                'notes'         => $notes,
            ]);
        });
    }

    /**
     * Close an existing open register.
     *
     * @throws \RuntimeException if register is not open
     */
    public function close(CashRegister $register, string $closingCash, ?string $notes = null): CashRegister
    {
        return DB::transaction(function () use ($register, $closingCash, $notes) {
            $register = CashRegister::lockForUpdate()->findOrFail($register->id);

            if (!$register->isOpen()) {
                throw new \RuntimeException("Register {$register->register_code} is already closed.");
            }

            $expectedCash = bcadd(
                (string) $register->opening_cash,
                (string) $register->totalCashReceived(),
                2
            );

            $cashDifference = bcsub((string) $closingCash, (string) $expectedCash, 2);

            $register->update([
                'closed_at'       => now(),
                'closing_cash'    => $closingCash,
                'expected_cash'   => $expectedCash,
                'cash_difference' => $cashDifference,
                'status'          => RegisterStatus::Closed,
                'notes'           => $notes ?? $register->notes,
            ]);

            // Automatically generate journal entry upon shift closing
            app(\App\Services\AccountingService::class)->generateJournalForRegister($register);

            return $register->fresh();
        });
    }

    /**
     * Get the active open register for a user, or null.
     */
    public function getActiveRegister(User $user): ?CashRegister
    {
        return CashRegister::where('user_id', $user->id)
            ->where('status', RegisterStatus::Open)
            ->latest('opened_at')
            ->first();
    }

    /**
     * Generate unique register code: REG-{YYYYMMDD}-U{userId:03d}
     * Appends suffix if collision occurs (same user, same day).
     */
    private function generateCode(int $userId): string
    {
        $date = now()->format('Ymd');
        $base = sprintf('REG-%s-U%03d', $date, $userId);

        // Handle same-user multiple registers on same day (shouldn't happen in prod,
        // but defensive for testing / re-opens after close)
        $count = CashRegister::where('register_code', 'like', $base . '%')->count();

        return $count === 0 ? $base : $base . '-' . ($count + 1);
    }
}
