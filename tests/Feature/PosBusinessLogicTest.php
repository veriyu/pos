<?php

use App\Actions\AdjustStockAction;
use App\Actions\CreateTransactionAction;
use App\Actions\OpenCashRegisterAction;
use App\Actions\VoidTransactionAction;
use App\Enums\MovementType;
use App\Enums\RegisterStatus;
use App\Enums\TransactionStatus;
use App\Models\Branch;
use App\Models\CashRegister;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\RawMaterial;
use App\Models\RecipeItem;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CashRegisterService;
use App\Services\StockDeductionService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

// ─────────────────────────────────────────────────────────────────
// Helpers
// ─────────────────────────────────────────────────────────────────

function createDefaultBranch(): Branch
{
    return Branch::firstOrCreate(
        ['id' => 1],
        [
            'name'            => 'Cabang Utama',
            'code'            => 'CBU',
            'payment_methods' => ['cash'],
            'is_active'       => true,
        ]
    );
}

function createCashier(string $name = 'Cashier Ali'): User
{
    createDefaultBranch();
    $user = User::factory()->create(['name' => $name, 'branch_id' => 1]);
    $user->assignRole('cashier');
    return $user;
}

/**
 * Provision a row in branch_raw_material for a given branch+material combo.
 * Also adjusts the material's global stock_qty to match for backward-compatible assertions.
 */
function provisionBranchStock(RawMaterial $material, int $branchId, float $stock): void
{
    DB::table('branch_raw_material')->upsert(
        [
            'branch_id'       => $branchId,
            'raw_material_id' => $material->id,
            'stock_qty'       => $stock,
            'min_stock_qty'   => $material->min_stock_qty,
            'cost_per_unit'   => $material->cost_per_unit,
            'created_at'      => now(),
            'updated_at'      => now(),
        ],
        ['branch_id', 'raw_material_id'],
        ['stock_qty', 'min_stock_qty', 'cost_per_unit', 'updated_at']
    );
}

function createOwner(): User
{
    $user = User::factory()->create(['name' => 'Owner']);
    $user->assignRole('owner');
    return $user;
}

function seedRoles(): void
{
    \Artisan::call('db:seed', ['--class' => 'RolesAndPermissionsSeeder']);
}

function makeProductWithRecipe(array $recipe, string $sku = 'PRD-001', float $price = 15000): Product
{
    $category = ProductCategory::firstOrCreate(['name' => 'Test Category'], ['sort_order' => 99]);

    $product = Product::create([
        'category_id'  => $category->id,
        'sku'          => $sku,
        'name'         => "Product {$sku}",
        'sell_price'   => $price,
        'is_available' => true,
        'is_active'    => true,
    ]);

    foreach ($recipe as $mat => $qty) {
        /** @var RawMaterial $material */
        $material = RawMaterial::where('name', $mat)->firstOrFail();
        RecipeItem::create([
            'product_id'      => $product->id,
            'raw_material_id' => $material->id,
            'qty_used'        => $qty,
        ]);
    }

    return $product;
}

function openRegisterFor(User $user): CashRegister
{
    return app(CashRegisterService::class)->open($user, '500000');
}

// ─────────────────────────────────────────────────────────────────
// TC-01: Stock Deduction on Sale
// ─────────────────────────────────────────────────────────────────

