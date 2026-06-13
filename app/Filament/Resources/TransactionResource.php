<?php

namespace App\Filament\Resources;

use App\Actions\VoidTransactionAction;
use App\Enums\TransactionStatus;
use App\Filament\Resources\TransactionResource\Pages;
use App\Models\Transaction;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Hash;

class TransactionResource extends Resource
{
    protected static ?string $model = Transaction::class;
    protected static ?string $navigationIcon  = 'heroicon-o-receipt-refund';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.kasir');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.resources.transaction');
    }

    public static function getModelLabel(): string
    {
        return __('navigation.resources.transaction');
    }

    public static function getPluralModelLabel(): string
    {
        return __('navigation.resources.transactions');
    }
    protected static ?int    $navigationSort  = 2;

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery();
        $branchId = \App\Helpers\BranchSessionHelper::getActiveBranchId();
        
        if ($branchId) {
            return $query->where('branch_id', $branchId);
        }
        
        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Visualisasi Struk Penjualan')
                ->maxWidth('sm')
                ->schema([
                    Forms\Components\Placeholder::make('receipt_thermal')
                        ->hiddenLabel()
                        ->content(fn (?Transaction $record) => $record 
                            ? new HtmlString(self::generateReceiptHtml($record)) 
                            : 'Belum ada transaksi terpilih.'
                        ),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('No. Invoice')
                    ->searchable()
                    ->copyable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('cashRegister.register_code')
                    ->label('Register')
                    ->searchable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Kasir')
                    ->searchable(),

                Tables\Columns\TextColumn::make('grand_total')
                    ->label('Total')
                    ->money('IDR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Pembayaran')
                    ->badge()
                    ->color(fn ($state) => $state->color()),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state) => $state->color()),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(function ($query) {
                $user = auth()->user();
                if ($user->hasAnyRole(['super_admin', 'owner', 'supervisor'])) {
                    return $query;
                }
                return $query->where('user_id', $user->id);
            })
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(TransactionStatus::options()),
                Tables\Filters\Filter::make('today')
                    ->label('Hari Ini')
                    ->query(fn ($q) => $q->whereDate('created_at', today())),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),

                Tables\Actions\Action::make('void')
                    ->label('Void')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Transaction $record) => $record->isCompleted() && $record->cashRegister?->isOpen())
                    ->form([
                        Forms\Components\TextInput::make('spv_email')
                            ->label('Email Supervisor (SPV)')
                            ->email()
                            ->required(),
                        Forms\Components\TextInput::make('spv_password')
                            ->label('Password Supervisor (SPV)')
                            ->password()
                            ->required(),
                        Forms\Components\Textarea::make('void_reason')
                            ->label('Alasan Void')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (Transaction $record, array $data) {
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
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransactions::route('/'),
            'view'  => Pages\ViewTransaction::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false; // created via POS terminal only
    }

    /**
     * Generate HTML representation of a thermal receipt.
     */
    public static function generateReceiptHtml(Transaction $record): string
    {
        $record->load(['items', 'payments', 'user', 'cashRegister', 'branch']);
        $branchName = $record->branch?->name ?? "BRANCH 1";
        $branchAddress = $record->branch?->address ?? "Kantor Pusat Koperasi, Lantai 1";
        
        $itemsHtml = '';
        foreach ($record->items as $item) {
            $lineTotal = number_format($item->line_total, 0, ',', '.');
            $price = number_format($item->unit_price, 0, ',', '.');
            $discountInfo = $item->discount_amount > 0 ? "  (Disc: Rp " . number_format($item->discount_amount, 0, ',', '.') . ")" : "";
            $itemsHtml .= "
                <div style='display: flex; justify-content: space-between; font-family: monospace; font-size: 11px; color: #1f2937;'>
                    <span>{$item->product_name}</span>
                    <span>Rp {$lineTotal}</span>
                </div>
                <div style='font-family: monospace; font-size: 10px; color: #6b7280; margin-bottom: 4px;'>
                    " . (float)$item->qty . " x Rp {$price}{$discountInfo}
                </div>
            ";
        }
        
        $subtotal = number_format($record->subtotal, 0, ',', '.');
        $discount = number_format($record->discount_amount, 0, ',', '.');
        $tax = number_format($record->tax_amount, 0, ',', '.');
        $total = number_format($record->grand_total, 0, ',', '.');
        
        // payments check
        $paid = number_format($record->paid_amount, 0, ',', '.');
        $change = number_format($record->change_amount, 0, ',', '.');
        $date = $record->created_at->format('d/m/Y H:i');
        
        $statusLabel = strtoupper($record->status->value);
        $statusColor = $record->status === TransactionStatus::Completed ? 'color: #16a34a;' : 'color: #dc2626; font-weight: bold;';
        
        $voidInfo = '';
        if ($record->status === TransactionStatus::Voided) {
            $record->load('voidedBy');
            $voidedBy = $record->voidedBy->name ?? 'System';
            $voidReason = $record->void_reason ?: '-';
            $voidDate = $record->voided_at ? $record->voided_at->format('d/m/Y H:i') : '-';
            $voidInfo = "
                <div style='margin-top: 12px; padding: 8px; background-color: #fef2f2; border: 1px solid #fee2e2; border-radius: 4px; font-size: 11px; color: #991b1b;'>
                    <div style='font-weight: bold; margin-bottom: 2px;'>CATATAN VOID:</div>
                    <div>Oleh: {$voidedBy}</div>
                    <div>Waktu: {$voidDate}</div>
                    <div>Alasan: {$voidReason}</div>
                </div>
            ";
        }

        $paymentMethodLabel = $record->payment_method ? $record->payment_method->label() : 'Tunai';

        return "
            <div style='background-color: #fdfbf7; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; max-width: 290px; margin: 0 auto; box-shadow: 0 1px 3px rgba(0,0,0,0.05); color: #1f2937; text-align: left;'>
                <div style='text-align: center; margin-bottom: 12px;'>
                    <div style='font-weight: bold; font-size: 13px; letter-spacing: 0.5px;'>{$branchName}</div>
                    <div style='font-size: 9px; color: #6b7280;'>{$branchAddress}</div>
                </div>
                
                <div style='border-bottom: 1px dashed #d1d5db; margin: 8px 0;'></div>
                
                <div style='font-size: 9px; font-family: monospace; color: #4b5563; line-height: 1.4;'>
                    <div style='display: flex; justify-content: space-between;'><span>No. Invoice:</span><span>{$record->invoice_number}</span></div>
                    <div style='display: flex; justify-content: space-between;'><span>Tanggal:</span><span>{$date}</span></div>
                    <div style='display: flex; justify-content: space-between;'><span>Kasir:</span><span>{$record->user->name}</span></div>
                    <div style='display: flex; justify-content: space-between;'><span>Status:</span><span style='{$statusColor}'>{$statusLabel}</span></div>
                </div>
                
                <div style='border-bottom: 1px dashed #d1d5db; margin: 8px 0;'></div>
                
                <div style='margin: 8px 0;'>
                    {$itemsHtml}
                </div>
                
                <div style='border-bottom: 1px dashed #d1d5db; margin: 8px 0;'></div>
                
                <div style='font-size: 11px; font-family: monospace; color: #374151; line-height: 1.5;'>
                    <div style='display: flex; justify-content: space-between;'><span>Subtotal:</span><span>Rp {$subtotal}</span></div>
                    " . ($record->discount_amount > 0 ? "<div style='display: flex; justify-content: space-between; color: #ef4444;'><span>Diskon:</span><span>-Rp {$discount}</span></div>" : "") . "
                    " . ($record->tax_amount > 0 ? "<div style='display: flex; justify-content: space-between;'><span>PPN:</span><span>Rp {$tax}</span></div>" : "") . "
                    <div style='display: flex; justify-content: space-between; font-weight: bold; font-size: 12px; color: #111827; padding-top: 4px; border-top: 1px dotted #e5e7eb;'>
                        <span>TOTAL:</span>
                        <span>Rp {$total}</span>
                    </div>
                </div>
                
                <div style='border-bottom: 1px dashed #d1d5db; margin: 8px 0;'></div>
                
                <div style='font-size: 11px; font-family: monospace; color: #374151;'>
                    <div style='display: flex; justify-content: space-between;'><span>Bayar ({$paymentMethodLabel}):</span><span>Rp {$paid}</span></div>
                    <div style='display: flex; justify-content: space-between;'><span>Kembali:</span><span>Rp {$change}</span></div>
                </div>
                
                <div style='border-bottom: 1px dashed #d1d5db; margin: 8px 0;'></div>
                
                <div style='text-align: center; font-size: 9px; color: #9ca3af; font-family: monospace; line-height: 1.3;'>
                    <div>Terima Kasih atas Kunjungan Anda</div>
                    <div style='margin-top: 4px;'>Barang yang sudah dibeli tidak dapat ditukar</div>
                </div>
                
                {$voidInfo}
            </div>
        ";
    }
}
