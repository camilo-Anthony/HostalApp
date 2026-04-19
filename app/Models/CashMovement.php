<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashMovement extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'type', 'movable_type', 'movable_id', 'amount', 'category', 'method',
        'reference', 'notes', 'cash_register_id', 'created_by', 'created_at',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->created_at = $model->created_at ?? now();
        });
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    // --- Relationships ---

    // El origen o destino del movimiento (Stay, Reservation, Sale) - Opcional para Egresos sin origen extra
    public function movable()
    {
        return $this->morphTo();
    }

    public function cashRegister()
    {
        return $this->belongsTo(CashRegister::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // --- Helpers ---

    public function isIncome(): bool
    {
        return $this->type === 'income';
    }

    public function isExpense(): bool
    {
        return $this->type === 'expense';
    }
}