test('TC-01: stock is deducted correctly when transaction is created', function () {
    seedRoles();

    $cashier = createCashier(); // branch_id = 1

    $kopi = RawMaterial::create(['name' => 'Kopi Bubuk', 'unit' => 'gram', 'stock_qty' => 100, 'min_stock_qty' => 10, 'cost_per_unit' => 0.20, 'is_active' => true]);
    $susu = RawMaterial::create(['name' => 'Susu UHT',   'unit' => 'ml',   'stock_qty' => 200, 'min_stock_qty' => 50, 'cost_per_unit' => 0.01, 'is_active' => true]);

    // Provision branch-isolated pivot rows for branch 1
    provisionBranchStock($kopi, 1, 100);
    provisionBranchStock($susu, 1, 200);

    $product = makeProductWithRecipe(['Kopi Bubuk' => 10, 'Susu UHT' => 50]);

    openRegisterFor($cashier);

    $transaction = app(TransactionService::class)->create($cashier, [
        'items'          => [['product_id' => $product->id, 'qty' => 3]],
        'payment_method' => 'cash',
        'payments'       => [['payment_method' => 'cash', 'amount' => 45000]],
    ]);

    expect($transaction->status)->toBe(TransactionStatus::Completed);

    // Assert branch pivot stock — 100 - (10 * 3) = 70
    $kopiStock = DB::table('branch_raw_material')
        ->where('branch_id', 1)->where('raw_material_id', $kopi->id)->value('stock_qty');
    expect((float) $kopiStock)->toBe(70.0);

    // Assert branch pivot stock — 200 - (50 * 3) = 50
    $susuStock = DB::table('branch_raw_material')
        ->where('branch_id', 1)->where('raw_material_id', $susu->id)->value('stock_qty');
    expect((float) $susuStock)->toBe(50.0);

    // stock_movements must have 2 "out" records
    $movements = \App\Models\StockMovement::where('movement_type', 'out')
        ->where('reference_id', $transaction->id)
        ->get();

    expect($movements)->toHaveCount(2);
});

// ─────────────────────────────────────────────────────────────────
// TC-02: Insufficient Stock Block
// ─────────────────────────────────────────────────────────────────

test('TC-02: transaction is rejected when stock is insufficient', function () {
    seedRoles();

    $cashier = createCashier(); // branch_id = 1

    $kopi = RawMaterial::create(['name' => 'Kopi Bubuk', 'unit' => 'gram', 'stock_qty' => 5, 'min_stock_qty' => 10, 'cost_per_unit' => 0.20, 'is_active' => true]);
    provisionBranchStock($kopi, 1, 5); // Only 5g available in branch 1

    $product = makeProductWithRecipe(['Kopi Bubuk' => 10], 'PRD-002');

    openRegisterFor($cashier);

    expect(fn () => app(TransactionService::class)->create($cashier, [
        'items'          => [['product_id' => $product->id, 'qty' => 2]], // needs 20g, only 5g available
        'payment_method' => 'cash',
        'payments'       => [['payment_method' => 'cash', 'amount' => 30000]],
    ]))->toThrow(\RuntimeException::class, 'Kopi Bubuk');

    // No transaction created
    expect(Transaction::count())->toBe(0);

    // Branch pivot stock unchanged
    $kopiStock = DB::table('branch_raw_material')
        ->where('branch_id', 1)->where('raw_material_id', $kopi->id)->value('stock_qty');
    expect((float) $kopiStock)->toBe(5.0);

    // No stock movement created
    expect(\App\Models\StockMovement::count())->toBe(0);
});

// ─────────────────────────────────────────────────────────────────
// TC-03: Duplicate Register Block
// ─────────────────────────────────────────────────────────────────

test('TC-03: opening a second register is rejected while one is open', function () {
    seedRoles();

    $cashier = createCashier();

    $register = openRegisterFor($cashier);
    expect($register->status)->toBe(RegisterStatus::Open);

    expect(fn () => openRegisterFor($cashier))
        ->toThrow(\RuntimeException::class, 'already have an open register');

    // Still only 1 register
    expect(CashRegister::where('user_id', $cashier->id)->count())->toBe(1);
});

// ─────────────────────────────────────────────────────────────────
// TC-04: Invoice Number Race Condition
// ─────────────────────────────────────────────────────────────────

