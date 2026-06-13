<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CashRegisterResource\Pages;
use App\Models\CashRegister;
use App\Services\CashRegisterService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CashRegisterResource extends Resource
{
    protected static ?string $model = CashRegister::class;
    protected static ?string $navigationIcon  = 'heroicon-o-computer-desktop';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.kasir');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.resources.cash_register');
    }

    public static function getModelLabel(): string
    {
        return __('navigation.resources.cash_register');
    }

    public static function getPluralModelLabel(): string
    {
        return __('navigation.resources.cash_registers');
    }
    protected static ?int    $navigationSort  = 1;

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery();
        $branchId = \App\Helpers\BranchSessionHelper::getActiveBranchId();
        
        if ($branchId) {
            return $query->where('branch_id', $branchId);
        }
        
        return $query;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Pembukaan Register')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('opening_cash')
                        ->label('Uang Kas Awal (Rp)')
                        ->numeric()
                        ->required()
                        ->minValue(0)
                        ->prefix('Rp')
                        ->disabled(fn ($record) => $record !== null),

                    Forms\Components\Textarea::make('notes')
                        ->label('Catatan Pembukaan')
                        ->rows(2)
                        ->disabled(fn ($record) => $record !== null),
                ]),

            Forms\Components\Section::make('Informasi Rekonsiliasi & Penutupan Kas')
                ->visible(fn ($record) => $record && !$record->isOpen())
                ->columns(3)
                ->schema([
                    Forms\Components\TextInput::make('closing_cash')
                        ->label('Uang Kas Akhir (Uang Fisik)')
                        ->numeric()
                        ->prefix('Rp')
                        ->disabled(),
                    Forms\Components\TextInput::make('expected_cash')
                        ->label('Ekspektasi Kas (Sistem)')
                        ->numeric()
                        ->prefix('Rp')
                        ->disabled(),
                    Forms\Components\TextInput::make('cash_difference')
                        ->label('Selisih Kas')
                        ->numeric()
                        ->prefix('Rp')
                        ->disabled()
                        ->extraInputAttributes(fn ($state) => [
                            'style' => (float) $state !== 0.0 ? 'color: #eab308; font-weight: bold;' : 'color: #22c55e;',
                        ]),
                    Forms\Components\DateTimePicker::make('closed_at')
                        ->label('Waktu Ditutup')
                        ->disabled(),
                ]),

            Forms\Components\Section::make('Buku Jurnal Akuntansi (Double-Entry)')
                ->visible(fn ($record) => $record && $record->journalEntries()->exists())
                ->schema([
                    Forms\Components\Repeater::make('journalEntries')
                        ->label('Daftar Jurnal Umum')
                        ->relationship('journalEntries')
                        ->disabled()
                        ->addable(false)
                        ->deletable(false)
                        ->reorderable(false)
                        ->schema([
                            Forms\Components\Grid::make(3)->schema([
                                Forms\Components\TextInput::make('reference_number')
                                    ->label('Nomor Referensi Jurnal')
                                    ->disabled(),
                                Forms\Components\DatePicker::make('entry_date')
                                    ->label('Tanggal Jurnal')
                                    ->disabled(),
                                Forms\Components\TextInput::make('description')
                                    ->label('Keterangan Jurnal')
                                    ->disabled(),
                            ]),
                            Forms\Components\Repeater::make('items')
                                ->label('Rincian Pos Pos Akuntansi (Debet / Kredit)')
                                ->relationship('items')
                                ->disabled()
                                ->addable(false)
                                ->deletable(false)
                                ->reorderable(false)
                                ->columns(3)
                                ->schema([
                                    Forms\Components\Select::make('account_id')
                                        ->label('Akun Rekening (COA)')
                                        ->relationship('account', 'name')
                                        ->disabled(),
                                    Forms\Components\TextInput::make('debit')
                                        ->label('Debet')
                                        ->numeric()
                                        ->prefix('Rp')
                                        ->disabled(),
                                    Forms\Components\TextInput::make('credit')
                                        ->label('Kredit')
                                        ->numeric()
                                        ->prefix('Rp')
                                        ->disabled(),
                                ]),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('register_code')
                    ->label('Kode Register')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Kasir')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state) => $state->color()),

                Tables\Columns\TextColumn::make('opening_cash')
                    ->label('Kas Awal')
                    ->money('IDR'),

                Tables\Columns\TextColumn::make('closing_cash')
                    ->label('Kas Akhir')
                    ->money('IDR')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('expected_cash')
                    ->label('Kas Ekspektasi')
                    ->money('IDR')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('cash_difference')
                    ->label('Selisih')
                    ->money('IDR')
                    ->placeholder('-')
                    ->color(fn ($state) => $state !== null && (float) $state !== 0.0 ? 'warning' : null),

                Tables\Columns\TextColumn::make('opened_at')
                    ->label('Dibuka')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('closed_at')
                    ->label('Ditutup')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
            ])
            ->defaultSort('opened_at', 'desc')
            ->modifyQueryUsing(function ($query) {
                $user = auth()->user();
                if ($user->hasAnyRole(['super_admin', 'owner'])) {
                    return $query;
                }
                return $query->where('user_id', $user->id);
            })
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(['open' => 'Open', 'closed' => 'Closed']),
            ])
            ->actions([
                Tables\Actions\Action::make('close')
                    ->label('Tutup Register')
                    ->icon('heroicon-o-lock-closed')
                    ->color('danger')
                    ->visible(fn (CashRegister $record) => $record->isOpen() && $record->user_id === auth()->id())
                    ->url(fn () => \App\Filament\Pages\CloseRegister::getUrl()),

                Tables\Actions\ViewAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\Resources\CashRegisterResource\RelationManagers\TransactionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListCashRegisters::route('/'),
            'create' => Pages\CreateCashRegister::route('/create'),
            'view'   => Pages\ViewCashRegister::route('/{record}'),
        ];
    }
}
