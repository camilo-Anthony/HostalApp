<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'stay_id', 'total', 'type', 'cash_register_id', 'created_by', 'created_at',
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
            'total' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function stay()
    {
        return $this->belongsTo(Stay::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function cashMovements()
    {
        return $this->morphMany(CashMovement::class, 'movable');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isRoomCharge(): bool
    {
        return $this->type === 'room_charge';
    }
}
