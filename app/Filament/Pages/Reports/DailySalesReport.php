<?php

namespace App\Filament\Pages\Reports;

use App\Services\ReportService;
use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms;
use Illuminate\Contracts\View\View;

class DailySalesReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon  = 'heroicon-o-chart-bar';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.laporan');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.daily_sales_report');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.daily_sales_report');
    }
    protected static ?int    $navigationSort  = 1;
    protected static string  $view = 'filament.pages.reports.daily-sales-report';

    public ?string $dateFrom = '';
    public ?string $dateTo   = '';
    public ?string $branchId = 'all';
    public array   $summary  = [];
    public array   $transactions = [];

    public function mount(): void
    {
        $this->dateFrom = today()->toDateString();
        $this->dateTo   = today()->toDateString();
        $this->branchId = (string) (\App\Helpers\BranchSessionHelper::getActiveBranchId() ?? 'all');
        $this->loadReport();
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\DatePicker::make('dateFrom')
                ->label('Dari Tanggal')
                ->required()
                ->default(today()),

            Forms\Components\DatePicker::make('dateTo')
                ->label('Sampai Tanggal')
                ->required()
                ->default(today()),

            Forms\Components\Select::make('branchId')
                ->label('Cabang')
                ->options([
                    'all' => 'Semua Cabang (Konsolidasi)',
                ] + \App\Models\Branch::pluck('name', 'id')->toArray())
                ->default('all')
                ->visible(fn () => auth()->user()->hasAnyRole(['super_admin', 'owner'])),
        ])->columns(3);
    }

    public function loadReport(): void
    {
        $branch = $this->branchId === 'all' ? null : (int) $this->branchId;
        $user = auth()->user();
        if ($user && !$user->hasAnyRole(['super_admin', 'owner'])) {
            $branch = $user->branch_id;
        }

        $service = app(ReportService::class);
        $data    = $service->dailySalesSummary(
            $this->dateFrom ?: today()->toDateString(), 
            $this->dateTo ?: today()->toDateString(),
            $branch
        );

        $this->summary      = [
            'total_revenue'     => $data['total_revenue'],
            'transaction_count' => $data['transaction_count'],
            'avg_value'         => $data['avg_value'],
            'breakdown'         => $data['breakdown'],
            'registers'         => $data['registers']->toArray(),
        ];
        $this->transactions = $data['transactions']->toArray();
    }

    public function filter(): void
    {
        $this->loadReport();
    }

    public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $branch = $this->branchId === 'all' ? null : (int) $this->branchId;
        $user = auth()->user();
        if ($user && !$user->hasAnyRole(['super_admin', 'owner'])) {
            $branch = $user->branch_id;
        }

        $service = app(ReportService::class);
        $data    = $service->dailySalesSummary($this->dateFrom, $this->dateTo, $branch);

        return response()->streamDownload(function () use ($data) {
            $fp = fopen('php://output', 'w');
            fputcsv($fp, ['Invoice', 'Waktu', 'Kasir', 'Grand Total', 'Metode Bayar', 'Status']);

            foreach ($data['transactions'] as $txn) {
                fputcsv($fp, [
                    $txn->invoice_number,
                    $txn->created_at->format('d M Y H:i'),
                    $txn->user->name ?? '-',
                    $txn->grand_total,
                    $txn->payment_method->label(),
                    $txn->status->label(),
                ]);
            }
            fclose($fp);
        }, "laporan-penjualan-{$this->dateFrom}-{$this->dateTo}.csv");
    }
}