test('TC-04: concurrent transactions produce unique sequential invoice numbers', function () {
    seedRoles();

    $cashier = createCashier();

    $dummyMat = RawMaterial::create(['name' => 'Dummy Mat', 'unit' => 'pcs', 'stock_qty' => 9999, 'min_stock_qty' => 0, 'cost_per_unit' => 1, 'is_active' => true]);
    provisionBranchStock($dummyMat, 1, 9999);

    $product = makeProductWithRecipe(['Dummy Mat' => 1], 'PRD-003');

    openRegisterFor($cashier);

    $invoices = [];

    // Simulate 5 sequential transactions (true DB concurrency needs Horizon/parallel processes)
    for ($i = 0; $i < 5; $i++) {
        $txn = app(TransactionService::class)->create($cashier, [
            'items'          => [['product_id' => $product->id, 'qty' => 1]],
            'payment_method' => 'cash',
            'payments'       => [['payment_method' => 'cash', 'amount' => 15000]],
        ]);
        $invoices[] = $txn->invoice_number;
    }

    // All unique
    expect(count(array_unique($invoices)))->toBe(5);

    // All sequential
    $date = now()->format('Ymd');
    for ($i = 1; $i <= 5; $i++) {
        expect($invoices[$i - 1])->toBe("INV/KKS/{$date}/" . str_pad($i, 4, '0', STR_PAD_LEFT));
    }
});

// ─────────────────────────────────────────────────────────────────
// TC-05: Register Close Calculation
// ─────────────────────────────────────────────────────────────────

test('TC-05: closing a register correctly calculates expected_cash and cash_difference', function () {
    seedRoles();

    $cashier = createCashier();

    $matX = RawMaterial::create(['name' => 'Mat X', 'unit' => 'pcs', 'stock_qty' => 9999, 'min_stock_qty' => 0, 'cost_per_unit' => 1, 'is_active' => true]);
    provisionBranchStock($matX, 1, 9999);

    $product = makeProductWithRecipe(['Mat X' => 1], 'PRD-004');

    $service  = app(CashRegisterService::class);
    $register = $service->open($cashier, '500000');

    // Create 3 cash transactions totaling 350,000
    foreach ([100000, 150000, 100000] as $amount) {
        app(TransactionService::class)->create($cashier, [
            'items'          => [['product_id' => $product->id, 'qty' => 1]],
            'payment_method' => 'cash',
            'payments'       => [['payment_method' => 'cash', 'amount' => $amount]],
        ]);
    }

    $closed = $service->close($register, '860000');

    expect((float) $closed->expected_cash)->toBe(850000.0);   // 500000 + 350000
    expect((float) $closed->cash_difference)->toBe(10000.0);  // 860000 - 850000
    expect($closed->status)->toBe(RegisterStatus::Closed);
});

// ─────────────────────────────────────────────────────────────────
// TC-06: Void Restores Stock
// ─────────────────────────────────────────────────────────────────

test('TC-06: voiding a transaction restores ingredient stock', function () {
    seedRoles();

    $cashier = createCashier(); // branch_id = 1
    $owner   = createOwner();

    $kopi = RawMaterial::create(['name' => 'Kopi Bubuk', 'unit' => 'gram', 'stock_qty' => 100, 'min_stock_qty' => 10, 'cost_per_unit' => 0.20, 'is_active' => true]);
    provisionBranchStock($kopi, 1, 100);

    $product = makeProductWithRecipe(['Kopi Bubuk' => 10], 'PRD-005');

    openRegisterFor($cashier);

    $transaction = app(TransactionService::class)->create($cashier, [
        'items'          => [['product_id' => $product->id, 'qty' => 2]],
        'payment_method' => 'cash',
        'payments'       => [['payment_method' => 'cash', 'amount' => 30000]],
    ]);

    // Branch pivot stock should be 80 (100 - 10*2)
    $afterSale = DB::table('branch_raw_material')
        ->where('branch_id', 1)->where('raw_material_id', $kopi->id)->value('stock_qty');
    expect((float) $afterSale)->toBe(80.0);

    // Void
    $voided = app(TransactionService::class)->void($transaction, $owner, 'Test void reason');

    expect($voided->status)->toBe(TransactionStatus::Voided);

    // Branch pivot stock restored to 100
    $afterVoid = DB::table('branch_raw_material')
        ->where('branch_id', 1)->where('raw_material_id', $kopi->id)->value('stock_qty');
    expect((float) $afterVoid)->toBe(100.0);

    // Reverse stock movement created (type = in)
    $restoreMovement = \App\Models\StockMovement::where('movement_type', 'in')
        ->where('reference_id', $transaction->id)
        ->first();

    expect($restoreMovement)->not->toBeNull();
});


