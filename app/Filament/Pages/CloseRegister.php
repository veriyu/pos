<?php

namespace App\Filament\Pages;

use App\Models\CashRegister;
use App\Services\CashRegisterService;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class CloseRegister extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-lock-closed';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.kasir');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.close_register');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.close_register');
    }
    protected static ?int $navigationSort = 2;
    protected static string $view = 'filament.pages.close-register';

    public ?CashRegister $activeRegister = null;
    public bool $isExpired = false;

    // Summary data
    public int $totalTransactions = 0;
    public float $totalSales = 0;
    public float $totalCash = 0;
    public float $totalQris = 0;
    public float $totalCard = 0;
    public float $openingCash = 0;
    public float $expectedCash = 0;

    // Form data
    public ?array $data = [];

    public function mount(): void
    {
        $cashier = auth()->user();
        $this->activeRegister = app(CashRegisterService::class)->getActiveRegister($cashier);

        if (!$this->activeRegister) {
            Notification::make()
                ->title('Tidak Ada Register Aktif')
                ->body('Anda tidak sedang dalam shift kasir.')
                ->warning()
                ->send();
            redirect()->to(\App\Filament\Pages\PosTerminal::getUrl());
            return;
        }

        $this->isExpired = $this->activeRegister->isExpired();
        $this->loadSummary();

        $this->form->fill();
    }

    protected function loadSummary(): void
    {
        $registerId = $this->activeRegister->id;

        $this->totalTransactions = DB::table('transactions')
            ->where('cash_register_id', $registerId)
            ->where('status', \App\Enums\TransactionStatus::Completed->value)
            ->count();

        $this->totalSales = (float) DB::table('transactions')
            ->where('cash_register_id', $registerId)
            ->where('status', \App\Enums\TransactionStatus::Completed->value)
            ->sum('grand_total');

        // Sum payments by method
        $payments = DB::table('transaction_payments')
            ->join('transactions', 'transactions.id', '=', 'transaction_payments.transaction_id')
            ->where('transactions.cash_register_id', $registerId)
            ->where('transactions.status', \App\Enums\TransactionStatus::Completed->value)
            ->select('transaction_payments.payment_method', DB::raw('SUM(transaction_payments.amount) as total'))
            ->groupBy('transaction_payments.payment_method')
            ->pluck('total', 'payment_method');

        $this->totalCash = (float) ($payments['cash'] ?? 0);
        $this->totalQris = (float) ($payments['qris'] ?? 0);
        $this->totalCard = (float) (($payments['debit'] ?? 0) + ($payments['credit'] ?? 0)); // Assuming debit/credit fall under card

        $this->openingCash = (float) $this->activeRegister->opening_cash;
        $this->expectedCash = $this->openingCash + $this->totalCash;
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('closing_cash')
                    ->label('Uang Kas Fisik di Laci (Rp)')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->prefix('Rp'),
                Textarea::make('notes')
                    ->label('Catatan Penutupan (Opsional)')
                    ->rows(3),
            ])
            ->statePath('data');
    }

    public function submit()
    {
        $data = $this->form->getState();

        try {
            app(CashRegisterService::class)->close(
                $this->activeRegister,
                $data['closing_cash'],
                $data['notes'] ?? null
            );

            Notification::make()
                ->title('Shift Berhasil Ditutup')
                ->success()
                ->send();

            return redirect()->to(\App\Filament\Pages\PosTerminal::getUrl());

        } catch (\Exception $e) {
            Notification::make()
                ->title('Gagal Menutup Shift')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }
}
