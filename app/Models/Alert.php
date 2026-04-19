<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Alert extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'title', 'message', 'severity', 'module',
        'alertable_type', 'alertable_id',
        'status', 'attended_by', 'attended_at',
    ];

    protected function casts(): array
    {
        return [
            'attended_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function alertable()
    {
        return $this->morphTo();
    }

    public function attendedByUser()
    {
        return $this->belongsTo(User::class, 'attended_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeCritical($query)
    {
        return $query->where('severity', 'critical');
    }
}
