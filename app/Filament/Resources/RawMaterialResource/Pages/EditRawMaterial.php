<?php

namespace App\Filament\Resources\RawMaterialResource\Pages;

use App\Actions\AdjustStockAction;
use App\Filament\Resources\RawMaterialResource;
use App\Helpers\BranchSessionHelper;
use App\Models\Branch;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditRawMaterial extends EditRecord
{
    protected static string $resource = RawMaterialResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $purchasePrice = isset($data['purchase_price']) ? (float) $data['purchase_price'] : 0;
        $purchaseQty   = isset($data['purchase_qty'])   ? (float) $data['purchase_qty']   : 0;

        if ($purchaseQty > 0 && $purchasePrice > 0) {
            // Determine the target branch
            $branchId = BranchSessionHelper::getActiveBranchId();

            if (!$branchId) {
                // For super_admin without a branch session, require explicit selection
                Notification::make()
                    ->title('Pilih Cabang Aktif')
                    ->body('Silakan pilih cabang aktif pada dashboard sebelum melakukan pembelian bahan baku.')
                    ->warning()
                    ->send();
                $this->halt();
            }

            $branch = Branch::findOrFail($branchId);

            // Apply branch-specific moving average restock
            $action = app(AdjustStockAction::class);
            $action->applyMovingAverageCost(
                material:          $this->record,
                branch:            $branch,
                purchaseQty:       $purchaseQty,
                purchaseTotalPrice: $purchasePrice,
                actor:             auth()->user(),
                notes:             "Pembelian dari halaman edit — Rp " . number_format($purchasePrice, 0, ',', '.'),
            );

            // Also keep the global stock_qty in sync as a reference aggregate
            $oldStock = (float) $this->record->stock_qty;
            $oldCost  = (float) $this->record->cost_per_unit;
            $newPricePerUnit = $purchasePrice / $purchaseQty;
            $newStock = $oldStock + $purchaseQty;
            $newCost  = $newStock > 0
                ? (($oldStock * $oldCost) + ($purchaseQty * $newPricePerUnit)) / $newStock
                : $newPricePerUnit;

            $data['cost_per_unit'] = round($newCost, 2);
            $data['stock_qty']     = $newStock;
        }

        return $data;
    }
}
