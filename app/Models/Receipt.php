<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Receipt extends Model
{
    /**
     * Tasa de IGV peruana (18%). Constante centralizada.
     * Usada por: getIgvAmount(), getSubtotalAmount(), AuroraBillingService, vistas de comprobantes.
     */
    public const IGV_RATE = 0.18;
    public const IGV_FACTOR = 1.18; // 1 + IGV_RATE, para cálculos de inclusión

    public $timestamps = false;

    protected $fillable = [
        'stay_id', 'stay_group_id', 'type', 'series', 'number',
        'client_name', 'client_document', 'client_address',
        'total_amount', 'status', 'created_by', 'issued_at',
        'sunat_estado', 'sunat_hash', 'sunat_pdf_url',
        'sunat_xml_url', 'sunat_cdr_url', 'sunat_errors', 'pse_id'
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'issued_at' => 'datetime',
        ];
    }

    // --- Boot Logic ---
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($receipt) {
            $receipt->issued_at = $receipt->issued_at ?? now();
        });
    }

    // --- Relaciones ---
    public function stay()
    {
        return $this->belongsTo(Stay::class);
    }

    public function stayGroup()
    {
        return $this->belongsTo(StayGroup::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // --- Helpers ---
    public function formatNumber(): string
    {
        return $this->series . '-' . str_pad($this->number, 6, '0', STR_PAD_LEFT);
    }
    
    public function getIgvAmount(): float
    {
        return $this->total_amount - $this->getSubtotalAmount();
    }

    public function getSubtotalAmount(): float
    {
        return round($this->total_amount / self::IGV_FACTOR, 2);
    }

    /**
     * Helper estático: Calcula el IGV de cualquier monto (para previsualizaciones).
     */
    public static function calculateIgv(float $totalInclIgv): float
    {
        return round($totalInclIgv - ($totalInclIgv / self::IGV_FACTOR), 2);
    }
}
