<?php

namespace App\Enums;

enum MovementType: string
{
    case In          = 'in';
    case Out         = 'out';
    case Adjustment  = 'adjustment';
    case Opname      = 'opname';

    public function label(): string
    {
        return match($this) {
            self::In         => 'Stok Masuk (Restock)',
            self::Out        => 'Stok Keluar (Penjualan)',
            self::Adjustment => 'Penyesuaian Manual',
            self::Opname     => 'Stock Opname',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::In         => 'success',
            self::Out        => 'danger',
            self::Adjustment => 'warning',
            self::Opname     => 'info',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn ($case) => [$case->value => $case->label()])
            ->toArray();
    }

    /**
     * Reason categories for opname/adjustment, used in audit trail.
     */
    public static function reasonCategories(): array
    {
        return [
            'restock'        => 'Restock / Pembelian Baru',
            'expired'        => 'Kedaluwarsa / Expired',
            'damaged'        => 'Rusak / Tumpah',
            'theft'          => 'Selisih Opname / Kehilangan',
            'input_error'    => 'Koreksi Kesalahan Input',
            'initial_stock'  => 'Stok Awal / Saldo Buka',
            'other'          => 'Lainnya',
        ];
    }
}
