<?php

namespace App\Filament\Resources\JournalEntryResource\Pages;

use App\Filament\Resources\JournalEntryResource;
use App\Models\JournalEntry;
use App\Services\AccountingService;
use Filament\Forms;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

class CreateJournalEntry extends CreateRecord
{
    protected static string $resource = JournalEntryResource::class;

    protected function getFormSchema(): array
    {
        return [
            Forms\Components\DateTimePicker::make('entry_date')
                ->label('Tanggal Jurnal')
                ->required(),
            Forms\Components\Textarea::make('description')
                ->label('Deskripsi')
                ->required(),
            Forms\Components\Select::make('purchase_id')
                ->label('Pembelian')
                ->relationship('purchase', 'reference_number')
                ->searchable()
                ->nullable(),
            Forms\Components\Select::make('purchase_return_id')
                ->label('Retur Pembelian')
                ->relationship('purchaseReturn', 'reference_number')
                ->searchable()
                ->nullable(),
            Forms\Components\Repeater::make('items')
                ->label('Rincian Jurnal (Debit/Kredit)')
                ->relationship('items')
                ->schema([
                    Forms\Components\Select::make('account_id')
                        ->relationship('account', 'name')
                        ->label('Nama Akun')
                        ->required(),
                    Forms\Components\TextInput::make('debit')
                        ->label('Debit')
                        ->numeric()
                        ->required()
                        ->default(0),
                    Forms\Components\TextInput::make('credit')
                        ->label('Kredit')
                        ->numeric()
                        ->required()
                        ->default(0),
                ])
                ->columns(4)
                ->required(),
        ];
    }

    protected function afterCreate(): void
    {
        $service = app(AccountingService::class);
        $data = $this->form->getState();
        DB::transaction(function () use ($service, $data) {
            $service->createJournalEntry($data);
        });

        Notification::make()
            ->title('Jurnal berhasil dibuat')
            ->success()
            ->send();
    }
}
