<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class RawMaterial extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = [
        'name',
        'unit_id',
        'stock_qty',
        'min_stock_qty',
        'cost_per_unit',
        'is_active',
    ];

    protected $casts = [
        'unit_id'       => 'integer',
        'stock_qty'     => 'decimal:4',
        'min_stock_qty' => 'decimal:4',
        'cost_per_unit' => 'decimal:2',
        'is_active'     => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function recipeItems(): HasMany
    {
        return $this->hasMany(RecipeItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Multi-branch isolated stock pivot.
     */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'branch_raw_material')
            ->withPivot(['stock_qty', 'min_stock_qty', 'cost_per_unit'])
            ->withTimestamps();
    }

    // ─────────────────────────────────────────────
    // Branch-Aware Stock Helpers
    // ─────────────────────────────────────────────

    /**
     * Get current stock quantity for a specific branch.
     */
    public function stockForBranch(int $branchId): float
    {
        $pivot = $this->branches()->where('branch_id', $branchId)->first();
        return (float) ($pivot?->pivot?->stock_qty ?? 0);
    }

    /**
     * Get minimum stock threshold for a specific branch.
     */
    public function minStockForBranch(int $branchId): float
    {
        $pivot = $this->branches()->where('branch_id', $branchId)->first();
        return (float) ($pivot?->pivot?->min_stock_qty ?? 0);
    }

    /**
     * Get cost per unit for a specific branch (used for moving average per branch).
     */
    public function costForBranch(?int $branchId): float
    {
        // If branch ID is null, fallback to the model's global cost_per_unit.
        if (is_null($branchId)) {
            return (float) $this->cost_per_unit;
        }
        $pivot = $this->branches()->where('branch_id', $branchId)->first();
        return (float) ($pivot?->cost_per_unit ?? (float) $this->cost_per_unit);
    }

    /**
     * Returns true if the branch stock is below its minimum threshold.
     */
    public function isLowStockForBranch(int $branchId): bool
    {
        return bccomp(
            (string) $this->stockForBranch($branchId),
            (string) $this->minStockForBranch($branchId),
            4
        ) < 0;
    }

    /**
     * Legacy method — checks global stock_qty (used for global admin views).
     */
    public function isLowStock(): bool
    {
        return bccomp((string) $this->stock_qty, (string) $this->min_stock_qty, 4) < 0;
    }
}
