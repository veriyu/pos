<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class JournalEntry extends Model
{
    protected $fillable = [
        'reference_number',
        'entry_date',
        'description',
        'sourceable_id',
        'sourceable_type',
        'user_id',
        'branch_id',
    ];

    protected $casts = [
        'entry_date' => 'date',
    ];

    public function sourceable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(JournalEntryItem::class);
    }

    public function totalDebit(): string
    {
        return (string) $this->items()->sum('debit');
    }

    public function totalCredit(): string
    {
        return (string) $this->items()->sum('credit');
    }

    public function isBalanced(): bool
    {
        return bccomp($this->totalDebit(), $this->totalCredit(), 2) === 0;
    }
}
