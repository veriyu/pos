<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use App\Helpers\BranchSessionHelper;
use App\Models\ProductCategory;
use App\Models\RecipeItem;
use App\Models\TransactionItem;

class Product extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = [
        'category_id',
        'sku',
        'name',
        'description',
        'cost_price',
        'sell_price',
        'image',
        'is_available',
        'is_active',
    ];

    protected $casts = [
        'cost_price'   => 'decimal:2',
        'sell_price'   => 'decimal:2',
        'is_available' => 'boolean',
        'is_active'    => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    /**
     * Calculate cost price based on raw material costs for the current branch.
     */
    public function calculateCostPrice(): float
    {
        $branchId = BranchSessionHelper::getActiveBranchId();
        $total = 0.0;
        foreach ($this->recipeItems()->with('rawMaterial')->get() as $item) {
            $costPerUnit = $item->rawMaterial->costForBranch($branchId);
            $total += (float) $costPerUnit * (float) $item->qty_used;
        }
        return $total;
    }

    public function recipeItems(): HasMany
    {
        return $this->hasMany(RecipeItem::class);
    }

    public function transactionItems(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    /**
     * Estimated max servings based on current stock of all recipe ingredients.
     * Returns null if no recipe defined.
     */
    public function estimatedMaxServings(): ?int
    {
        $items = $this->recipeItems()->with('rawMaterial')->get();
        if ($items->isEmpty()) {
            return null;
        }
        $min = null;
        foreach ($items as $item) {
            if (bccomp((string) $item->qty_used, '0', 4) <= 0) {
                continue;
            }
            $servings = (int) bcdiv((string) $item->rawMaterial->stock_qty, (string) $item->qty_used, 0);
            $min = $min === null ? $servings : min($min, $servings);
        }
        return $min;
    }

    protected static function boot()
    {
        parent::boot();
        static::saving(function (self $product) {
            if (is_null($product->cost_price) || $product->cost_price == 0) {
                $product->cost_price = $product->calculateCostPrice();
            }
        });
    }
}
