<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $fillable = [
        'room_id', 'reservation_group_id',
        'client_name', 'client_phone', 'client_dni',
        'room_number_snapshot', 'check_in_date', 'check_out_date',
        'price_per_night', 'total', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'price_per_night' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    // --- Relationships ---

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function group()
    {
        return $this->belongsTo(ReservationGroup::class, 'reservation_group_id');
    }

    public function cashMovements()
    {
        return $this->morphMany(CashMovement::class, 'movable');
    }

    public function stay()
    {
        return $this->hasOne(Stay::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // --- Helpers ---

    public function totalPaid(): float
    {
        $incomes = (float) $this->cashMovements->where('type', 'income')->sum('amount');
        $refunds = (float) $this->cashMovements->where('type', 'expense')->where('category', 'refund')->sum('amount');
        return $incomes - $refunds;
    }

    public function nights(): int
    {
        return max(1, (int) $this->check_in_date->diffInDays($this->check_out_date));
    }

    /**
     * Calcula estado automáticamente según pagos.
     * pending (0) → confirmed (parcial) → completed (total)
     */
    public function computedStatus(): string
    {
        if (in_array($this->status, ['cancelled', 'converted'])) {
            return $this->status;
        }

        $paid = $this->totalPaid();
        if ($paid >= (float) $this->total) return 'completed';
        if ($paid > 0) return 'confirmed';

        // Si pertenece a un grupo, hereda el estado "Confirmado" si el grupo tiene algún pago
        if ($this->reservation_group_id) {
            $groupHasPayments = CashMovement::where('movable_type', self::class)
                ->whereIn('movable_id', function ($query) {
                    $query->select('id')->from('reservations')
                          ->where('reservation_group_id', $this->reservation_group_id)
                          ->whereNotIn('status', ['cancelled', 'converted']);
                })->exists();

            if ($groupHasPayments) {
                return 'confirmed';
            }
        }

        return 'pending';
    }

    public function syncStatus(): void
    {
        $newStatus = $this->computedStatus();
        if ($this->status !== $newStatus) {
            $this->update(['status' => $newStatus]);
        }
    }
}
