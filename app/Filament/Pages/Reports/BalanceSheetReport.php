<?php

namespace App\Filament\Pages\Reports;

use App\Models\Account;
use App\Models\JournalEntryItem;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;

class BalanceSheetReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-scale';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.laporan');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.balance_sheet_report');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.balance_sheet_report');
    }
    protected static ?int $navigationSort = 4;
    protected static string $view = 'filament.pages.reports.balance-sheet-report';

    public static function canAccess(): bool
    {
        return auth()->user()->hasAnyRole(['super_admin', 'owner', 'finance']);
    }

    public $as_of_date;

    public function mount()
    {
        $this->as_of_date = Carbon::now()->format('Y-m-d');
    }

    protected function getFormSchema(): array
    {
        return [
            DatePicker::make('as_of_date')
                ->label('Per Tanggal')
                ->required()
                ->reactive(),
        ];
    }

    public function getBalanceSheetDataProperty()
    {
        if (!$this->as_of_date) {
            return null;
        }

        $endDate = $this->as_of_date;

        // Helper function to calculate balance
        $getBalance = function ($accountId, $normalBalance) use ($endDate) {
            $debit = JournalEntryItem::join('journal_entries', 'journal_entry_items.journal_entry_id', '=', 'journal_entries.id')
                ->where('account_id', $accountId)
                ->whereDate('journal_entries.entry_date', '<=', $endDate)
                ->sum('debit');

            $credit = JournalEntryItem::join('journal_entries', 'journal_entry_items.journal_entry_id', '=', 'journal_entries.id')
                ->where('account_id', $accountId)
                ->whereDate('journal_entries.entry_date', '<=', $endDate)
                ->sum('credit');

            return $normalBalance === 'debit' ? $debit - $credit : $credit - $debit;
        };

        // Assets
        $assetAccounts = Account::where('type', 'asset')->get();
        $assets = [];
        $totalAssets = 0;
        foreach ($assetAccounts as $account) {
            $balance = $getBalance($account->id, 'debit');
            if ($balance != 0) {
                $assets[] = ['account' => $account, 'balance' => $balance];
                $totalAssets += $balance;
            }
        }

        // Liabilities
        $liabilityAccounts = Account::where('type', 'liability')->get();
        $liabilities = [];
        $totalLiabilities = 0;
        foreach ($liabilityAccounts as $account) {
            $balance = $getBalance($account->id, 'credit');
            if ($balance != 0) {
                $liabilities[] = ['account' => $account, 'balance' => $balance];
                $totalLiabilities += $balance;
            }
        }

        // Equity
        $equityAccounts = Account::where('type', 'equity')->get();
        $equities = [];
        $totalEquity = 0;
        foreach ($equityAccounts as $account) {
            $balance = $getBalance($account->id, 'credit');
            if ($balance != 0) {
                $equities[] = ['account' => $account, 'balance' => $balance];
                $totalEquity += $balance;
            }
        }

        // Calculate Net Income (Retained Earnings) up to this date
        $revenueAccounts = Account::where('type', 'revenue')->pluck('id');
        $expenseAccounts = Account::where('type', 'expense')->pluck('id');

        $totalRev = 0;
        foreach ($revenueAccounts as $id) {
            $totalRev += $getBalance($id, 'credit');
        }

        $totalExp = 0;
        foreach ($expenseAccounts as $id) {
            $totalExp += $getBalance($id, 'debit');
        }

        $netIncome = $totalRev - $totalExp;
        $totalEquity += $netIncome;

        return [
            'assets' => $assets,
            'total_assets' => $totalAssets,
            'liabilities' => $liabilities,
            'total_liabilities' => $totalLiabilities,
            'equities' => $equities,
            'net_income' => $netIncome,
            'total_equity' => $totalEquity,
            'total_liabilities_equity' => $totalLiabilities + $totalEquity,
        ];
    }
}

