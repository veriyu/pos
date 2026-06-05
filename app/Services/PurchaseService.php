<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Models\Branch;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\RawMaterial;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseService
{
    /**
     * Create a purchase and immediately apply stock‑in.
     *
     * @param array $data   Expected keys: branch_id, supplier_id, notes, items (array of ['raw_material_id','qty','cost_per_unit'])
     * @param User $user    User performing the operation (creator & created_by for stock movements)
     * @return Purchase
     */
    public function create(array $data, User $user): Purchase
    {
        return DB::transaction(function () use ($data, $user) {
            // 1. Create the purchase record (status always completed)
            $purchase = Purchase::create([
                'branch_id'   => $data['branch_id'] ?? Branch::first()->id,
                'user_id'     => $user->id,
                'supplier_id' => $data['supplier_id'],
                'status'      => \App\Enums\PurchaseStatus::Completed,
                'notes'       => $data['notes'] ?? null,
            ]);

            // 2. Iterate items, create PurchaseItem, update pivot, record StockMovement, recalc cost
            foreach ($data['items'] as $itemData) {
                $item = PurchaseItem::create([
                    'purchase_id'      => $purchase->id,
                    'raw_material_id' => $itemData['raw_material_id'],
                    'qty'              => $itemData['qty'],
                    'cost_per_unit'    => $itemData['cost_per_unit'],
                ]);

                // Update pivot stock_qty (branch_raw_material)
                $pivot = DB::table('branch_raw_material')
                    ->where('branch_id', $purchase->branch_id)
                    ->where('raw_material_id', $item->raw_material_id)
                    ->first();

                $stockBefore = $pivot ? $pivot->stock_qty : 0;
                $stockAfter  = $stockBefore + $item->qty;

                DB::table('branch_raw_material')
                    ->updateOrInsert(
                        ['branch_id' => $purchase->branch_id, 'raw_material_id' => $item->raw_material_id],
                        ['stock_qty' => $stockAfter, 'updated_at' => now()]
                    );

                // Record stock movement (IN)
                StockMovement::create([
                    'raw_material_id' => $item->raw_material_id,
                    'branch_id'       => $purchase->branch_id,
                    'reference_type'  => Purchase::class,
                    'reference_id'    => $purchase->id,
                    'movement_type'   => MovementType::In,
                    'qty'             => $item->qty,
                    'qty_before'      => $stockBefore,
                    'qty_after'       => $stockAfter,
                    'reason_category' => 'purchase',
                    'notes'           => 'Pembelian bahan baku – ' . ($purchase->supplier->name ?? ''),
                    'created_by'      => $user->id,
                ]);

                // Recalculate moving‑average cost for the raw material in this branch
                $this->recalculateCost($purchase->branch_id, $item->raw_material_id);
            }

            // Record Journal Entry
            app(\App\Services\AccountingService::class)->generateJournalForPurchase($purchase);

            return $purchase;
        });
    }

    /**
     * Recalculate moving‑average cost for a raw material in a branch.
     */
    protected function recalculateCost(int $branchId, int $rawMaterialId): void
    {
        // Pull current aggregate from pivot (if exists)
        $pivot = DB::table('branch_raw_material')
            ->where('branch_id', $branchId)
            ->where('raw_material_id', $rawMaterialId)
            ->first();
        if (! $pivot) {
            return;
        }

        // Total cost = sum of (qty * cost_per_unit) from all purchases for this branch & material
        $total = DB::table('purchase_items')
            ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->where('purchases.branch_id', $branchId)
            ->where('purchase_items.raw_material_id', $rawMaterialId)
            ->selectRaw('SUM(purchase_items.qty * purchase_items.cost_per_unit) as total_cost, SUM(purchase_items.qty) as total_qty')
            ->first();

        if ($total && $total->total_qty > 0) {
            $average = $total->total_cost / $total->total_qty;
            DB::table('branch_raw_material')
                ->where('branch_id', $branchId)
                ->where('raw_material_id', $rawMaterialId)
                ->update([
                    'cost_per_unit' => $average,
                    'updated_at'    => now(),
                ]);
        }
    }
}

?>
