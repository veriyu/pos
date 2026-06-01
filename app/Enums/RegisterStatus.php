<?php

namespace App\Enums;

enum RegisterStatus: string
{
    case Open   = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return match($this) {
            self::Open   => 'Open',
            self::Closed => 'Closed',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::Open   => 'success',
            self::Closed => 'gray',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn ($case) => [$case->value => $case->label()])
            ->toArray();
    }
}
