<?php

namespace App\Filament\Widgets;

use App\Models\RawMaterial;
use Filament\Widgets\Widget;

class LowStockMaterialsWidget extends Widget
{
    protected static string $view = 'filament.widgets.low-stock-materials-widget';
    protected static ?int $sort = 4;
    protected int | string | array $columnSpan = 'full';

    public function getLowStockMaterials(): array
    {
        return RawMaterial::where('is_active', true)
            ->whereColumn('stock_qty', '<', 'min_stock_qty')
            ->with('unit')
            ->orderBy('stock_qty')
            ->get()
            ->map(fn ($r) => [
                'name' => $r->name,
                'unit_name' => $r->unit->name ?? 'g',
                'stock_qty' => (float) $r->stock_qty,
                'min_stock_qty' => (float) $r->min_stock_qty,
            ])
            ->toArray();
    }
}