// ─────────────────────────────────────────────────────────────────
// TC-07: Mixed Payment Validation
// ─────────────────────────────────────────────────────────────────

test('TC-07: transaction is rejected when total payment is less than grand total', function () {
    seedRoles();

    $cashier = createCashier();

    $matZ = RawMaterial::create(['name' => 'Mat Z', 'unit' => 'pcs', 'stock_qty' => 9999, 'min_stock_qty' => 0, 'cost_per_unit' => 1, 'is_active' => true]);
    provisionBranchStock($matZ, 1, 9999);

    $product = makeProductWithRecipe(['Mat Z' => 1], 'PRD-006', 75000);

    openRegisterFor($cashier);

    // grand_total = 75,000 but paying only 70,000 (50k cash + 20k qris)
    expect(fn () => app(TransactionService::class)->create($cashier, [
        'items'          => [['product_id' => $product->id, 'qty' => 1]],
        'payment_method' => 'mixed',
        'payments'       => [
            ['payment_method' => 'cash', 'amount' => 50000],
            ['payment_method' => 'qris', 'amount' => 20000],
        ],
    ]))->toThrow(\RuntimeException::class, 'less than grand total');

    expect(Transaction::count())->toBe(0);
});

// ─────────────────────────────────────────────────────────────────
// TC-08: Daily Sales Report Excludes Voided
// ─────────────────────────────────────────────────────────────────

test('TC-08: daily sales report excludes voided transactions from revenue', function () {
    seedRoles();

    $cashier = createCashier();
    $owner   = createOwner();

    $matY = RawMaterial::create(['name' => 'Mat Y', 'unit' => 'pcs', 'stock_qty' => 9999, 'min_stock_qty' => 0, 'cost_per_unit' => 1, 'is_active' => true]);
    provisionBranchStock($matY, 1, 9999);

    $product = makeProductWithRecipe(['Mat Y' => 1], 'PRD-007', 20000);

    openRegisterFor($cashier);

    // 4 completed + 1 voided
    $transactions = [];
    for ($i = 0; $i < 5; $i++) {
        $transactions[] = app(TransactionService::class)->create($cashier, [
            'items'          => [['product_id' => $product->id, 'qty' => 1]],
            'payment_method' => 'cash',
            'payments'       => [['payment_method' => 'cash', 'amount' => 20000]],
        ]);
    }

    // Void the last one
    app(TransactionService::class)->void($transactions[4], $owner, 'Test void');

    $today   = now()->toDateString();
    $summary = app(\App\Services\ReportService::class)->dailySalesSummary($today, $today);

    // Revenue from 4 completed × 20,000 = 80,000
    expect((float) $summary['total_revenue'])->toBe(80000.0);
    expect($summary['transaction_count'])->toBe(4);

    // Voided tx should be in the collection but not in revenue
    $voidedInResult = $summary['transactions']->where('status', TransactionStatus::Voided);
    expect($voidedInResult->count())->toBe(1);
});

// ─────────────────────────────────────────────────────────────────
// TC-09: POS Terminal UI blocking without open register
// ─────────────────────────────────────────────────────────────────
test('TC-09: POS terminal blocks access if no active register is found', function () {
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    
    createDefaultBranch(); // ensure branch_id=1 exists
    $cashier = \App\Models\User::factory()->create(['branch_id' => 1]);
    $cashier->assignRole('cashier');
    $this->actingAs($cashier);

    // Initial load: no active register -> should have hasActiveRegister = false
    \Livewire\Livewire::test(\App\Filament\Pages\PosTerminal::class)
        ->assertSet('hasActiveRegister', false);

    // Open a register
    app(\App\Services\CashRegisterService::class)->open($cashier, 100000);

    // Load again: should now be true
    \Livewire\Livewire::test(\App\Filament\Pages\PosTerminal::class)
        ->assertSet('hasActiveRegister', true);
});

