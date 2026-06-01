<?php

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Models\CashRegister;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    // ─────────────────────────────────────────────────────────────
    // Daily Sales Report
    // ─────────────────────────────────────────────────────────────

    public function dailySalesSummary(string $from, string $to, ?int $branchId = null): array
    {
        $transactions = Transaction::with(['payments'])
            ->whereBetween('created_at', [
                Carbon::parse($from)->startOfDay(),
                Carbon::parse($to)->endOfDay(),
            ])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->get();

        $completed = $transactions->where('status', TransactionStatus::Completed);

        $totalRevenue      = $completed->sum(fn ($t) => (float) $t->grand_total);
        $transactionCount  = $completed->count();
        $avgValue          = $transactionCount > 0
            ? bcdiv((string) $totalRevenue, (string) $transactionCount, 2)
            : '0.00';

        // Payment breakdown
        $breakdown = DB::table('transaction_payments')
            ->join('transactions', 'transactions.id', '=', 'transaction_payments.transaction_id')
            ->where('transactions.status', TransactionStatus::Completed->value)
            ->whereBetween('transactions.created_at', [
                Carbon::parse($from)->startOfDay(),
                Carbon::parse($to)->endOfDay(),
            ])
            ->when($branchId, fn ($q) => $q->where('transactions.branch_id', $branchId))
            ->groupBy('transaction_payments.payment_method')
            ->select('transaction_payments.payment_method', DB::raw('SUM(transaction_payments.amount) as total'))
            ->get()
            ->keyBy('payment_method')
            ->map(fn ($row) => $row->total);

        // Sales breakdown per register session
        $registers = DB::table('transactions')
            ->join('cash_registers', 'cash_registers.id', '=', 'transactions.cash_register_id')
            ->join('users', 'users.id', '=', 'cash_registers.user_id')
            ->where('transactions.status', TransactionStatus::Completed->value)
            ->whereBetween('transactions.created_at', [
                Carbon::parse($from)->startOfDay(),
                Carbon::parse($to)->endOfDay(),
            ])
            ->when($branchId, fn ($q) => $q->where('transactions.branch_id', $branchId))
            ->groupBy('cash_registers.id', 'cash_registers.register_code', 'users.name')
            ->select([
                'cash_registers.register_code',
                'users.name as cashier_name',
                DB::raw('SUM(transactions.grand_total) as total')
            ])
            ->get();

        return [
            'total_revenue'     => $totalRevenue,
            'transaction_count' => $transactionCount,
            'avg_value'         => $avgValue,
            'breakdown'         => $breakdown,
            'registers'         => $registers,
            'transactions'      => $transactions,
        ];
    }

    // ─────────────────────────────────────────────────────────────
    // Daily Register Report
    // ─────────────────────────────────────────────────────────────

    public function dailyRegisterReport(string $date, ?int $branchId = null): Collection
    {
        return CashRegister::with('user')
            ->whereDate('opened_at', $date)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('opened_at')
            ->get();
    }

    // ─────────────────────────────────────────────────────────────
    // Daily Sold-Products Report
    // ─────────────────────────────────────────────────────────────

    public function dailySoldProducts(string $from, string $to, ?int $categoryId = null, ?int $branchId = null): Collection
    {
        $query = DB::table('transaction_items')
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->join('products', 'products.id', '=', 'transaction_items.product_id')
            ->join('product_categories', 'product_categories.id', '=', 'products.category_id')
            ->where('transactions.status', TransactionStatus::Completed->value)
            ->whereBetween('transactions.created_at', [
                Carbon::parse($from)->startOfDay(),
                Carbon::parse($to)->endOfDay(),
            ])
            ->when($branchId, fn ($q) => $q->where('transactions.branch_id', $branchId))
            ->groupBy(
                'transaction_items.product_id',
                'transaction_items.product_name',
                'transaction_items.product_sku',
                'product_categories.name',
            )
            ->select([
                'transaction_items.product_id',
                'transaction_items.product_sku',
                'transaction_items.product_name',
                'product_categories.name as category_name',
                DB::raw('SUM(transaction_items.qty) as total_qty'),
                DB::raw('SUM(transaction_items.line_total) as total_revenue'),
            ])
            ->orderByDesc('total_qty');

        if ($categoryId) {
            $query->where('products.category_id', $categoryId);
        }

        return $query->get();
    }

    public function soldProductsTotals(Collection $rows): array
    {
        return [
            'total_qty'     => $rows->sum('total_qty'),
            'total_revenue' => $rows->sum('total_revenue'),
        ];
    }

    /**
     * Get usage summary of raw materials within a given period.
     * When branchId is provided, stock quantities come from the branch-isolated pivot.
     */
    public function rawMaterialUsage(string $from, string $to, ?int $branchId = null): Collection
    {
        if ($branchId) {
            // Branch-isolated: pull stock from pivot
            return DB::table('raw_materials')
                ->join('units', 'units.id', '=', 'raw_materials.unit_id')
                ->join('branch_raw_material as brm', function ($join) use ($branchId) {
                    $join->on('brm.raw_material_id', '=', 'raw_materials.id')
                         ->where('brm.branch_id', '=', $branchId);
                })
                ->leftJoin('stock_movements', function ($join) use ($from, $to, $branchId) {
                    $join->on('stock_movements.raw_material_id', '=', 'raw_materials.id')
                        ->where('stock_movements.movement_type', '=', 'out')
                        ->where('stock_movements.branch_id', '=', $branchId)
                        ->whereBetween('stock_movements.created_at', [
                            Carbon::parse($from)->startOfDay(),
                            Carbon::parse($to)->endOfDay(),
                        ]);
                })
                ->whereNull('raw_materials.deleted_at')
                ->groupBy(
                    'raw_materials.id',
                    'raw_materials.name',
                    'units.name',
                    'brm.stock_qty',
                    'brm.min_stock_qty',
                )
                ->select([
                    'raw_materials.id',
                    'raw_materials.name',
                    'units.name as unit_name',
                    'brm.stock_qty',
                    'brm.min_stock_qty',
                    DB::raw('COALESCE(SUM(stock_movements.qty), 0) as total_used'),
                ])
                ->orderByDesc('total_used')
                ->get();
        }

        // Global fallback (for super_admin consolidated view)
        return DB::table('raw_materials')
            ->join('units', 'units.id', '=', 'raw_materials.unit_id')
            ->leftJoin('stock_movements', function ($join) use ($from, $to) {
                $join->on('stock_movements.raw_material_id', '=', 'raw_materials.id')
                    ->where('stock_movements.movement_type', '=', 'out')
                    ->whereBetween('stock_movements.created_at', [
                        Carbon::parse($from)->startOfDay(),
                        Carbon::parse($to)->endOfDay(),
                    ]);
            })
            ->whereNull('raw_materials.deleted_at')
            ->groupBy(
                'raw_materials.id',
                'raw_materials.name',
                'units.name',
                'raw_materials.stock_qty',
                'raw_materials.min_stock_qty'
            )
            ->select([
                'raw_materials.id',
                'raw_materials.name',
                'units.name as unit_name',
                'raw_materials.stock_qty',
                'raw_materials.min_stock_qty',
                DB::raw('COALESCE(SUM(stock_movements.qty), 0) as total_used'),
            ])
            ->orderByDesc('total_used')
            ->get();
    }


    /**
     * Get day-by-day sales recap within a chosen month.
     */
    public function monthlySalesRecap(int $month, int $year, ?int $branchId = null): array
    {
        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = Carbon::create($year, $month, 1)->endOfMonth();

        // Get completed transactions in this month
        $transactions = Transaction::where('status', TransactionStatus::Completed)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->get();

        $daysInMonth = $startDate->daysInMonth;
        $recap = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $dateStr = Carbon::create($year, $month, $day)->toDateString();
            $dayTx = $transactions->filter(fn ($t) => $t->created_at->toDateString() === $dateStr);

            $bruto = $dayTx->sum('subtotal');
            $diskon = $dayTx->sum('discount_amount');
            $netto = $dayTx->sum('grand_total');

            $recap[] = (object) [
                'day' => $day,
                'date' => Carbon::create($year, $month, $day)->format('d M Y'),
                'bruto' => $bruto,
                'diskon' => $diskon,
                'netto' => $netto,
                'tx_count' => $dayTx->count(),
            ];
        }

        return [
            'recap' => $recap,
            'totals' => [
                'bruto' => collect($recap)->sum('bruto'),
                'diskon' => collect($recap)->sum('diskon'),
                'netto' => collect($recap)->sum('netto'),
                'tx_count' => collect($recap)->sum('tx_count'),
            ]
        ];
    }
}
