<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash  = 'cash';
    case Qris  = 'qris';
    case Card  = 'card';
    case Mixed = 'mixed';

    public function label(): string
    {
        return match($this) {
            self::Cash  => 'Cash',
            self::Qris  => 'QRIS',
            self::Card  => 'Card',
            self::Mixed => 'Mixed',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::Cash  => 'success',
            self::Qris  => 'info',
            self::Card  => 'warning',
            self::Mixed => 'primary',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn ($case) => [$case->value => $case->label()])
            ->toArray();
    }
}
