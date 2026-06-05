<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Models\Branch;
use App\Models\RawMaterial;
use App\Models\StockMovement;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class StockDeductionService
{
    /**
     * Deduct raw material stock for all items in a transaction.
     * Operates against the BRANCH-ISOLATED pivot table (branch_raw_material).
     * Runs inside the caller's DB transaction — does NOT open a new one.
     *
     * @throws \RuntimeException when branch is not set or stock is insufficient
     */
    public function deductForTransaction(Transaction $transaction, int $actorId): void
    {
        $branchId = $transaction->branch_id
            ?? throw new \RuntimeException('Transaction must have a branch_id assigned before deducting stock.');

        $requirements = $this->aggregateRequirements($transaction);

        foreach ($requirements as $rawMaterialId => $required) {
            $pivot = DB::table('branch_raw_material')
                ->where('branch_id', $branchId)
                ->where('raw_material_id', $rawMaterialId)
                ->lockForUpdate()
                ->first();

            if (!$pivot) {
                // Auto-provision this material for the branch if pivot row is missing
                DB::table('branch_raw_material')->insert([
                    'branch_id'       => $branchId,
                    'raw_material_id' => $rawMaterialId,
                    'stock_qty'       => 0,
                    'min_stock_qty'   => 0,
                    'cost_per_unit'   => 0,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
                $pivot = DB::table('branch_raw_material')
                    ->where('branch_id', $branchId)
                    ->where('raw_material_id', $rawMaterialId)
                    ->first();
            }

            $qtyBefore = (string) $pivot->stock_qty;
            $qtyAfter  = bcsub($qtyBefore, (string) $required, 4);

            DB::table('branch_raw_material')
                ->where('branch_id', $branchId)
                ->where('raw_material_id', $rawMaterialId)
                ->update([
                    'stock_qty'  => $qtyAfter,
                    'updated_at' => now(),
                ]);

            $isNegative = bccomp($qtyAfter, '0.0000', 4) < 0;
            $notes = "Auto-deducted for {$transaction->invoice_number}";
            if ($isNegative) {
                $notes .= " (Negative Balance Warning)";
            }

            StockMovement::create([
                'raw_material_id' => $rawMaterialId,
                'branch_id'       => $branchId,
                'reference_type'  => Transaction::class,
                'reference_id'    => $transaction->id,
                'movement_type'   => MovementType::Out,
                'qty'             => $required,
                'qty_before'      => $qtyBefore,
                'qty_after'       => $qtyAfter,
                'reason_category' => 'sale',
                'notes'           => $notes,
                'created_by'      => $actorId,
            ]);
        }
    }

    /**
     * Restore stock for all items in a voided transaction.
     * Operates against the BRANCH-ISOLATED pivot table (branch_raw_material).
     */
    public function restoreForVoidedTransaction(Transaction $transaction, int $actorId): void
    {
        $branchId = $transaction->branch_id
            ?? throw new \RuntimeException('Transaction must have a branch_id assigned.');

        $requirements = $this->aggregateRequirements($transaction);

        foreach ($requirements as $rawMaterialId => $required) {
            $pivot = DB::table('branch_raw_material')
                ->where('branch_id', $branchId)
                ->where('raw_material_id', $rawMaterialId)
                ->lockForUpdate()
                ->first();

            if (!$pivot) {
                continue; // Nothing to restore if pivot doesn't exist
            }

            $qtyBefore = (string) $pivot->stock_qty;
            $qtyAfter  = bcadd($qtyBefore, (string) $required, 4);

            DB::table('branch_raw_material')
                ->where('branch_id', $branchId)
                ->where('raw_material_id', $rawMaterialId)
                ->update([
                    'stock_qty'  => $qtyAfter,
                    'updated_at' => now(),
                ]);

            StockMovement::create([
                'raw_material_id' => $rawMaterialId,
                'branch_id'       => $branchId,
                'reference_type'  => Transaction::class,
                'reference_id'    => $transaction->id,
                'movement_type'   => MovementType::In,
                'qty'             => $required,
                'qty_before'      => $qtyBefore,
                'qty_after'       => $qtyAfter,
                'reason_category' => 'void_restoration',
                'notes'           => "Stock restored — void of {$transaction->invoice_number}",
                'created_by'      => $actorId,
            ]);
        }
    }

    /**
     * Aggregate total ingredient requirements across all items in a transaction.
     * Returns [ raw_material_id => total_qty_needed (string bcmath) ]
     */
    public function aggregateRequirements(Transaction $transaction): array
    {
        $requirements = [];

        $transaction->loadMissing(['items.product.recipeItems.rawMaterial']);

        foreach ($transaction->items as $item) {
            foreach ($item->product->recipeItems as $recipe) {
                $id       = $recipe->raw_material_id;
                $needed   = bcmul((string) $recipe->qty_used, (string) $item->qty, 4);
                $requirements[$id] = bcadd(
                    $requirements[$id] ?? '0.0000',
                    $needed,
                    4
                );
            }
        }

        return $requirements;
    }

    /**
     * Validates that all required materials have sufficient stock in the given branch.
     *
     * @throws \RuntimeException
     */
    public function assertSufficiency(array $requirements, int $branchId): void
    {
        $insufficient = [];

        foreach ($requirements as $rawMaterialId => $required) {
            $pivot = DB::table('branch_raw_material')
                ->where('branch_id', $branchId)
                ->where('raw_material_id', $rawMaterialId)
                ->first();

            $available = (string) ($pivot?->stock_qty ?? '0');

            if (bccomp($available, (string) $required, 4) < 0) {
                $material = RawMaterial::find($rawMaterialId);
                $insufficient[] = sprintf(
                    '%s (tersedia: %s, dibutuhkan: %s)',
                    $material?->name ?? "material #{$rawMaterialId}",
                    $available,
                    $required
                );
            }
        }

        if (!empty($insufficient)) {
            throw new \RuntimeException(
                'Stok tidak mencukupi: ' . implode('; ', $insufficient)
            );
        }
    }

    /**
     * Check sufficiency and return [ isOk, errors[] ] without throwing.
     */
    public function checkSufficiency(array $requirements, int $branchId): array
    {
        $errors = [];

        foreach ($requirements as $rawMaterialId => $required) {
            $pivot = DB::table('branch_raw_material')
                ->where('branch_id', $branchId)
                ->where('raw_material_id', $rawMaterialId)
                ->first();

            $available = (string) ($pivot?->stock_qty ?? '0');

            if (bccomp($available, (string) $required, 4) < 0) {
                $material = RawMaterial::find($rawMaterialId);
                $errors[] = sprintf(
                    '%s (perlu %s, tersedia %s)',
                    $material?->name ?? "material #{$rawMaterialId}",
                    $required,
                    $available
                );
            }
        }

        return ['ok' => empty($errors), 'errors' => $errors];
    }
}
