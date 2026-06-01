<?php

namespace App\Models;

use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    protected $fillable = [
        'raw_material_id',
        'branch_id',
        'reference_type',
        'reference_id',
        'movement_type',
        'qty',
        'qty_before',
        'qty_after',
        'notes',
        'reason_category',
        'created_by',
    ];

    protected $casts = [
        'movement_type' => MovementType::class,
        'qty'           => 'decimal:4',
        'qty_before'    => 'decimal:4',
        'qty_after'     => 'decimal:4',
    ];

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Polymorphic reference (Transaction, manual adjustment, etc.)
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
