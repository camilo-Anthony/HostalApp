<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashRegister extends Model
{
    protected $fillable = [
        'opening_amount', 'expected_amount', 'actual_amount', 'difference',
        'opened_at', 'closed_at', 'status', 'closing_notes',
        'opened_by', 'closed_by',
    ];

    protected function casts(): array
    {
        return [
            'opening_amount' => 'decimal:2',
            'expected_amount' => 'decimal:2',
            'actual_amount' => 'decimal:2',
            'difference' => 'decimal:2',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    // --- Relationships ---

    public function cashMovements()
    {
        return $this->hasMany(CashMovement::class);
    }

    public function incomes()
    {
        return $this->hasMany(CashMovement::class)->where('type', 'income');
    }

    public function expenses()
    {
        return $this->hasMany(CashMovement::class)->where('type', 'expense');
    }

    public function openedByUser()
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closedByUser()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    // --- Scopes ---

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    // --- Helpers ---

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function totalIncome(): float
    {
        return (float) $this->incomes()->sum('amount');
    }

    public function totalExpenses(): float
    {
        return (float) $this->expenses()->sum('amount');
    }

    public function calculateExpected(): float
    {
        return (float) $this->opening_amount + $this->totalIncome() - $this->totalExpenses();
    }
}
