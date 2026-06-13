<?php

namespace App\Filament\Widgets;

use App\Models\CashRegister;
use App\Enums\RegisterStatus;
use Filament\Widgets\Widget;

class ActiveRegistersWidget extends Widget
{
    protected static string $view = 'filament.widgets.active-registers-widget';
    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = 'full';

    public function getActiveRegisters(): array
    {
        $branchId = \App\Helpers\BranchSessionHelper::getActiveBranchId();

        return CashRegister::where('status', RegisterStatus::Open)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->with(['user', 'branch'])
            ->orderBy('opened_at', 'desc')
            ->get()
            ->map(fn ($r) => [
                'cashier_name' => $r->user->name ?? __('dashboard.active_registers.cashier'),
                'branch_name' => $r->branch->name ?? __('dashboard.active_registers.hq'),
                'register_code' => $r->register_code,
                'opening_cash' => (float) $r->opening_cash,
                'opened_at' => $r->opened_at->format('d M Y H:i'),
                'total_cash_sales' => (float) $r->totalCashReceived(),
            ])
            ->toArray();
    }
}
