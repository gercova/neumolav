<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RadiografiaLoteIngesta extends Model
{
    use AuditLogTrait, HasFactory, SoftDeletes;

    protected $table = 'radiografia_lotes_ingesta';

    protected $fillable = [
        'usuario_id',
        'descripcion',
        'total_imagenes',
        'estado',
    ];

    protected $casts = [
        'total_imagenes' => 'integer',
        'estado' => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function radiografias(): HasMany
    {
        return $this->hasMany(Radiografia::class, 'id_lote');
    }
}
