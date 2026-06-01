<?php

namespace App\Models;

use App\Enums\RegisterStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class CashRegister extends Model
{
    use LogsActivity;

    protected $fillable = [
        'register_code',
        'user_id',
        'branch_id',
        'opened_at',
        'closed_at',
        'opening_cash',
        'closing_cash',
        'expected_cash',
        'cash_difference',
        'status',
        'notes',
    ];

    protected $casts = [
        'opened_at'       => 'datetime',
        'closed_at'       => 'datetime',
        'opening_cash'    => 'decimal:2',
        'closing_cash'    => 'decimal:2',
        'expected_cash'   => 'decimal:2',
        'cash_difference' => 'decimal:2',
        'status'          => RegisterStatus::class,
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Branch::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function journalEntries(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(JournalEntry::class, 'sourceable');
    }

    public function isOpen(): bool
    {
        return $this->status === RegisterStatus::Open;
    }

    public function isExpired(): bool
    {
        if (!$this->isOpen()) return false;
        // Register opened before today (00:00:00 of current day) is expired
        return $this->opened_at->startOfDay()->lt(today());
    }


    /**
     * Sum of all cash payments within this register session.
     */
    public function totalCashReceived(): string
    {
        $sum = $this->transactions()
            ->where('status', \App\Enums\TransactionStatus::Completed->value)
            ->join('transaction_payments', 'transactions.id', '=', 'transaction_payments.transaction_id')
            ->where('transaction_payments.payment_method', 'cash')
            ->sum('transaction_payments.amount');

        return (string) ($sum ?: '0');
    }
}
