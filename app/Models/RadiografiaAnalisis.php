<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RadiografiaAnalisis extends Model
{
    use AuditLogTrait, HasFactory, SoftDeletes;

    /**
     * Review action (radiografia_revisiones.accion) => validation state (radiografia_analisis.estado_validacion).
     *
     * @var array<string, string>
     */
    public const ESTADO_POR_ACCION = [
        'aprobada' => 'aprobado',
        'rechazada' => 'rechazado',
        'corregida' => 'corregido',
    ];

    protected $table = 'radiografia_analisis';

    protected $fillable = [
        'id_radiografia',
        'id_modelo',
        'resultado_raw',
        'hallazgos',
        'calidad',
        'confianza_global',
        'tiempo_inferencia_ms',
        'id_solicitud_ia',
        'estado_validacion',
        'diagnostico_especialista',
        'validador_id',
        'fecha_validacion',
    ];

    protected $casts = [
        'resultado_raw' => 'array',
        'hallazgos' => 'array',
        'calidad' => 'array',
        'confianza_global' => 'decimal:4',
        'tiempo_inferencia_ms' => 'integer',
        'fecha_validacion' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function radiografia(): BelongsTo
    {
        return $this->belongsTo(Radiografia::class, 'id_radiografia');
    }

    public function modelo(): BelongsTo
    {
        return $this->belongsTo(RadiografiaModelo::class, 'id_modelo');
    }

    public function validador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validador_id');
    }

    public function revisiones(): HasMany
    {
        return $this->hasMany(RadiografiaRevision::class, 'id_analisis');
    }

    public function datasetItems(): HasMany
    {
        return $this->hasMany(RadiografiaDatasetItem::class, 'id_analisis');
    }
}
