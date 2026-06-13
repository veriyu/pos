<?php

namespace App\Filament\Pages\Reports;

use App\Services\ReportService;
use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms;

class DailyRegisterReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon  = 'heroicon-o-computer-desktop';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.laporan');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.daily_register_report');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.daily_register_report');
    }
    protected static ?int    $navigationSort  = 2;
    protected static string  $view = 'filament.pages.reports.daily-register-report';

    public ?string $reportDate = '';
    public ?string $branchId = 'all';
    public array   $registers  = [];

    public function mount(): void
    {
        $this->reportDate = today()->toDateString();
        $this->branchId = (string) (\App\Helpers\BranchSessionHelper::getActiveBranchId() ?? 'all');
        $this->loadReport();
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\DatePicker::make('reportDate')
                ->label('Tanggal')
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

        $this->registers = app(ReportService::class)
            ->dailyRegisterReport($this->reportDate ?: today()->toDateString(), $branch)
            ->toArray();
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

        $registers = app(ReportService::class)->dailyRegisterReport($this->reportDate, $branch);

        return response()->streamDownload(function () use ($registers) {
            $fp = fopen('php://output', 'w');
            fputcsv($fp, ['Kode Register', 'Kasir', 'Dibuka', 'Ditutup', 'Kas Awal', 'Kas Akhir', 'Ekspektasi', 'Selisih', 'Status']);

            foreach ($registers as $r) {
                fputcsv($fp, [
                    $r->register_code,
                    $r->user->name ?? '-',
                    optional($r->opened_at)->format('H:i'),
                    optional($r->closed_at)->format('H:i') ?? '-',
                    $r->opening_cash,
                    $r->closing_cash ?? '-',
                    $r->expected_cash ?? '-',
                    $r->cash_difference ?? '-',
                    $r->status->label(),
                ]);
            }
            fclose($fp);
        }, "laporan-register-{$this->reportDate}.csv");
    }
}