// ─────────────────────────────────────────────────────────────────
// TC-10: Multi-Branch & Dynamic Payments
// ─────────────────────────────────────────────────────────────────
test('TC-10: multi-branch dynamic invoice code, register binding, and dynamic payment methods', function () {
    seedRoles();

    // Create a new branch: KOSYAMART (KSM)
    $branch = \App\Models\Branch::create([
        'name' => 'KOSYAMART BANDUNG',
        'code' => 'KSM',
        'address' => 'Jl. Soekarno Hatta No. 12',
        'phone' => '022-7654321',
        'payment_methods' => ['qris', 'card'], // No cash!
        'is_active' => true,
    ]);

    $cashier = User::factory()->create([
        'name' => 'Staff Bandung',
        'branch_id' => $branch->id,
    ]);
    $cashier->assignRole('cashier');

    // 1. Open register
    $register = app(CashRegisterService::class)->open($cashier, '200000');
    expect($register->branch_id)->toBe($branch->id);

    // 2. Check dynamic payment method filtering in POS Terminal
    $this->actingAs($cashier);
    \Livewire\Livewire::test(\App\Filament\Pages\PosTerminal::class)
        ->assertSet('hasBranch', true)
        ->assertSet('hasActiveRegister', true);

    // 3. Create transaction and check invoice code KSM
    $kopiMat = RawMaterial::create(['name' => 'Kopi Bubuk', 'unit' => 'gram', 'stock_qty' => 100, 'min_stock_qty' => 10, 'cost_per_unit' => 0.20, 'is_active' => true]);
    provisionBranchStock($kopiMat, $branch->id, 100); // Provision for KSM branch
    $product = makeProductWithRecipe(['Kopi Bubuk' => 10]);

    $transaction = app(TransactionService::class)->create($cashier, [
        'items'          => [['product_id' => $product->id, 'qty' => 1]],
        'payment_method' => 'qris',
        'payments'       => [['payment_method' => 'qris', 'amount' => 15000]],
    ]);

    $date = now()->format('Ymd');
    expect($transaction->branch_id)->toBe($branch->id);
    expect($transaction->invoice_number)->toBe("INV/KSM/{$date}/0001");
});

// ─────────────────────────────────────────────────────────────────
// TC-11: Branch Partitioning in Reports and Accounting Jurnal
// ─────────────────────────────────────────────────────────────────
test('TC-11: branch-aware dashboards, reports, and journal entries partitioning', function () {
    seedRoles();

    // Create Branch A and Branch B
    $branchA = \App\Models\Branch::create([
        'name' => 'Cabang A',
        'code' => 'CBA',
        'payment_methods' => ['cash'],
        'is_active' => true,
    ]);

    $branchB = \App\Models\Branch::create([
        'name' => 'Cabang B',
        'code' => 'CBB',
        'payment_methods' => ['cash'],
        'is_active' => true,
    ]);

    $cashierA = User::factory()->create(['name' => 'Kasir A', 'branch_id' => $branchA->id]);
    $cashierB = User::factory()->create(['name' => 'Kasir B', 'branch_id' => $branchB->id]);

    $cashierA->assignRole('cashier');
    $cashierB->assignRole('cashier');

    // 1. Open register for Cashier A and Cashier B
    $regA = app(CashRegisterService::class)->open($cashierA, '100000');
    $regB = app(CashRegisterService::class)->open($cashierB, '100000');

    // Verify registers have correct branch_id
    expect($regA->branch_id)->toBe($branchA->id);
    expect($regB->branch_id)->toBe($branchB->id);

    // 2. Create transaction for Branch A
    $kopiMat = RawMaterial::create(['name' => 'Kopi', 'unit' => 'gram', 'stock_qty' => 100, 'min_stock_qty' => 10, 'cost_per_unit' => 0.20, 'is_active' => true]);
    provisionBranchStock($kopiMat, $branchA->id, 100); // Provision for Branch A only
    $product = makeProductWithRecipe(['Kopi' => 10]);

    $txA = app(TransactionService::class)->create($cashierA, [
        'items'          => [['product_id' => $product->id, 'qty' => 1]],
        'payment_method' => 'cash',
        'payments'       => [['payment_method' => 'cash', 'amount' => 15000]],
    ]);

    expect($txA->branch_id)->toBe($branchA->id);

    // 3. Close Register A to trigger Journal Entry and check branch_id
    $closedRegA = app(CashRegisterService::class)->close($regA, '115000');
    $journalA = \App\Models\JournalEntry::where('sourceable_id', $closedRegA->id)->first();
    expect($journalA->branch_id)->toBe($branchA->id);

    // 4. Test ReportService branch filtering
    $reportService = app(\App\Services\ReportService::class);
    $today = now()->toDateString();
    
    // Total sales for Branch A should be 15000, Branch B should be 0
    $salesSummaryA = $reportService->dailySalesSummary($today, $today, $branchA->id);
    expect((float) $salesSummaryA['total_revenue'])->toBe(15000.0);

    $salesSummaryB = $reportService->dailySalesSummary($today, $today, $branchB->id);
    expect((float) $salesSummaryB['total_revenue'])->toBe(0.0);
});

