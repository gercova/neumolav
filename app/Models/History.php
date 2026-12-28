<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class History extends Model
{
    use AuditLogTrait, HasFactory, SoftDeletes;

    protected $table = 'historias';

    protected $primaryKey = 'id';

    /** Valores de los campos obligatorios que un registro rápido no pide. */
    public const QUICK_REGISTRATION_DEFAULTS = [
        'id_gs' => 9, // Sin datos
        'ubigeo_nacimiento' => '220901', // Tarapoto
        'ubigeo_residencia' => '220901',
        'id_gi' => 9, // Sin grado
        'ocupacion' => 'TRABAJADOR INDEPENDIENTE',
        'id_ocupacion' => 2,
        'id_estado' => 1, // Soltero(a)
        'id_ct' => 4, // No fumador
    ];

    protected $fillable = [
        'id_td',
        'dni',
        'nombres',
        'fecha_nacimiento',
        'id_sexo',
        'telefono',
        'email',
        'id_gs',
        'ubigeo_extranjero',
        'lugar_nacimiento',
        'lugar_residencia',
        'ubigeo_nacimiento',
        'ubigeo_residencia',
        'id_gi',
        'ocupacion',
        'id_ocupacion',
        'id_estado',
        'cirugias',
        'transfusiones',
        'traumatismos',
        'hospitalizaciones',
        'drogas',
        'antecedentes',
        'estadobasal',
        'medicacion',
        'animales',
        'consumoagua',
        'alimentacion',
        'otros',
        'asmabronquial',
        'epoc',
        'epid',
        'tuberculosis',
        'cancerpulmon',
        'efusionpleural',
        'neumonias',
        'tabaquismo',
        'id_ct',
        'cig',
        'aniosfum',
        'result',
        'contactotbc',
        'exposicionbiomasa',
        'motivoconsulta',
        'sintomascardinales',
        'te',
        'fi',
        'c',
        'relatocronologico',
        'id_tipo_atencion',
        'estado',
        'pre_registro',
    ];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'id_tipo_atencion' => 'integer',
        'fecha_nacimiento' => 'date',
        'estado' => 'boolean',
        'pre_registro' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $tableVha;

    protected $t_udis;

    protected $t_upro;

    protected $t_udep = '';

    public function __construct()
    {
        parent::__construct();
        $this->tableVha = 'view_active_histories';
        $this->t_udis = 'ubigeo_distrito';
        $this->t_upro = 'ubigeo_provincia';
        $this->t_udep = 'ubigeo_departamento';
    }

    public static function addPatient(string $dni)
    {
        return History::selectRaw('dni, UPPER(nombres) nombres, id')->where('dni', $dni)->get();
    }

    public function getAllHistories($startIndex, $pageSize, $itemSearch, bool $onlyPreRegistered = false): array
    {
        $query = DB::table($this->tableVha)
            ->when($onlyPreRegistered, fn ($q) => $q->where('pre_registro', 1))
            ->when(! empty($itemSearch), function ($q) use ($itemSearch) {
                $q->where(function ($inner) use ($itemSearch) {
                    $inner->where('dni', 'LIKE', "%{$itemSearch}%")
                        ->orWhere('nombres', 'LIKE', "%{$itemSearch}%");
                });
            });

        // Clonar la consulta base antes de aplicar offset/limit
        $count = (clone $query)->count();
        $results = $query->offset($startIndex)->limit($pageSize)->get();

        return [$results, $count];
    }

    public function getLocation(string $value)
    {
        return DB::table($this->t_udis.' as ud')->selectRaw('ud.id as id, CONCAT(ud.id, " | ", udp.name, " | ", up.nombre_provincia, " | ", ud.nombre_distrito) as ubigeo')
            ->join($this->t_upro.' as up', 'ud.province_id', '=', 'up.id')
            ->join($this->t_udep.' as udp', 'ud.department_id', '=', 'udp.id')
            ->where(function ($q) use ($value) {
                $q->where('udp.name', 'LIKE', "%$value%")
                    ->orWhere('ud.id', 'LIKE', "%$value%")
                    ->orWhere('up.nombre_provincia', 'LIKE', "%$value%")
                    ->orWhere('ud.nombre_distrito', 'LIKE', "%$value%");
            })
            ->limit(5)
            ->get()
            ->toArray();
    }

    public static function getOccupation(string $value)
    {
        return Occupation::selectRaw('CONCAT(id, " | ", descripcion) ocupacion, id')
            ->where('descripcion', 'LIKE', "%$value%")
            ->limit(5)
            ->get()
            ->toArray();
    }

    public static function getOccupationByHistoryId(int $id)
    {
        return History::selectRaw('(YEAR(CURRENT_DATE) - YEAR(historias.fecha_nacimiento)) - (RIGHT(CURRENT_DATE,5) < RIGHT(historias.fecha_nacimiento, 5)) AS age, CONCAT(o.id, " | ", o.descripcion) occupation')
            ->join('ocupaciones as o', 'historias.id_ocupacion', '=', 'o.id')
            ->where('historias.id', $id)
            ->get()
            ->toArray();
    }

    public static function getUBirthByHistoryId(int $id)
    {
        return History::selectRaw('CONCAT(historias.ubigeo_nacimiento, " | ", udep.name, " | ", upro.nombre_provincia, " | ", udi.nombre_distrito) as nacimiento')
            ->join('ubigeo_distrito as udi', 'historias.ubigeo_nacimiento', '=', 'udi.id')
            ->join('ubigeo_departamento as udep', 'udi.department_id', '=', 'udep.id')
            ->join('ubigeo_provincia as upro', 'udi.province_id', '=', 'upro.id')
            ->where('historias.id', $id)
            ->get()
            ->toArray();
    }

    public static function getUResidenceByHistoryId(int $id)
    {
        return History::selectRaw('CONCAT(historias.ubigeo_residencia, " | ", udep.name, " | ", upro.nombre_provincia, " | ", udi.nombre_distrito) as residencia')
            ->join('ubigeo_distrito as udi', 'historias.ubigeo_residencia', '=', 'udi.id')
            ->join('ubigeo_departamento as udep', 'udi.department_id', '=', 'udep.id')
            ->join('ubigeo_provincia as upro', 'udi.province_id', '=', 'upro.id')
            ->where('historias.id', $id)
            ->get()
            ->toArray();
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class, 'id_td', 'id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'id_historia', 'id');
    }

    public function citas(): HasMany
    {
        return $this->hasMany(Cita::class, 'id_historia', 'id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'id_historia', 'id');
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class, 'id_historia', 'id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'id_historia', 'id');
    }

    public function risks(): HasMany
    {
        return $this->hasMany(Risk::class, 'id_historia', 'id');
    }

    public function history(): HasOne
    {
        return $this->hasOne(History::class, 'id', 'id');
    }

    public function diagnosticAppointment(): HasMany
    {
        return $this->hasMany(DiagnosticAppointment::class, 'id_historia', 'id');
    }

    public function diagnosticExam(): HasMany
    {
        return $this->hasMany(DiagnosticExam::class, 'id_historia', 'id');
    }

    public function medicationExam(): HasMany
    {
        return $this->hasMany(MedicationExam::class, 'id_historia', 'id');
    }

    public function medication_appointment(): HasMany
    {
        return $this->hasMany(MedicationAppointment::class, 'id_historia', 'id');
    }

    public function imagen(): HasMany
    {
        return $this->hasMany(Imagen::class, 'id_historia', 'id');
    }

    public function locationBirth(): BelongsTo
    {
        return $this->belongsTo(UbigeoDistrict::class, 'ubigeo_nacimiento', 'id');
    }

    public function locationResidence(): BelongsTo
    {
        return $this->belongsTo(UbigeoDistrict::class, 'ubigeo_residencia', 'id');
    }

    public function occupation(): BelongsTo
    {
        return $this->belongsTo(Occupation::class, 'id_ocupacion', 'id');
    }

    public function sex(): BelongsTo
    {
        return $this->belongsTo(Sex::class, 'id_sexo', 'id');
    }

    public function maritalStatus(): BelongsTo
    {
        return $this->belongsTo(MaritalStatus::class, 'id_estado', 'id');
    }

    public function degreesInstruction(): BelongsTo
    {
        return $this->belongsTo(DegreesInstruction::class, 'id_gi', 'id');
    }

    public function bloodGroup(): BelongsTo
    {
        return $this->belongsTo(BloodGroups::class, 'id_gs', 'id');
    }

    public function smoking(): BelongsTo
    {
        return $this->belongsTo(Smoking::class, 'id_ct', 'id');
    }

    public function tipoAtencion(): BelongsTo
    {
        return $this->belongsTo(TipoAtencion::class, 'id_tipo_atencion', 'id');
    }

    /**
     * Finds a history, active or not, by document. A natural person's RUC is
     * "10" + DNI + check digit, so either number finds the same patient.
     */
    public static function findByDocument(string $document): ?self
    {
        return self::withTrashed()
            ->where('dni', $document)
            ->when(preg_match('/^10\d{9}$/D', $document), fn ($q) => $q->orWhere('dni', substr($document, 2, 8)))
            ->when(preg_match('/^\d{8}$/D', $document), fn ($q) => $q->orWhere('dni', 'LIKE', "10{$document}_"))
            ->orderByRaw('dni = ? DESC', [$document])
            ->first();
    }

    /**
     * A history is inactive when it was soft-deleted or its estado is 0.
     */
    public function isActive(): bool
    {
        return ! $this->trashed() && $this->estado;
    }

    /**
     * Clears deleted_at and sets estado back to 1 in a single save.
     */
    public function reactivate(): bool
    {
        $this->estado = true;

        return (bool) $this->restore();
    }

    public function getCalculatedAgeAttribute(): ?int
    {
        if (! $this->fecha_nacimiento) {
            return null;
        }

        return Carbon::parse($this->fecha_nacimiento)->age;
    }

    // --- Radiology module (additive) ---
    public function radiografias(): HasMany
    {
        return $this->hasMany(\App\Models\Radiografia::class, 'id_historia', 'id');
    }
}
