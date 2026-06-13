<?php

namespace App\Filament\Pages\Reports;

use App\Services\ReportService;
use App\Helpers\BranchSessionHelper;
use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms;
use Illuminate\Support\Carbon;
use Illuminate\Contracts\View\View;

class StockReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon  = 'heroicon-o-presentation-chart-line';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.laporan');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.stock_report');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.stock_report');
    }
    protected static ?int    $navigationSort  = 4;
    protected static string  $view = 'filament.pages.reports.stock-report';

    public string  $period   = 'bulanan';
    public ?string $dateFrom = '';
    public ?string $dateTo   = '';
    public ?string $branchId = 'all';

    public array $lowStockMaterials = [];
    public array $usages = [];

    public function mount(): void
    {
        $this->branchId = (string) (BranchSessionHelper::getActiveBranchId() ?? 'all');
        $this->updateDatesFromPreset();
        $this->loadReport();
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('period')
                ->label('Periode Laporan')
                ->options([
                    'harian'     => 'Hari Ini (Harian)',
                    'mingguan'   => 'Minggu Ini (Mingguan)',
                    'bulanan'    => 'Bulan Ini (Bulanan)',
                    'bulan_lalu' => 'Bulan Lalu',
                    'kustom'     => 'Rentang Tanggal Kustom',
                ])
                ->default('bulanan')
                ->reactive()
                ->afterStateUpdated(function ($state) {
                    $this->updateDatesFromPreset();
                    $this->loadReport();
                }),

            Forms\Components\DatePicker::make('dateFrom')
                ->label('Dari Tanggal')
                ->required()
                ->visible(fn (Forms\Get $get) => $get('period') === 'kustom')
                ->reactive()
                ->afterStateUpdated(fn () => $this->loadReport()),

            Forms\Components\DatePicker::make('dateTo')
                ->label('Sampai Tanggal')
                ->required()
                ->visible(fn (Forms\Get $get) => $get('period') === 'kustom')
                ->reactive()
                ->afterStateUpdated(fn () => $this->loadReport()),

            Forms\Components\Select::make('branchId')
                ->label('Cabang')
                ->options([
                    'all' => 'Semua Cabang (Konsolidasi)',
                ] + \App\Models\Branch::pluck('name', 'id')->toArray())
                ->default('all')
                ->visible(fn () => auth()->user()->hasAnyRole(['super_admin', 'owner'])),
        ])->columns(3);
    }

    public function updateDatesFromPreset(): void
    {
        switch ($this->period) {
            case 'harian':
                $this->dateFrom = Carbon::today()->toDateString();
                $this->dateTo   = Carbon::today()->toDateString();
                break;
            case 'mingguan':
                $this->dateFrom = Carbon::now()->startOfWeek()->toDateString();
                $this->dateTo   = Carbon::now()->endOfWeek()->toDateString();
                break;
            case 'bulanan':
                $this->dateFrom = Carbon::now()->startOfMonth()->toDateString();
                $this->dateTo   = Carbon::now()->endOfMonth()->toDateString();
                break;
            case 'bulan_lalu':
                $this->dateFrom = Carbon::now()->subMonth()->startOfMonth()->toDateString();
                $this->dateTo   = Carbon::now()->subMonth()->endOfMonth()->toDateString();
                break;
            default:
                if (empty($this->dateFrom)) {
                    $this->dateFrom = Carbon::now()->startOfMonth()->toDateString();
                    $this->dateTo   = Carbon::now()->endOfMonth()->toDateString();
                }
                break;
        }
    }

    public function loadReport(): void
    {
        $this->updateDatesFromPreset();

        $branch  = $this->resolveBranchId();
        $service = app(ReportService::class);

        // 1. Fetch raw material usages (branch-scoped or global)
        $usageData     = $service->rawMaterialUsage($this->dateFrom, $this->dateTo, $branch);
        $this->usages  = $usageData->toArray();

        // 2. Fetch low stock materials for this branch
        if ($branch) {
            $this->lowStockMaterials = \Illuminate\Support\Facades\DB::table('branch_raw_material as brm')
                ->join('raw_materials', 'raw_materials.id', '=', 'brm.raw_material_id')
                ->join('units', 'units.id', '=', 'raw_materials.unit_id')
                ->where('brm.branch_id', $branch)
                ->where('raw_materials.is_active', true)
                ->whereNull('raw_materials.deleted_at')
                ->whereColumn('brm.stock_qty', '<', 'brm.min_stock_qty')
                ->select([
                    'raw_materials.name',
                    'units.name as unit_name',
                    'brm.stock_qty',
                    'brm.min_stock_qty',
                ])
                ->get()
                ->map(fn ($r) => [
                    'name'          => $r->name,
                    'unit_name'     => $r->unit_name,
                    'stock_qty'     => (float) $r->stock_qty,
                    'min_stock_qty' => (float) $r->min_stock_qty,
                ])
                ->toArray();
        } else {
            // Consolidated global low-stock (fallback to raw_materials columns)
            $this->lowStockMaterials = \App\Models\RawMaterial::with('unit')
                ->where('is_active', true)
                ->whereColumn('stock_qty', '<', 'min_stock_qty')
                ->get()
                ->map(fn ($r) => [
                    'name'          => $r->name,
                    'unit_name'     => $r->unit?->name ?? 'g',
                    'stock_qty'     => (float) $r->stock_qty,
                    'min_stock_qty' => (float) $r->min_stock_qty,
                ])
                ->toArray();
        }
    }

    public function filter(): void
    {
        $this->loadReport();
    }

    public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->loadReport();

        return response()->streamDownload(function () {
            $fp = fopen('php://output', 'w');
            fputcsv($fp, ['Bahan Baku', 'Satuan', 'Stok Saat Ini', 'Min. Stok', 'Total Pemakaian']);

            foreach ($this->usages as $row) {
                $row = (object) $row;
                fputcsv($fp, [
                    $row->name,
                    $row->unit_name,
                    (float) $row->stock_qty,
                    (float) $row->min_stock_qty,
                    (float) $row->total_used,
                ]);
            }
            fclose($fp);
        }, "laporan-pemakaian-stok-{$this->dateFrom}-{$this->dateTo}.csv");
    }

    /**
     * Resolve the active branch ID to query:
     * - Null  → consolidated (no branch filter, for global admin)
     * - int   → specific branch
     */
    private function resolveBranchId(): ?int
    {
        $user = auth()->user();

        if ($user && !$user->hasAnyRole(['super_admin', 'owner'])) {
            return $user->branch_id;
        }

        return $this->branchId === 'all' ? null : (int) $this->branchId;
    }
}
