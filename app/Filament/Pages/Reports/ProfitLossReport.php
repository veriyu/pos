<?php

namespace App\Filament\Pages\Reports;

use App\Models\Account;
use App\Models\JournalEntryItem;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;

class ProfitLossReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.laporan');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.profit_loss_report');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.profit_loss_report');
    }
    protected static ?int $navigationSort = 3;
    protected static string $view = 'filament.pages.reports.profit-loss-report';

    public static function canAccess(): bool
    {
        return auth()->user()->hasAnyRole(['super_admin', 'owner', 'finance']);
    }

    public $start_date;
    public $end_date;

    public function mount()
    {
        $this->start_date = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->end_date = Carbon::now()->endOfMonth()->format('Y-m-d');
    }

    protected function getFormSchema(): array
    {
        return [
            DatePicker::make('start_date')
                ->label('Dari Tanggal')
                ->required()
                ->reactive(),
            DatePicker::make('end_date')
                ->label('Sampai Tanggal')
                ->required()
                ->reactive(),
        ];
    }

    public function getProfitLossDataProperty()
    {
        if (!$this->start_date || !$this->end_date) {
            return null;
        }

        // Get Revenues (Pendapatan)
        $revenueAccounts = Account::where('type', 'revenue')->get();
        $revenues = [];
        $totalRevenue = 0;

        foreach ($revenueAccounts as $account) {
            $credit = JournalEntryItem::join('journal_entries', 'journal_entry_items.journal_entry_id', '=', 'journal_entries.id')
                ->where('account_id', $account->id)
                ->whereBetween('journal_entries.entry_date', [$this->start_date, $this->end_date])
                ->sum('credit');

            $debit = JournalEntryItem::join('journal_entries', 'journal_entry_items.journal_entry_id', '=', 'journal_entries.id')
                ->where('account_id', $account->id)
                ->whereBetween('journal_entries.entry_date', [$this->start_date, $this->end_date])
                ->sum('debit');

            $balance = $credit - $debit; // Revenue is credit normal
            if ($balance != 0) {
                $revenues[] = [
                    'account' => $account,
                    'balance' => $balance
                ];
                $totalRevenue += $balance;
            }
        }

        // Get Expenses (Beban)
        $expenseAccounts = Account::where('type', 'expense')->get();
        $expenses = [];
        $totalExpense = 0;

        foreach ($expenseAccounts as $account) {
            $debit = JournalEntryItem::join('journal_entries', 'journal_entry_items.journal_entry_id', '=', 'journal_entries.id')
                ->where('account_id', $account->id)
                ->whereBetween('journal_entries.entry_date', [$this->start_date, $this->end_date])
                ->sum('debit');

            $credit = JournalEntryItem::join('journal_entries', 'journal_entry_items.journal_entry_id', '=', 'journal_entries.id')
                ->where('account_id', $account->id)
                ->whereBetween('journal_entries.entry_date', [$this->start_date, $this->end_date])
                ->sum('credit');

            $balance = $debit - $credit; // Expense is debit normal
            if ($balance != 0) {
                $expenses[] = [
                    'account' => $account,
                    'balance' => $balance
                ];
                $totalExpense += $balance;
            }
        }

        $netIncome = $totalRevenue - $totalExpense;

        return [
            'revenues' => $revenues,
            'total_revenue' => $totalRevenue,
            'expenses' => $expenses,
            'total_expense' => $totalExpense,
            'net_income' => $netIncome,
        ];
    }
}

