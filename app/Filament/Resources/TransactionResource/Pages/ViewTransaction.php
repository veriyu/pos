<?php

namespace App\Filament\Resources\TransactionResource\Pages;

use App\Filament\Resources\TransactionResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use App\Models\User;
use App\Actions\VoidTransactionAction;
use Illuminate\Support\Facades\Hash;

class ViewTransaction extends ViewRecord
{
    protected static string $resource = TransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')
                ->label('Cetak Struk')
                ->icon('heroicon-o-printer')
                ->color('success')
                ->url(fn ($record) => route('pos.receipt', $record))
                ->openUrlInNewTab(),

            Action::make('void')
                ->label('Void Transaksi')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn ($record) => $record->isCompleted())
                ->form([
                    TextInput::make('spv_email')
                        ->label('Email Supervisor (SPV)')
                        ->email()
                        ->required(),
                    TextInput::make('spv_password')
                        ->label('Password Supervisor (SPV)')
                        ->password()
                        ->required(),
                    Textarea::make('void_reason')
                        ->label('Alasan Void')
                        ->required()
                        ->rows(3),
                ])
                ->action(function ($record, array $data) {
                    try {
                        $spv = User::where('email', $data['spv_email'])->first();
                        if (!$spv || !Hash::check($data['spv_password'], $spv->password)) {
                            throw new \RuntimeException("Otorisasi Gagal: Email atau Password Supervisor salah.");
                        }
                        
                        if (!$spv->hasAnyRole(['supervisor', 'owner', 'super_admin']) && !$spv->hasPermissionTo('transactions.void')) {
                            throw new \RuntimeException("Otorisasi Gagal: User ini tidak memiliki izin sebagai Supervisor/Manager.");
                        }

                        app(VoidTransactionAction::class)->execute($record, $spv, $data['void_reason']);
                        
                        Notification::make()
                            ->success()
                            ->title("Transaksi {$record->invoice_number} berhasil di-void oleh {$spv->name}")
                            ->send();
                    } catch (\Exception $e) {
                        Notification::make()
                            ->danger()
                            ->title($e->getMessage())
                            ->send();
                    }
                }),
        ];
    }
}
