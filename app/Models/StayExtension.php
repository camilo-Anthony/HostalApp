<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StayExtension extends Model
{
    protected $fillable = [
        'stay_id', 'previous_checkout_at', 'new_checkout_at', 'reason', 'extended_by',
    ];

    protected function casts(): array
    {
        return [
            'previous_checkout_at' => 'datetime',
            'new_checkout_at' => 'datetime',
        ];
    }

    public function stay()
    {
        return $this->belongsTo(Stay::class);
    }

    public function extendedByUser()
    {
        return $this->belongsTo(User::class, 'extended_by');
    }
}
