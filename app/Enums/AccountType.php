<?php

namespace App\Enums;

enum AccountType: string
{
    case Asset     = 'asset';
    case Liability = 'liability';
    case Equity    = 'equity';
    case Revenue   = 'revenue';
    case Expense   = 'expense';

    public function label(): string
    {
        return match($this) {
            self::Asset     => 'Asset (Aktiva)',
            self::Liability => 'Liability (Kewajiban)',
            self::Equity    => 'Equity (Modal)',
            self::Revenue   => 'Revenue (Pendapatan)',
            self::Expense   => 'Expense (Beban)',
        };
    }
}
