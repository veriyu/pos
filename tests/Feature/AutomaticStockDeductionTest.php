<?php

use App\Enums\PaymentMethod;
use App\Enums\RegisterStatus;
use App\Models\Branch;
use App\Models\CashRegister;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\RawMaterial;
use App\Models\RecipeItem;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->branchA = Branch::create(['name' => 'Branch A', 'code' => 'BRA', 'address' => 'Test', 'payment_methods' => ['cash', 'qris', 'card']]);
    $this->branchB = Branch::create(['name' => 'Branch B', 'code' => 'BRB', 'address' => 'Test', 'payment_methods' => ['cash', 'qris', 'card']]);

    // create a user with a factory, ensure branch is set
    $this->user = User::factory()->create(['branch_id' => $this->branchA->id]);

    $this->register = CashRegister::create([
        'branch_id' => $this->branchA->id,
        'user_id' => $this->user->id,
        'register_code' => 'REG-001',
        'opening_cash' => 100000,
        'status' => RegisterStatus::Open,
        'opened_at' => now(),
    ]);

    $this->unit = Unit::create(['name' => 'Gram', 'abbreviation' => 'g']);
    $this->category = ProductCategory::create(['name' => 'Foods']);
    
    $this->transactionService = app(TransactionService::class);
});

function createMaterial(string $name, int $unitId): RawMaterial {
    return RawMaterial::create([
        'name' => $name,
        'unit_id' => $unitId,
        'min_stock_qty' => 10,
        'is_active' => true
    ]);
}

function createProduct(string $name, string $sku, int $categoryId): Product {
    return Product::create([
        'name' => $name,
        'sku' => $sku,
        'category_id' => $categoryId,
        'sell_price' => 50000,
        'is_active' => true,
        'is_available' => true
    ]);
}

function setStock(int $branchId, int $rawMaterialId, float $qty) {
    DB::table('branch_raw_material')->updateOrInsert(
        ['branch_id' => $branchId, 'raw_material_id' => $rawMaterialId],
        [
            'stock_qty' => $qty,
            'cost_per_unit' => 1000,
            'updated_at' => now(),
            'created_at' => now(),
            'min_stock_qty' => 0
        ]
    );
}

function getStock(int $branchId, int $rawMaterialId): float {
    return (float) DB::table('branch_raw_material')
        ->where('branch_id', $branchId)
        ->where('raw_material_id', $rawMaterialId)
        ->value('stock_qty');
}

test('TS-01: Happy Path - Single product deduction', function () {
    $material = createMaterial('Sugar', $this->unit->id);
    $product = createProduct('Sweet Tea', 'TEA-01', $this->category->id);
    RecipeItem::create(['product_id' => $product->id, 'raw_material_id' => $material->id, 'qty_used' => 20]);
    setStock($this->branchA->id, $material->id, 100);

    $this->transactionService->create($this->user, [
        'items' => [
            ['product_id' => $product->id, 'qty' => 2] // 2 teas * 20 sugar = 40
        ],
        'payment_method' => 'cash',
        'payments' => [['payment_method' => 'cash', 'amount' => 100000]]
    ]);

    $stockAfter = getStock($this->branchA->id, $material->id);
    expect($stockAfter)->toEqual(60.0);

    $movements = StockMovement::where('raw_material_id', $material->id)->get();
    expect($movements)->toHaveCount(1);
    expect((float)$movements->first()->qty)->toEqual(40.0);
    expect($movements->first()->notes)->not->toContain('Negative Balance Warning');
});

