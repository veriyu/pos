<?php

namespace App\Filament\Pages\Reports;

use App\Models\ProductCategory;
use App\Services\ReportService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class DailySoldProductsReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon  = 'heroicon-o-shopping-cart';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.laporan');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.daily_sold_products_report');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.daily_sold_products_report');
    }
    protected static ?int    $navigationSort  = 3;
    protected static string  $view = 'filament.pages.reports.daily-sold-products-report';

    public ?string $dateFrom    = '';
    public ?string $dateTo      = '';
    public ?int    $categoryId  = null;
    public ?string $branchId    = 'all';
    public array   $rows        = [];
    public array   $totals      = ['total_qty' => 0, 'total_revenue' => 0];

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

            Forms\Components\Select::make('categoryId')
                ->label('Kategori')
                ->options(ProductCategory::orderBy('sort_order')->pluck('name', 'id'))
                ->placeholder('Semua Kategori')
                ->nullable(),

            Forms\Components\Select::make('branchId')
                ->label('Cabang')
                ->options([
                    'all' => 'Semua Cabang (Konsolidasi)',
                ] + \App\Models\Branch::pluck('name', 'id')->toArray())
                ->default('all')
                ->visible(fn () => auth()->user()->hasAnyRole(['super_admin', 'owner'])),
        ])->columns(4);
    }

    public function loadReport(): void
    {
        $branch = $this->branchId === 'all' ? null : (int) $this->branchId;
        $user = auth()->user();
        if ($user && !$user->hasAnyRole(['super_admin', 'owner'])) {
            $branch = $user->branch_id;
        }

        $service    = app(ReportService::class);
        $collection = $service->dailySoldProducts(
            $this->dateFrom ?: today()->toDateString(),
            $this->dateTo   ?: today()->toDateString(),
            $this->categoryId,
            $branch
        );

        $this->rows   = $collection->toArray();
        $this->totals = $service->soldProductsTotals($collection);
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

        $service    = app(ReportService::class);
        $collection = $service->dailySoldProducts($this->dateFrom, $this->dateTo, $this->categoryId, $branch);

        return response()->streamDownload(function () use ($collection) {
            $fp = fopen('php://output', 'w');
            fputcsv($fp, ['SKU', 'Produk', 'Kategori', 'Qty Terjual', 'Revenue']);

            foreach ($collection as $row) {
                fputcsv($fp, [
                    $row->product_sku,
                    $row->product_name,
                    $row->category_name,
                    $row->total_qty,
                    $row->total_revenue,
                ]);
            }
            fclose($fp);
        }, "produk-terjual-{$this->dateFrom}-{$this->dateTo}.csv");
    }
}
