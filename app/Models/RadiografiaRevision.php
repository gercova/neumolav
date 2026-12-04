<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RadiografiaRevision extends Model
{
    use AuditLogTrait, HasFactory, SoftDeletes;

    protected $table = 'radiografia_revisiones';

    protected $fillable = [
        'id_analisis',
        'usuario_id',
        'id_diagnostico',
        'accion',
        'comentario',
        'datos_anteriores',
    ];

    protected $casts = [
        'datos_anteriores' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function analisis(): BelongsTo
    {
        return $this->belongsTo(RadiografiaAnalisis::class, 'id_analisis');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function diagnostico(): BelongsTo
    {
        return $this->belongsTo(Diagnostic::class, 'id_diagnostico');
    }
}
