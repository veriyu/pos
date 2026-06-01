<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionItem extends Model
{
    protected $fillable = [
        'transaction_id',
        'product_id',
        'product_name',
        'product_sku',
        'unit_price',
        'cost_price',
        'qty',
        'discount_amount',
        'line_total',
    ];

    protected $casts = [
        'unit_price'      => 'decimal:2',
        'cost_price'      => 'decimal:2',
        'qty'             => 'decimal:3',
        'discount_amount' => 'decimal:2',
        'line_total'      => 'decimal:2',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
