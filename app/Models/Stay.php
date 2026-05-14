<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stay extends Model
{
    protected $fillable = [
        'room_id', 'stay_group_id', 'reservation_id',
        'guest_dni', 'guest_name', 'guest_phone',
        'room_number_snapshot', 'price_per_night',
        'check_in_at', 'estimated_checkout_at', 'actual_checkout_at',
        'status', 'observations', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'price_per_night' => 'decimal:2',
            'check_in_at' => 'datetime',
            'estimated_checkout_at' => 'datetime',
            'actual_checkout_at' => 'datetime',
        ];
    }

    // --- Relationships ---

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function group()
    {
        return $this->belongsTo(StayGroup::class, 'stay_group_id');
    }

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    public function extensions()
    {
        return $this->hasMany(StayExtension::class);
    }

    public function cashMovements()
    {
        return $this->morphMany(CashMovement::class, 'movable');
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function receipts()
    {
        return $this->hasMany(Receipt::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function alerts()
    {
        return $this->morphMany(Alert::class, 'alertable');
    }

    // --- Scopes ---

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['active', 'overdue']);
    }

    public function scopeFinished($query)
    {
        return $query->where('status', 'finished');
    }

    // --- Helpers ---

    public function isActive(): bool
    {
        return in_array($this->status, ['active', 'overdue']);
    }

    public function isEarlyCheckout(): bool
    {
        if (!$this->estimated_checkout_at) return false;
        
        $currentNights = self::calculateOperativeNights($this->check_in_at, now());
        $estimatedNights = self::calculateOperativeNights($this->check_in_at, $this->estimated_checkout_at);
        
        return $currentNights < $estimatedNights;
    }

    public function totalPaid(): float
    {
        $incomes = (float) $this->cashMovements->where('type', 'income')->sum('amount');
        $refunds = (float) $this->cashMovements->where('type', 'expense')->where('category', 'refund')->sum('amount');
        return $incomes - $refunds;
    }

    public function totalNights(): int
    {
        $end = $this->actual_checkout_at ?? $this->estimated_checkout_at;
        return self::calculateOperativeNights($this->check_in_at, $end);
    }

    /**
     * Lógica centralizada y reutilizable (SSOT) para el cálculo de noches operativas.
     */
    public static function calculateOperativeNights($checkIn, $checkOut): int
    {
        $threshold = \App\Models\Setting::getValue('checkin.threshold', '06:00');
        $offsetHours = (int) explode(':', $threshold)[0];

        $start = \Carbon\Carbon::parse($checkIn)->subHours($offsetHours)->startOfDay();
        $end = \Carbon\Carbon::parse($checkOut)->subHours($offsetHours)->startOfDay();

        $baseNights = (int) $start->diffInDays($end);

        // Aplicar penalidad de hora perjudicial para cierre de limpieza 
        $penaltyTime = \App\Models\Setting::getValue('checkout.penalty_time', '18:00');
        $checkoutCarbon = \Carbon\Carbon::parse($checkOut);
        
        $operativeCheckoutStart = $end->copy(); 
        $penaltyLimit = $operativeCheckoutStart->copy()->setTimeFromTimeString($penaltyTime);
        
        $penaltyNights = ($checkoutCarbon->greaterThanOrEqualTo($penaltyLimit)) ? 1 : 0;

        return max(1, $baseNights + $penaltyNights);
    }

    public function totalAmount(): float
    {
        return $this->totalNights() * (float) $this->price_per_night;
    }

    public function totalConsumptions(): float
    {
        return (float) $this->sales->where('type', 'room_charge')->sum('total');
    }

    public function balance(): float
    {
        return ($this->totalAmount() + $this->totalConsumptions()) - $this->totalPaid();
    }
}
