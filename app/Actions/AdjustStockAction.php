<?php

namespace App\Actions;

use App\Enums\MovementType;
use App\Models\Branch;
use App\Models\RawMaterial;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdjustStockAction
{
    /**
     * Perform a branch-isolated stock adjustment or restock.
     *
     * For Adjustment (Opname): $qty is the NEW absolute physical stock count.
     * For In (Restock):        $qty is the quantity ADDED to existing branch stock.
     *
     * @param  MovementType  $type           MovementType::In|Adjustment|Opname
     * @param  string        $qty            The new absolute qty (for Adjustment/Opname) or added qty (for In)
     * @param  string|null   $reasonCategory Mandatory for Adjustment/Opname if there is a variance
     * @param  string|null   $notes          Free-text justification, mandatory when there is a variance
     *
     * @throws \InvalidArgumentException
     */
    public function execute(
        RawMaterial $material,
        Branch $branch,
        string $qty,
        MovementType $type,
        User $actor,
        ?string $reasonCategory = null,
        ?string $notes = null
    ): StockMovement {
        if (bccomp($qty, '0', 4) < 0) {
            throw new \InvalidArgumentException('Quantity tidak boleh negatif.');
        }

        if (!in_array($type, [MovementType::In, MovementType::Adjustment, MovementType::Opname])) {
            throw new \InvalidArgumentException('Tipe mutasi tidak valid untuk penyesuaian manual.');
        }

        return DB::transaction(function () use ($material, $branch, $qty, $type, $actor, $reasonCategory, $notes) {
            // Lock the pivot row for this branch+material
            $pivot = DB::table('branch_raw_material')
                ->where('branch_id', $branch->id)
                ->where('raw_material_id', $material->id)
                ->lockForUpdate()
                ->first();

            // Auto-provision pivot row if not present
            if (!$pivot) {
                DB::table('branch_raw_material')->insert([
                    'branch_id'       => $branch->id,
                    'raw_material_id' => $material->id,
                    'stock_qty'       => 0,
                    'min_stock_qty'   => $material->min_stock_qty,
                    'cost_per_unit'   => $material->cost_per_unit,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
                $pivot = DB::table('branch_raw_material')
                    ->where('branch_id', $branch->id)
                    ->where('raw_material_id', $material->id)
                    ->first();
            }

            $qtyBefore = (string) $pivot->stock_qty;

            [$qtyAfter, $movedQty] = match ($type) {
                MovementType::In         => [
                    bcadd($qtyBefore, $qty, 4),
                    $qty,
                ],
                MovementType::Adjustment,
                MovementType::Opname     => [
                    $qty,                                    // absolute set
                    bcsub($qty, $qtyBefore, 4),             // delta (can be negative)
                ],
                default => [$qtyBefore, '0'],
            };

            // Validate: opname/adjustment with variance MUST have reason + notes
            if (
                in_array($type, [MovementType::Adjustment, MovementType::Opname]) &&
                bccomp($qtyAfter, $qtyBefore, 4) !== 0
            ) {
                if (empty($reasonCategory)) {
                    throw new \InvalidArgumentException('Kategori alasan wajib diisi jika ada selisih stok.');
                }
                if (empty(trim((string) $notes))) {
                    throw new \InvalidArgumentException('Catatan penjelasan selisih wajib diisi.');
                }
            }

            // Update the pivot row
            DB::table('branch_raw_material')
                ->where('branch_id', $branch->id)
                ->where('raw_material_id', $material->id)
                ->update([
                    'stock_qty'  => $qtyAfter,
                    'updated_at' => now(),
                ]);

            // Also update moving average cost_per_unit in pivot for restock
            if ($type === MovementType::In && bccomp($qty, '0', 4) > 0) {
                // Moving average: preserve per-branch cost
                $oldCost  = (float) ($pivot->cost_per_unit ?? 0);
                $oldStock = (float) $qtyBefore;
                $addQty   = (float) $qty;
                // Cost updating is handled separately through purchase UI — just track qty here
                // The purchase cost update can be triggered by a dedicated purchase workflow
            }

            return StockMovement::create([
                'raw_material_id' => $material->id,
                'branch_id'       => $branch->id,
                'reference_type'  => null,
                'reference_id'    => null,
                'movement_type'   => $type,
                'qty'             => abs((float) $movedQty),
                'qty_before'      => $qtyBefore,
                'qty_after'       => $qtyAfter,
                'reason_category' => $reasonCategory,
                'notes'           => $notes,
                'created_by'      => $actor->id,
            ]);
        });
    }

    /**
     * Update the cost_per_unit in the branch pivot using the Moving Average formula.
     * Called when a restock/purchase is submitted for a specific branch.
     */
    public function applyMovingAverageCost(
        RawMaterial $material,
        Branch $branch,
        float $purchaseQty,
        float $purchaseTotalPrice,
        User $actor,
        ?string $notes = null
    ): StockMovement {
        return DB::transaction(function () use ($material, $branch, $purchaseQty, $purchaseTotalPrice, $actor, $notes) {
            $pivot = DB::table('branch_raw_material')
                ->where('branch_id', $branch->id)
                ->where('raw_material_id', $material->id)
                ->lockForUpdate()
                ->first();

            if (!$pivot) {
                DB::table('branch_raw_material')->insert([
                    'branch_id'       => $branch->id,
                    'raw_material_id' => $material->id,
                    'stock_qty'       => 0,
                    'min_stock_qty'   => $material->min_stock_qty,
                    'cost_per_unit'   => $material->cost_per_unit,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
                $pivot = DB::table('branch_raw_material')
                    ->where('branch_id', $branch->id)
                    ->where('raw_material_id', $material->id)
                    ->first();
            }

            $oldStock = (float) $pivot->stock_qty;
            $oldCost  = (float) $pivot->cost_per_unit;

            $newPricePerUnit = $purchaseTotalPrice / $purchaseQty;
            $newStock        = $oldStock + $purchaseQty;

            // Moving Average Formula
            $newCost = $newStock > 0
                ? (($oldStock * $oldCost) + ($purchaseQty * $newPricePerUnit)) / $newStock
                : $newPricePerUnit;

            $qtyBefore = (string) $oldStock;
            $qtyAfter  = (string) $newStock;

            DB::table('branch_raw_material')
                ->where('branch_id', $branch->id)
                ->where('raw_material_id', $material->id)
                ->update([
                    'stock_qty'    => $qtyAfter,
                    'cost_per_unit' => round($newCost, 2),
                    'updated_at'   => now(),
                ]);

            return StockMovement::create([
                'raw_material_id' => $material->id,
                'branch_id'       => $branch->id,
                'movement_type'   => MovementType::In,
                'qty'             => $purchaseQty,
                'qty_before'      => $qtyBefore,
                'qty_after'       => $qtyAfter,
                'reason_category' => 'restock',
                'notes'           => $notes ?? "Restock Rp " . number_format($purchaseTotalPrice, 0, ',', '.') . " (Moving Average disesuaikan)",
                'created_by'      => $actor->id,
            ]);
        });
    }
}
