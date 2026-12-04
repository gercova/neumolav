<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RadiografiaModelo extends Model
{
    use AuditLogTrait, HasFactory;

    protected $table = 'radiografia_modelos';

    protected $fillable = [
        'nombre',
        'version',
        'tipo_estudio',
        'descripcion',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function analisis(): HasMany
    {
        return $this->hasMany(RadiografiaAnalisis::class, 'id_modelo');
    }
}
