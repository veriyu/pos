<?php

namespace App\Filament\Widgets;

use App\Models\Transaction;
use App\Enums\TransactionStatus;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class SalesChartWidget extends ChartWidget
{
    public function getHeading(): ?string
    {
        return __('dashboard.sales_chart.heading');
    }
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $branchId = \App\Helpers\BranchSessionHelper::getActiveBranchId();

        $labels = [];
        $data = [];

        // Compile last 15 days day-by-day
        for ($i = 14; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $labels[] = $date->format('d M');

            $sales = Transaction::where('status', TransactionStatus::Completed)
                ->whereDate('created_at', $date)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->sum('grand_total');

            $data[] = (float) $sales;
        }

        return [
            'datasets' => [
                [
                    'label' => __('dashboard.sales_chart.label'),
                    'data' => $data,
                    'borderColor' => '#0ea5e9',
                    'backgroundColor' => 'rgba(14, 165, 233, 0.1)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