test('TS-02: Aggregation - Multiple products same material', function () {
    $material = createMaterial('Sugar', $this->unit->id);
    $tea = createProduct('Sweet Tea', 'TEA-01', $this->category->id);
    $coffee = createProduct('Coffee', 'COF-01', $this->category->id);
    
    RecipeItem::create(['product_id' => $tea->id, 'raw_material_id' => $material->id, 'qty_used' => 20]);
    RecipeItem::create(['product_id' => $coffee->id, 'raw_material_id' => $material->id, 'qty_used' => 15]);
    
    setStock($this->branchA->id, $material->id, 100);

    $this->transactionService->create($this->user, [
        'items' => [
            ['product_id' => $tea->id, 'qty' => 1], // 20
            ['product_id' => $coffee->id, 'qty' => 2] // 30
        ],
        'payment_method' => 'cash',
        'payments' => [['payment_method' => 'cash', 'amount' => 200000]]
    ]);

    // Total needed: 50. Stock should be 50.
    $stockAfter = getStock($this->branchA->id, $material->id);
    expect($stockAfter)->toEqual(50.0);
    
    // Test that stock movement is created for the total 50.
    $movement = StockMovement::where('raw_material_id', $material->id)->first();
    expect((float)$movement->qty)->toEqual(50.0);
});

test('TS-03: No Recipe - Product without recipe succeeds', function () {
    $product = createProduct('Plain Water', 'WTR-01', $this->category->id);

    $transaction = $this->transactionService->create($this->user, [
        'items' => [
            ['product_id' => $product->id, 'qty' => 5]
        ],
        'payment_method' => 'cash',
        'payments' => [['payment_method' => 'cash', 'amount' => 300000]]
    ]);

    expect($transaction->id)->toBeGreaterThan(0);
    expect(StockMovement::count())->toEqual(0);
});

test('TS-04: Negative Balance - Allowance without blocking', function () {
    $material = createMaterial('Sugar', $this->unit->id);
    $product = createProduct('Sweet Tea', 'TEA-01', $this->category->id);
    RecipeItem::create(['product_id' => $product->id, 'raw_material_id' => $material->id, 'qty_used' => 20]);
    setStock($this->branchA->id, $material->id, 10); // Only 10 available!

    $this->transactionService->create($this->user, [
        'items' => [
            ['product_id' => $product->id, 'qty' => 1] // Needs 20
        ],
        'payment_method' => 'cash',
        'payments' => [['payment_method' => 'cash', 'amount' => 50000]]
    ]);

    $stockAfter = getStock($this->branchA->id, $material->id);
    expect($stockAfter)->toEqual(-10.0);

    $movement = StockMovement::where('raw_material_id', $material->id)->first();
    expect($movement->notes)->toContain('Negative Balance Warning');
});

test('TS-05: Branch Isolation - Only deducts from correct branch', function () {
    $material = createMaterial('Sugar', $this->unit->id);
    $product = createProduct('Sweet Tea', 'TEA-01', $this->category->id);
    RecipeItem::create(['product_id' => $product->id, 'raw_material_id' => $material->id, 'qty_used' => 20]);
    
    setStock($this->branchA->id, $material->id, 100);
    setStock($this->branchB->id, $material->id, 100);

    $this->transactionService->create($this->user, [
        'items' => [
            ['product_id' => $product->id, 'qty' => 1]
        ],
        'payment_method' => 'cash',
        'payments' => [['payment_method' => 'cash', 'amount' => 50000]]
    ]);

    expect(getStock($this->branchA->id, $material->id))->toEqual(80.0);
    expect(getStock($this->branchB->id, $material->id))->toEqual(100.0);
});

test('TS-06: Concurrency and precision handled correctly (simulated sequential)', function () {
    $material = createMaterial('Precision Material', $this->unit->id);
    $product = createProduct('Chemical A', 'CHEM-01', $this->category->id);
    
    // Using fractional recipe: 0.333
    RecipeItem::create(['product_id' => $product->id, 'raw_material_id' => $material->id, 'qty_used' => 0.333]);
    setStock($this->branchA->id, $material->id, 10);

    for ($i = 0; $i < 3; $i++) {
        $this->transactionService->create($this->user, [
            'items' => [
                ['product_id' => $product->id, 'qty' => 1]
            ],
            'payment_method' => 'cash',
            'payments' => [['payment_method' => 'cash', 'amount' => 50000]]
        ]);
    }

    // 10 - (0.333 * 3) = 10 - 0.999 = 9.001
    $stockAfter = getStock($this->branchA->id, $material->id);
    expect(round($stockAfter, 3))->toEqual(9.001);
});
