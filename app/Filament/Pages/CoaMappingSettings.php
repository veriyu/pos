<?php

namespace App\Filament\Pages;

use App\Models\Account;
use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Filament\Notifications\Notification;

class CoaMappingSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cog-8-tooth';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.keuangan');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.coa_mapping');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.coa_mapping');
    }
    protected static string $view = 'filament.pages.coa-mapping-settings';

    public static function canAccess(): bool
    {
        return auth()->user()->hasAnyRole(['super_admin', 'owner', 'finance']);
    }

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'coa_qris' => Setting::getValue('coa_qris'),
            'coa_card' => Setting::getValue('coa_card'),
            'coa_cash' => Setting::getValue('coa_cash'),
            'coa_revenue' => Setting::getValue('coa_revenue'),
            'coa_cogs' => Setting::getValue('coa_cogs'),
            'coa_inventory' => Setting::getValue('coa_inventory'),
            'coa_tax' => Setting::getValue('coa_tax'),
            'coa_variance_loss' => Setting::getValue('coa_variance_loss'),
            'coa_variance_gain' => Setting::getValue('coa_variance_gain'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Mapping Kas & Bank')
                    ->schema([
                        Forms\Components\Select::make('coa_cash')
                            ->label('Akun Kas Besar (Cash)')
                            ->options(Account::pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('coa_qris')
                            ->label('Akun Kas Penampung (QRIS)')
                            ->options(Account::pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('coa_card')
                            ->label('Akun Piutang Kartu (Card/Debit/Credit)')
                            ->options(Account::pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                    ])->columns(3),

                Forms\Components\Section::make('Mapping Pendapatan & Beban')
                    ->schema([
                        Forms\Components\Select::make('coa_revenue')
                            ->label('Akun Pendapatan Kasir (Sales)')
                            ->options(Account::pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('coa_cogs')
                            ->label('Akun Harga Pokok Penjualan (HPP)')
                            ->options(Account::pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('coa_inventory')
                            ->label('Akun Persediaan Barang Dagang')
                            ->options(Account::pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('coa_tax')
                            ->label('Akun Utang Pajak (PPN)')
                            ->options(Account::pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('Mapping Selisih Kasir')
                    ->schema([
                        Forms\Components\Select::make('coa_variance_loss')
                            ->label('Akun Beban Selisih Kas (Kurang)')
                            ->options(Account::pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('coa_variance_gain')
                            ->label('Akun Pendapatan Selisih Kas (Lebih)')
                            ->options(Account::pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                    ])->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach ($data as $key => $value) {
            Setting::setValue($key, $value, 'integer');
        }

        Notification::make()
            ->title('Mapping COA berhasil disimpan.')
            ->success()
            ->send();
    }
}

