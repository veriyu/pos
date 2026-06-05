<?php

use App\Models\Branch;
use App\Models\RawMaterial;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Unit;
use App\Services\PurchaseReturnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->branch = Branch::create(['name' => 'Branch Test', 'code' => 'BRT', 'address' => 'Test', 'payment_methods' => ['cash']]);
    $this->user = User::factory()->create(['branch_id' => $this->branch->id]);
    $this->supplier = Supplier::create(['name' => 'Test Supplier', 'is_active' => true]);
    $this->unit = Unit::create(['name' => 'Kg', 'abbreviation' => 'kg']);
    
    $this->material = RawMaterial::create([
        'name' => 'Gula',
        'unit_id' => $this->unit->id,
        'min_stock_qty' => 10,
        'is_active' => true
    ]);

    $this->service = app(PurchaseReturnService::class);
});

function setReturnStock(int $branchId, int $rawMaterialId, float $qty) {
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

function getReturnStock(int $branchId, int $rawMaterialId): float {
    return (float) DB::table('branch_raw_material')
        ->where('branch_id', $branchId)
        ->where('raw_material_id', $rawMaterialId)
        ->value('stock_qty');
}

test('PR-01: Happy Path - Purchase return successfully deducts stock', function () {
    setReturnStock($this->branch->id, $this->material->id, 100);

    $return = $this->service->create([
        'branch_id' => $this->branch->id,
        'supplier_id' => $this->supplier->id,
        'notes' => 'Retur karena rusak',
        'items' => [
            [
                'raw_material_id' => $this->material->id,
                'qty' => 20,
                'cost_per_unit' => 1000
            ]
        ]
    ], $this->user);

    expect($return->id)->toBeGreaterThan(0);
    expect(getReturnStock($this->branch->id, $this->material->id))->toEqual(80.0);

    $movement = \App\Models\StockMovement::where('reference_type', \App\Models\PurchaseReturn::class)
        ->where('reference_id', $return->id)
        ->first();
    
    expect($movement)->not->toBeNull();
    expect((float)$movement->qty)->toEqual(20.0);
    expect($movement->movement_type->value)->toEqual('out');
});

test('PR-02: Validation - Blocks return if stock is insufficient', function () {
    setReturnStock($this->branch->id, $this->material->id, 10);

    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Stok tidak mencukupi');

    $this->service->create([
        'branch_id' => $this->branch->id,
        'supplier_id' => $this->supplier->id,
        'items' => [
            [
                'raw_material_id' => $this->material->id,
                'qty' => 50,
                'cost_per_unit' => 1000
            ]
        ]
    ], $this->user);
});
