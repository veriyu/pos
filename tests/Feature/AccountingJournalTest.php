<?php

use App\Models\User;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\CashRegister;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\TransactionPayment;
use App\Models\Account;
use App\Services\CashRegisterService;
use App\Services\AccountingService;
use App\Enums\RegisterStatus;
use App\Enums\TransactionStatus;
use App\Enums\PaymentMethod;
use Database\Seeders\AccountSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    // Seed standard chart of accounts
    $this->seed(AccountSeeder::class);
});

test('it generates a mathematically balanced journal entry when closing shift', function () {
    // 1. Create cashier user
    $user = User::factory()->create();

    // 2. Open Cash Register with Rp 100,000 opening cash
    $cashRegisterService = app(CashRegisterService::class);
    $register = $cashRegisterService->open($user, '100000.00', 'Shift Pagi');

    // 3. Create a category
    $category = ProductCategory::create([
        'name' => 'Minuman',
        'slug' => 'minuman',
    ]);

    // 4. Create dummy product with cost_price and sell_price
    $product = Product::create([
        'category_id'  => $category->id,
        'sku'          => 'TEST-PROD-001',
        'name'         => 'Kopi Test',
        'cost_price'   => 5000.00,
        'sell_price'   => 15000.00,
        'is_available' => true,
        'is_active'    => true,
    ]);

    // 5. Create a transaction with Cash Payment (Rp 15,000)
    $tx1 = Transaction::create([
        'invoice_number'   => 'INV-001',
        'cash_register_id' => $register->id,
        'user_id'          => $user->id,
        'subtotal'         => 15000.00,
        'discount_amount'  => 0.00,
        'tax_amount'       => 0.00,
        'grand_total'      => 15000.00,
        'paid_amount'      => 20000.00,
        'change_amount'    => 5000.00,
        'payment_method'   => PaymentMethod::Cash,
        'status'           => TransactionStatus::Completed,
    ]);

    TransactionItem::create([
        'transaction_id' => $tx1->id,
        'product_id'     => $product->id,
        'product_name'   => $product->name,
        'product_sku'    => $product->sku,
        'unit_price'     => 15000.00,
        'cost_price'     => 5000.00,
        'qty'            => 1,
        'discount_amount'=> 0.00,
        'line_total'     => 15000.00,
    ]);

    TransactionPayment::create([
        'transaction_id' => $tx1->id,
        'payment_method' => 'cash',
        'amount'         => 15000.00,
    ]);

    // 6. Create a transaction with QRIS Payment (Rp 15,000)
    $tx2 = Transaction::create([
        'invoice_number'   => 'INV-002',
        'cash_register_id' => $register->id,
        'user_id'          => $user->id,
        'subtotal'         => 15000.00,
        'discount_amount'  => 0.00,
        'tax_amount'       => 1500.00, // 10% PPN
        'grand_total'      => 16500.00,
        'paid_amount'      => 16500.00,
        'change_amount'    => 0.00,
        'payment_method'   => PaymentMethod::Qris,
        'status'           => TransactionStatus::Completed,
    ]);

    TransactionItem::create([
        'transaction_id' => $tx2->id,
        'product_id'     => $product->id,
        'product_name'   => $product->name,
        'product_sku'    => $product->sku,
        'unit_price'     => 15000.00,
        'cost_price'     => 5000.00,
        'qty'            => 1,
        'discount_amount'=> 0.00,
        'line_total'     => 15000.00,
    ]);

    TransactionPayment::create([
        'transaction_id' => $tx2->id,
        'payment_method' => 'qris',
        'amount'         => 16500.00,
    ]);

    // 7. Close the shift with actual physical cash counted = Rp 110,000 (Expect shortage of Rp 5,000)
    // Expected cash inside register: opening (100k) + cash payments (15k) = 115k
    // Cash counted: 110k -> shortage of 5k (variance = -5000)
    
    $closedRegister = $cashRegisterService->close($register, '110000.00', 'Shift closed');

    expect($closedRegister->status)->toBe(RegisterStatus::Closed);
    expect($closedRegister->cash_difference)->toBe('-5000.00');

    // 8. Verify Journal Entries
    $journal = $closedRegister->journalEntries()->first();
    expect($journal)->not->toBeNull();
    expect($journal->isBalanced())->toBeTrue();

    // Sum debits and credits of journal entry items
    $totalDebit = $journal->items()->sum('debit');
    $totalCredit = $journal->items()->sum('credit');

    // Debits:
    // Kas Di Tangan (110k closing - 100k opening) = +10,000
    // QRIS = 16,500
    // Beban Selisih Kas = 5,000
    // HPP = 10,000 (5,000 cost * 2 items)
    // Total Debit = 10,000 + 16,500 + 5,000 + 10,000 = 41,500

    // Credits:
    // Penjualan = 30,000 (15k + 15k subtotal)
    // Utang PPN = 1,500
    // Persediaan = 10,000
    // Total Credit = 30,000 + 1,500 + 10,000 = 41,500

    expect($totalDebit)->toEqual('41500.00');
    expect($totalCredit)->toEqual('41500.00');
});
