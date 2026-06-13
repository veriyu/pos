<?php

namespace App\Filament\Pages\Reports;

use App\Models\Account;
use App\Models\JournalEntryItem;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;

class LedgerReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.laporan');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.ledger_report');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.ledger_report');
    }
    protected static ?int $navigationSort = 2;
    protected static string $view = 'filament.pages.reports.ledger-report';

    public static function canAccess(): bool
    {
        return auth()->user()->hasAnyRole(['super_admin', 'owner', 'finance']);
    }

    public $account_id;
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
            Select::make('account_id')
                ->label('Pilih Akun')
                ->options(Account::pluck('name', 'id'))
                ->searchable()
                ->required()
                ->reactive(),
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

    public function getLedgerDataProperty()
    {
        if (!$this->account_id || !$this->start_date || !$this->end_date) {
            return null;
        }

        $account = Account::find($this->account_id);
        
        // Calculate Opening Balance
        $openingDebits = JournalEntryItem::join('journal_entries', 'journal_entry_items.journal_entry_id', '=', 'journal_entries.id')
            ->where('account_id', $this->account_id)
            ->whereDate('journal_entries.entry_date', '<', $this->start_date)
            ->sum('debit');

        $openingCredits = JournalEntryItem::join('journal_entries', 'journal_entry_items.journal_entry_id', '=', 'journal_entries.id')
            ->where('account_id', $this->account_id)
            ->whereDate('journal_entries.entry_date', '<', $this->start_date)
            ->sum('credit');

        $openingBalance = 0;
        if (in_array($account->type->value, ['asset', 'expense'])) {
            $openingBalance = $openingDebits - $openingCredits;
        } else {
            $openingBalance = $openingCredits - $openingDebits;
        }

        // Get Transactions
        $transactions = JournalEntryItem::join('journal_entries', 'journal_entry_items.journal_entry_id', '=', 'journal_entries.id')
            ->where('account_id', $this->account_id)
            ->whereBetween('journal_entries.entry_date', [$this->start_date, $this->end_date])
            ->select('journal_entry_items.*', 'journal_entries.entry_date', 'journal_entries.reference_number', 'journal_entries.description')
            ->orderBy('journal_entries.entry_date', 'asc')
            ->orderBy('journal_entries.id', 'asc')
            ->get();

        return [
            'account' => $account,
            'opening_balance' => $openingBalance,
            'transactions' => $transactions,
        ];
    }
}

