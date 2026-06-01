<?php

namespace App\Observers;

use App\Models\Product;
use App\Helpers\BranchSessionHelper;

class ProductObserver
{
    /**
     * Handle the Product "saving" event.
     */
    public function saving(Product $product)
    {
        // Calculate cost price if not manually overridden
        if (is_null($product->cost_price) || $product->cost_price == 0) {
            $branchId = BranchSessionHelper::getActiveBranchId();
            $total = 0.0;
            foreach ($product->recipeItems()->with('rawMaterial')->get() as $item) {
                $costPerUnit = $item->rawMaterial->costForBranch($branchId);
                $total += (float) $costPerUnit * (float) $item->qty_used;
            }
            $product->cost_price = $total;
        }
    }
}
