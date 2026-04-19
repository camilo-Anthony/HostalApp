<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationGroup extends Model
{
    protected $fillable = ['code', 'observations'];

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public static function generateCode(): string
    {
        return 'RES-' . strtoupper(uniqid());
    }
}