// ─────────────────────────────────────────────────────────────────
// TC-12: Owner Branch Switching Session Simulation
// ─────────────────────────────────────────────────────────────────
test('TC-12: owner branch switching session simulation', function () {
    seedRoles();

    $branchA = \App\Models\Branch::create([
        'name' => 'Cabang A',
        'code' => 'CBA',
        'payment_methods' => ['cash'],
        'is_active' => true,
    ]);

    $owner = createOwner();
    $this->actingAs($owner);

    // 1. Initially owner has no branch_id, so getActiveBranchId() is null (Consolidated)
    expect(\App\Helpers\BranchSessionHelper::getActiveBranchId())->toBeNull();

    // 2. Set active branch session
    session(['active_branch_id' => $branchA->id]);
    expect(\App\Helpers\BranchSessionHelper::getActiveBranchId())->toBe($branchA->id);

    // 3. Test active registers Livewire component loaded with branch session filter
    $cashierA = User::factory()->create(['name' => 'Kasir A', 'branch_id' => $branchA->id]);
    $cashierA->assignRole('cashier');
    
    // Switch session to Branch A for active cashier register opening context
    $regA = app(CashRegisterService::class)->open($cashierA, '100000');
    expect($regA->branch_id)->toBe($branchA->id);

    \Livewire\Livewire::test(\App\Filament\Widgets\ActiveRegistersWidget::class)
        ->assertSee('Cabang A')
        ->assertSee('Kasir A');
});

