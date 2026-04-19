<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable = [
        'number', 'type', 'price_per_night', 'status', 'floor', 'description',
    ];

    protected function casts(): array
    {
        return [
            'price_per_night' => 'decimal:2',
            'floor' => 'string',
        ];
    }

    // --- Relationships ---

    public function stays()
    {
        return $this->hasMany(Stay::class);
    }

    public function activeStay()
    {
        return $this->hasOne(Stay::class)->whereIn('status', ['active', 'overdue']);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function maintenances()
    {
        return $this->hasMany(RoomMaintenance::class);
    }

    // --- Scopes ---

    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    public function scopeOccupied($query)
    {
        return $query->where('status', 'occupied');
    }

    // --- Helpers ---

    public function isAvailableNow(): bool
    {
        return $this->status === 'available';
    }

    public function hasActiveOperations(): bool
    {
        return $this->stays()->whereIn('status', ['active', 'overdue'])->exists()
            || $this->reservations()->whereIn('status', ['pending', 'confirmed', 'completed'])->exists();
    }
}
