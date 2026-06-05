<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Models\Branch;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Exception;

class PurchaseReturnService
{
    /**
     * Create a purchase return and immediately deduct stock.
     *
     * @param array $data   Expected keys: branch_id, supplier_id, notes, items (array of ['raw_material_id','qty','cost_per_unit'])
     * @param User $user    User performing the operation (creator & created_by for stock movements)
     * @return PurchaseReturn
     * @throws Exception    If stock is insufficient.
     */
    public function create(array $data, User $user): PurchaseReturn
    {
        return DB::transaction(function () use ($data, $user) {
            $branchId = $data['branch_id'] ?? Branch::first()->id;

            // 1. Create the purchase return record
            $purchaseReturn = PurchaseReturn::create([
                'branch_id'   => $branchId,
                'user_id'     => $user->id,
                'supplier_id' => $data['supplier_id'],
                'status'      => 'completed',
                'notes'       => $data['notes'] ?? null,
            ]);

            // 2. Iterate items, create PurchaseReturnItem, update pivot, record StockMovement
            foreach ($data['items'] as $itemData) {
                // Ensure sufficient stock before deducting
                $pivot = DB::table('branch_raw_material')
                    ->where('branch_id', $branchId)
                    ->where('raw_material_id', $itemData['raw_material_id'])
                    ->lockForUpdate()
                    ->first();

                $stockBefore = $pivot ? (float) $pivot->stock_qty : 0.0;
                $returnQty = (float) $itemData['qty'];

                if ($stockBefore < $returnQty) {
                    throw new Exception("Stok tidak mencukupi untuk melakukan retur. Stok saat ini: {$stockBefore}, jumlah retur: {$returnQty}");
                }

                $stockAfter = $stockBefore - $returnQty;

                $item = PurchaseReturnItem::create([
                    'purchase_return_id' => $purchaseReturn->id,
                    'raw_material_id'    => $itemData['raw_material_id'],
                    'qty'                => $itemData['qty'],
                    'cost_per_unit'      => $itemData['cost_per_unit'],
                ]);

                // Update pivot stock_qty
                DB::table('branch_raw_material')
                    ->where('branch_id', $branchId)
                    ->where('raw_material_id', $item->raw_material_id)
                    ->update([
                        'stock_qty'  => $stockAfter,
                        'updated_at' => now(),
                    ]);

                // Record stock movement (OUT)
                StockMovement::create([
                    'raw_material_id' => $item->raw_material_id,
                    'branch_id'       => $branchId,
                    'reference_type'  => PurchaseReturn::class,
                    'reference_id'    => $purchaseReturn->id,
                    'movement_type'   => MovementType::Out,
                    'qty'             => $item->qty,
                    'qty_before'      => $stockBefore,
                    'qty_after'       => $stockAfter,
                    'reason_category' => 'purchase_return',
                    'notes'           => 'Retur Pembelian ke ' . ($purchaseReturn->supplier->name ?? ''),
                    'created_by'      => $user->id,
                ]);
            }

            // Record Journal Entry
            app(\App\Services\AccountingService::class)->generateJournalForPurchaseReturn($purchaseReturn);

            return $purchaseReturn;
        });
    }
}