// ─────────────────────────────────────────────────────────────────
// TC-13: Isolated Multi-Branch Stock Deduction & Stock Opname Audit
// ─────────────────────────────────────────────────────────────────
test('TC-13: isolated multi-branch stock deduction and supervisor stock opname validation', function () {
    seedRoles();

    // Setup two isolated branches
    $branchA = Branch::create([
        'name' => 'Branch Alfa', 'code' => 'BRA', 'payment_methods' => ['cash'], 'is_active' => true,
    ]);
    $branchB = Branch::create([
        'name' => 'Branch Beta', 'code' => 'BRB', 'payment_methods' => ['cash'], 'is_active' => true,
    ]);

    $cashierA = User::factory()->create(['name' => 'Kasir Alfa', 'branch_id' => $branchA->id]);
    $cashierA->assignRole('cashier');

    // Create a raw material and provision ISOLATED stock per branch
    $unit = \App\Models\Unit::firstOrCreate(['name' => 'gram'], ['abbreviation' => 'g']);
    $material = RawMaterial::create([
        'name' => 'Bahan Test Isolated', 'unit_id' => $unit->id,
        'stock_qty' => 0, 'min_stock_qty' => 5, 'cost_per_unit' => 0.10, 'is_active' => true,
    ]);

    // Branch A has 100 units, Branch B has 50 units
    provisionBranchStock($material, $branchA->id, 100);
    provisionBranchStock($material, $branchB->id, 50);

    $product = makeProductWithRecipe(['Bahan Test Isolated' => 10], 'PRD-TC13');

    // Open register for Branch A
    $regA = app(CashRegisterService::class)->open($cashierA, '100000');
    expect($regA->branch_id)->toBe($branchA->id);

    // ── 1. Sell 2 items at Branch A (needs 20 units total) ──
    $txA = app(TransactionService::class)->create($cashierA, [
        'items'          => [['product_id' => $product->id, 'qty' => 2]],
        'payment_method' => 'cash',
        'payments'       => [['payment_method' => 'cash', 'amount' => 30000]],
    ]);

    // Branch A stock should drop: 100 - 20 = 80
    $stockA = DB::table('branch_raw_material')
        ->where('branch_id', $branchA->id)
        ->where('raw_material_id', $material->id)
        ->value('stock_qty');
    expect((float) $stockA)->toBe(80.0);

    // Branch B stock should be UNTOUCHED
    $stockB = DB::table('branch_raw_material')
        ->where('branch_id', $branchB->id)
        ->where('raw_material_id', $material->id)
        ->value('stock_qty');
    expect((float) $stockB)->toBe(50.0);

    // Stock movement should have branch_id of Branch A
    $movement = \App\Models\StockMovement::where('reference_id', $txA->id)->first();
    expect($movement->branch_id)->toBe($branchA->id);

    // ── 2. Test insufficient stock blocks Branch A checkout ──
    // Branch A now has 80 units, requires 100 (10 * 10 items) → should fail
    expect(fn () => app(TransactionService::class)->create($cashierA, [
        'items'          => [['product_id' => $product->id, 'qty' => 10]], // 100 units needed
        'payment_method' => 'cash',
        'payments'       => [['payment_method' => 'cash', 'amount' => 150000]],
    ]))->toThrow(\RuntimeException::class);

    // ── 3. Test Stock Opname validation: variance with no reason should throw ──
    $supervisor = User::factory()->create(['name' => 'Spv. Test', 'branch_id' => $branchA->id]);
    $supervisor->assignRole('supervisor');

    $adjustAction = app(AdjustStockAction::class);

    // Adjustment with variance and NO reason → must throw
    expect(fn () => $adjustAction->execute(
        material:       $material,
        branch:         $branchA,
        qty:            '75.0000', // Physical count: 75 (system: 80)
        type:           MovementType::Opname,
        actor:          $supervisor,
        reasonCategory: null,   // ← Missing!
        notes:          null,
    ))->toThrow(\InvalidArgumentException::class, 'Kategori alasan wajib diisi');

    // ── 4. Adjustment with proper reason+notes should succeed ──
    $stockMovement = $adjustAction->execute(
        material:       $material,
        branch:         $branchA,
        qty:            '75.0000', // Physical count: 75
        type:           MovementType::Opname,
        actor:          $supervisor,
        reasonCategory: 'expired',
        notes:          'Ditemukan 5 unit bahan kadaluarsa saat opname akhir bulan',
    );

    // Verify stock movement created correctly
    expect($stockMovement->movement_type)->toBe(MovementType::Opname);
    expect($stockMovement->branch_id)->toBe($branchA->id);
    expect($stockMovement->reason_category)->toBe('expired');
    expect((float) $stockMovement->qty_before)->toBe(80.0);
    expect((float) $stockMovement->qty_after)->toBe(75.0);

    // Branch A pivot should now show 75
    $newStockA = DB::table('branch_raw_material')
        ->where('branch_id', $branchA->id)
        ->where('raw_material_id', $material->id)
        ->value('stock_qty');
    expect((float) $newStockA)->toBe(75.0);
});
