<?php

namespace App\Filament\Widgets;

use App\Models\Transaction;
use App\Enums\TransactionStatus;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class SalesOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $branchId = \App\Helpers\BranchSessionHelper::getActiveBranchId();

        // 1. Today's Sales
        $todaySales = Transaction::where('status', TransactionStatus::Completed)
            ->whereDate('created_at', Carbon::today())
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->sum('grand_total');

        $todayCount = Transaction::where('status', TransactionStatus::Completed)
            ->whereDate('created_at', Carbon::today())
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->count();

        // 2. This Week's Sales
        $weekSales = Transaction::where('status', TransactionStatus::Completed)
            ->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->sum('grand_total');

        $weekCount = Transaction::where('status', TransactionStatus::Completed)
            ->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->count();

        // 3. This Month's Sales
        $monthSales = Transaction::where('status', TransactionStatus::Completed)
            ->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->sum('grand_total');

        $monthCount = Transaction::where('status', TransactionStatus::Completed)
            ->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->count();

        return [
            Stat::make('Penjualan Hari Ini', 'Rp ' . number_format($todaySales, 0, ',', '.'))
                ->description("{$todayCount} Transaksi Sukses")
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('success'),

            Stat::make('Penjualan Minggu Ini', 'Rp ' . number_format($weekSales, 0, ',', '.'))
                ->description("{$weekCount} Transaksi Sukses")
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('primary'),

            Stat::make('Penjualan Bulan Ini', 'Rp ' . number_format($monthSales, 0, ',', '.'))
                ->description("{$monthCount} Transaksi Sukses")
                ->descriptionIcon('heroicon-m-presentation-chart-bar')
                ->color('info'),
        ];
    }
}
