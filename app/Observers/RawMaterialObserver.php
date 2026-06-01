<?php

namespace App\Observers;

use App\Models\RawMaterial;
use App\Models\Branch;
use Illuminate\Support\Facades\DB;

class RawMaterialObserver
{
    /**
     * Handle the RawMaterial "created" event.
     * Ensure branch_raw_material pivot rows exist for all branches with zero stock.
     */
    public function created(RawMaterial $rawMaterial): void
    {
        $branches = Branch::all('id');
        foreach ($branches as $branch) {
            DB::table('branch_raw_material')->updateOrInsert(
                [
                    'branch_id' => $branch->id,
                    'raw_material_id' => $rawMaterial->id,
                ],
                [
                    'stock_qty' => 0,
                    'min_stock_qty' => 0,
                    'cost_per_unit' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
