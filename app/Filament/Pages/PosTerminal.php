<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\CashRegister;
use App\Services\CashRegisterService;
use App\Services\TransactionService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Placeholder;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

class PosTerminal extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-computer-desktop';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.kasir');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.pos_terminal');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.pos_terminal');
    }
    protected static ?int $navigationSort = 1;
    protected static string $view = 'filament.pages.pos-terminal';
    protected static string $layout = 'filament-panels::components.layout.base';
    
    public static function canAccess(): bool
    {
        return auth()->user()->hasAnyRole(['super_admin', 'owner', 'cashier']);
    }

    public static string | array $routeMiddleware = [
        \App\Http\Middleware\EnsureRegisterNotExpired::class,
    ];

    public bool $hasActiveRegister = false;
    public bool $isRegisterExpired = false;
    public bool $hasBranch = false;
    
    public ?string $registerCode = null;
    public ?string $registerOpenedAt = null;
    
    // Cart state
    public array $cart = [];
    public float $discount = 0;
    public float $tax = 0;

    // Filter state
    public string $search = '';
    public ?int $categoryId = null;

    public function mount()
    {
        $branchId = \App\Helpers\BranchSessionHelper::getActiveBranchId();
        $this->hasBranch = $branchId !== null;
        $this->checkRegister();
    }

    public function checkRegister(): void
    {
        $branchId = \App\Helpers\BranchSessionHelper::getActiveBranchId();
        $register = CashRegister::where('user_id', auth()->user()->id)
            ->where('status', \App\Enums\RegisterStatus::Open)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest('opened_at')
            ->first();
            
        if ($register) {
            $this->hasActiveRegister = true;
            $this->isRegisterExpired = $register->isExpired();
            $this->registerCode = $register->register_code;
            $this->registerOpenedAt = $register->opened_at->translatedFormat('d M Y, H:i');
        } else {
            $this->hasActiveRegister = false;
            $this->isRegisterExpired = false;
            $this->registerCode = null;
            $this->registerOpenedAt = null;
        }
    }

    public function getCategoriesProperty(): Collection
    {
        return ProductCategory::orderBy('sort_order')->get();
    }

    public function getProductsProperty(): Collection
    {
        return Product::query()
            ->when($this->categoryId, fn($q) => $q->where('category_id', $this->categoryId))
            ->when($this->search, fn($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('sku', 'like', "%{$this->search}%"))
            ->orderBy('name')
            ->get();
    }

    public function addToCart(int $productId): void
    {
        if (!isset($this->cart[$productId])) {
            $product = Product::find($productId);
            if (!$product) return;
            
            $this->cart[$productId] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => (float) $product->sell_price,
                'qty' => 1,
            ];
        } else {
            $this->cart[$productId]['qty']++;
        }
    }

    public function updateQty(int $productId, int $delta): void
    {
        if (isset($this->cart[$productId])) {
            $this->cart[$productId]['qty'] += $delta;
            if ($this->cart[$productId]['qty'] <= 0) {
                unset($this->cart[$productId]);
            }
        }
    }

    public function removeFromCart(int $productId): void
    {
        unset($this->cart[$productId]);
    }

    #[\Livewire\Attributes\Computed]
    public function subtotal(): float
    {
        return collect($this->cart)->sum(fn($item) => $item['price'] * $item['qty']);
    }

    #[\Livewire\Attributes\Computed]
    public function grandTotal(): float
    {
        return max(0, $this->subtotal + $this->tax - $this->discount);
    }

    public function clearCart(): void
    {
        $this->cart = [];
        $this->discount = 0;
        $this->tax = 0;
        $this->search = '';
        $this->categoryId = null;
        unset($this->subtotal);
        unset($this->grandTotal);
    }

    public function openRegisterAction(): Action
    {
        return Action::make('openRegister')
            ->label(__('pos.terminal.open_register_btn'))
            ->color('primary')
            ->icon('heroicon-o-banknotes')
            ->size('lg')
            ->form([
                TextInput::make('opening_cash')
                    ->label('Uang Kas Awal / Modal (Rp)')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->prefix('Rp'),
                Textarea::make('notes')
                    ->label('Catatan Pembukaan')
                    ->rows(2),
            ])
            ->action(function (array $data) {
                try {
                    app(CashRegisterService::class)->open(auth()->user(), $data['opening_cash'], $data['notes'] ?? null);

                    Notification::make()
                        ->success()
                        ->title('Register Kasir Berhasil Dibuka')
                        ->body('Shift kasir dimulai. Selamat bertugas!')
                        ->send();

                    $this->hasActiveRegister = true;
                } catch (\Exception $e) {
                    Notification::make()
                        ->danger()
                        ->title('Gagal Membuka Register')
                        ->body($e->getMessage())
                        ->send();
                }
            });
    }

    public function closeRegisterAction(): Action
    {
        return Action::make('closeRegister')
            ->label('Tutup Shift (Close Register)')
            ->color('danger')
            ->icon('heroicon-o-lock-closed')
            ->visible(fn () => $this->hasActiveRegister)
            ->form(function () {
                $register = app(CashRegisterService::class)->getActiveRegister(auth()->user());
                if (!$register) return [];

                $transactions = \App\Models\Transaction::where('cash_register_id', $register->id)
                    ->where('status', \App\Enums\TransactionStatus::Completed)
                    ->with('payments')
                    ->get();

                $totalSales = $transactions->sum('grand_total');
                $cashPayments = 0;
                $qrisPayments = 0;
                $cardPayments = 0;

                foreach ($transactions as $tx) {
                    foreach ($tx->payments as $payment) {
                        $method = $payment->payment_method instanceof \BackedEnum 
                            ? $payment->payment_method->value 
                            : (string) $payment->payment_method;
                        $method = strtolower($method);
                        
                        if ($method === 'qris') {
                            $qrisPayments += $payment->amount;
                        } elseif ($method === 'card' || $method === 'debit' || $method === 'credit') {
                            $cardPayments += $payment->amount;
                        } else {
                            $cashPayments += $payment->amount;
                        }
                    }
                }

                $expectedCash = $register->opening_cash + $cashPayments;

                return [
                    Placeholder::make('summary')
                        ->label('Ringkasan Transaksi Shift Ini')
                        ->content(new HtmlString("
                            <div class='space-y-2 p-4 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 text-sm'>
                                <div class='flex justify-between'><span>Jumlah Transaksi Sukses:</span><span class='font-bold'>{$transactions->count()}</span></div>
                                <div class='flex justify-between'><span>Total Penjualan:</span><span class='font-bold text-success-600 dark:text-success-400'>Rp " . number_format($totalSales, 0, ',', '.') . "</span></div>
                                <hr class='my-2 border-gray-200 dark:border-gray-700' />
                                <div class='flex justify-between text-xs text-gray-500 dark:text-gray-400'><span>- Penerimaan Tunai (Cash):</span><span>Rp " . number_format($cashPayments, 0, ',', '.') . "</span></div>
                                <div class='flex justify-between text-xs text-gray-500 dark:text-gray-400'><span>- Penerimaan QRIS:</span><span>Rp " . number_format($qrisPayments, 0, ',', '.') . "</span></div>
                                <div class='flex justify-between text-xs text-gray-500 dark:text-gray-400'><span>- Penerimaan Kartu:</span><span>Rp " . number_format($cardPayments, 0, ',', '.') . "</span></div>
                                <hr class='my-2 border-gray-200 dark:border-gray-700' />
                                <div class='flex justify-between text-gray-600 dark:text-gray-400'><span>Modal Awal Kas:</span><span>Rp " . number_format($register->opening_cash, 0, ',', '.') . "</span></div>
                                <div class='flex justify-between font-semibold'><span>Ekspektasi Uang Tunai di Laci:</span><span class='text-primary-600 dark:text-primary-400'>Rp " . number_format($expectedCash, 0, ',', '.') . "</span></div>
                            </div>
                        ")),

                    TextInput::make('closing_cash')
                        ->label('Uang Kas Akhir Riil (Hasil Perhitungan Fisik)')
                        ->numeric()
                        ->required()
                        ->prefix('Rp')
                        ->minValue(0),

                    Textarea::make('notes')
                        ->label('Komentar / Catatan Closing')
                        ->rows(2),
                ];
            })
            ->action(function (array $data) {
                try {
                    $register = app(CashRegisterService::class)->getActiveRegister(auth()->user());
                    if (!$register) {
                        throw new \Exception("Tidak ada register aktif ditemukan.");
                    }

                    app(CashRegisterService::class)->close($register, $data['closing_cash'], $data['notes'] ?? null);

                    Notification::make()
                        ->success()
                        ->title('Register Kasir Berhasil Ditutup')
                        ->body('Shift ditutup dan entri jurnal akuntansi otomatis telah terbentuk.')
                        ->send();

                    $this->clearCart();
                    $this->hasActiveRegister = false;
                } catch (\Exception $e) {
                    Notification::make()
                        ->danger()
                        ->title('Gagal Menutup Register')
                        ->body($e->getMessage())
                        ->send();
                }
            });
    }

    public function checkoutAction(): Action
    {
        $paymentMethods = auth()->user()->branch?->payment_methods ?? ['cash', 'qris', 'card'];
        $options = [];
        if (in_array('cash', $paymentMethods)) {
            $options['cash'] = 'Tunai (Cash)';
        }
        if (in_array('qris', $paymentMethods)) {
            $options['qris'] = 'QRIS';
        }
        if (in_array('card', $paymentMethods)) {
            $options['card'] = 'Kartu Debit/Kredit';
        }

        return Action::make('checkout')
            ->label('Bayar (Checkout)')
            ->color('success')
            ->icon('heroicon-o-check-circle')
            ->size('lg')
            ->extraAttributes(['class' => 'w-full flex-1'])
            ->disabled(fn () => empty($this->cart) || !$this->hasActiveRegister)
            ->fillForm(fn (): array => [
                'payment_method' => array_key_first($options) ?? 'cash',
                'amount_paid' => $this->grandTotal,
            ])
            ->form([
                ToggleButtons::make('payment_method')
                    ->label('Metode Pembayaran')
                    ->options($options)
                    ->required(),
                TextInput::make('amount_paid')
                    ->label('Jumlah Bayar')
                    ->numeric()
                    ->prefix('Rp')
                    ->required()
                    ->rules([
                        fn () => function (string $attribute, $value, \Closure $fail) {
                            if ($value < $this->grandTotal) {
                                $fail("Jumlah bayar tidak boleh kurang dari total (Rp " . number_format($this->grandTotal, 0, ',', '.') . ").");
                            }
                        },
                    ]),
            ])
            ->action(function (array $data) {
                try {
                    $transactionData = [
                        'items' => array_values(array_map(fn($item) => [
                            'product_id' => $item['product_id'],
                            'qty' => $item['qty'],
                        ], $this->cart)),
                        'payment_method' => $data['payment_method'],
                        'payments' => [
                            [
                                'payment_method' => $data['payment_method'],
                                'amount' => $data['amount_paid'],
                            ]
                        ],
                        'discount_amount' => $this->discount,
                        'tax_amount' => $this->tax,
                    ];

                    $transaction = app(TransactionService::class)->create(auth()->user(), $transactionData);

                    Notification::make()
                        ->success()
                        ->title('Transaksi Berhasil')
                        ->body('Invoice: ' . $transaction->invoice_number)
                        ->send();

                    $this->clearCart();
                    
                    $this->dispatch('open-receipt', url: route('pos.receipt', $transaction->id));
                    
                } catch (\Exception $e) {
                    Notification::make()
                        ->danger()
                        ->title('Transaksi Gagal')
                        ->body($e->getMessage())
                        ->send();
                }
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->closeRegisterAction(),
        ];
    }
}

