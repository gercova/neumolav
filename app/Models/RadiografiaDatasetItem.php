<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RadiografiaDatasetItem extends Model
{
    use AuditLogTrait, HasFactory, SoftDeletes;

    protected $table = 'radiografia_dataset_items';

    protected $fillable = [
        'id_radiografia',
        'id_analisis',
        'etiqueta_correcta',
        'fuente',
        'incluido_en_entrenamiento',
        'notas',
    ];

    protected $casts = [
        'etiqueta_correcta' => 'array',
        'incluido_en_entrenamiento' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function radiografia(): BelongsTo
    {
        return $this->belongsTo(Radiografia::class, 'id_radiografia');
    }

    public function analisis(): BelongsTo
    {
        return $this->belongsTo(RadiografiaAnalisis::class, 'id_analisis');
    }
}
