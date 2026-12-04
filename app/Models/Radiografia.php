<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Radiografia extends Model
{
    use AuditLogTrait, HasFactory, SoftDeletes;

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_PROCESANDO = 'procesando';

    public const ESTADO_COMPLETADO = 'completado';

    public const ESTADO_FALLIDO = 'fallido';

    public const ESTADO_OMITIDO = 'omitido';

    protected $table = 'radiografias';

    protected $fillable = [
        'id_examen',
        'id_imagen',
        'id_historia',
        'dni',
        'ruta_archivo',
        'disco',
        'mime_type',
        'tamanio_bytes',
        'hash_sha256',
        'tipo_estudio',
        'fecha_estudio',
        'estado_ia',
        'intentos_ia',
        'error_ia',
        'ruta_heatmap',
        'id_lote',
        'estado',
    ];

    protected $casts = [
        'fecha_estudio' => 'date',
        'estado' => 'boolean',
        'tamanio_bytes' => 'integer',
        'intentos_ia' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function examen(): BelongsTo
    {
        return $this->belongsTo(Exam::class, 'id_examen');
    }

    public function imagen(): BelongsTo
    {
        return $this->belongsTo(Imagen::class, 'id_imagen');
    }

    public function historia(): BelongsTo
    {
        return $this->belongsTo(History::class, 'id_historia');
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(RadiografiaLoteIngesta::class, 'id_lote');
    }

    public function analisis(): HasOne
    {
        return $this->hasOne(RadiografiaAnalisis::class, 'id_radiografia');
    }

    public function datasetItems(): HasMany
    {
        return $this->hasMany(RadiografiaDatasetItem::class, 'id_radiografia');
    }

    public function scopePendientesIa(Builder $query): Builder
    {
        return $query->where('estado_ia', self::ESTADO_PENDIENTE);
    }
}
