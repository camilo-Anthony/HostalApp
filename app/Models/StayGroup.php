<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StayGroup extends Model
{
    protected $fillable = ['code', 'observations'];

    public function stays()
    {
        return $this->hasMany(Stay::class);
    }

    public function receipts()
    {
        return $this->hasMany(Receipt::class);
    }

    public static function generateCode(): string
    {
        return 'GRP-' . strtoupper(uniqid());
    }
}
