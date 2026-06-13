<?php

namespace App\Filament\Pages\Reports;

use App\Services\ReportService;
use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms;
use Illuminate\Contracts\View\View;

class MonthlyRecapReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon  = 'heroicon-o-calendar';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.laporan');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.monthly_recap_report');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.monthly_recap_report');
    }
    protected static ?int    $navigationSort  = 2;
    protected static string  $view = 'filament.pages.reports.monthly-recap-report';

    public int $month;
    public int $year;
    public ?string $branchId = 'all';

    public array $recap = [];
    public array $totals = [];

    public function mount(): void
    {
        $this->month = (int) now()->format('m');
        $this->year  = (int) now()->format('Y');
        $this->branchId = (string) (\App\Helpers\BranchSessionHelper::getActiveBranchId() ?? 'all');
        $this->loadReport();
    }

    public function form(Form $form): Form
    {
        $years = [];
        $currentYear = (int) now()->format('Y');
        for ($y = $currentYear - 3; $y <= $currentYear + 1; $y++) {
            $years[$y] = (string) $y;
        }

        return $form->schema([
            Forms\Components\Select::make('month')
                ->label('Bulan')
                ->options([
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                ])
                ->required()
                ->reactive()
                ->afterStateUpdated(fn () => $this->loadReport()),

            Forms\Components\Select::make('year')
                ->label('Tahun')
                ->options($years)
                ->required()
                ->reactive()
                ->afterStateUpdated(fn () => $this->loadReport()),

            Forms\Components\Select::make('branchId')
                ->label('Cabang')
                ->options([
                    'all' => 'Semua Cabang (Konsolidasi)',
                ] + \App\Models\Branch::pluck('name', 'id')->toArray())
                ->default('all')
                ->reactive()
                ->afterStateUpdated(fn () => $this->loadReport())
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
        $data = $service->monthlySalesRecap($this->month, $this->year, $branch);

        $this->recap  = $data['recap'];
        $this->totals = $data['totals'];
    }

    public function filter(): void
    {
        $this->loadReport();
    }

    public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->loadReport();
        $monthName = date('F', mktime(0, 0, 0, $this->month, 10));

        return response()->streamDownload(function () {
            $fp = fopen('php://output', 'w');
            fputcsv($fp, ['Tanggal', 'Transaksi', 'Sebelum Diskon (Bruto)', 'Diskon', 'Setelah Diskon (Netto)']);

            foreach ($this->recap as $row) {
                fputcsv($fp, [
                    $row->date,
                    $row->tx_count,
                    $row->bruto,
                    $row->diskon,
                    $row->netto,
                ]);
            }
            // Totals
            fputcsv($fp, [
                'TOTAL',
                $this->totals['tx_count'],
                $this->totals['bruto'],
                $this->totals['diskon'],
                $this->totals['netto'],
            ]);

            fclose($fp);
        }, "rekap-penjualan-{$monthName}-{$this->year}.csv");
    }
}
