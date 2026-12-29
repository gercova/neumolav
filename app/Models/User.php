<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Traits\AuditLogTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use AuditLogTrait, HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $table = 'users';

    protected $primaryKey = 'id';

    protected $fillable = ['name', 'email', 'password', 'biografia', 'specialty', 'cmp', 'rne', 'firma_digital', 'username', 'avatar', 'id_perfil'];

    protected $hidden = ['password', 'remember_token'];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'name' => 'string',
        'email' => 'string',
        'biografia' => 'string',
        'specialty' => 'string',
        'cmp' => 'string',
        'rne' => 'string',
        'firma_digital' => 'string',
        'username' => 'string',
        'avatar' => 'string',
        'id_perfil' => 'integer',
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    protected $appends = ['formatted_name', 'digital_signature_url'];

    /**
     * URL basada en el host de la petición: con APP_URL la imagen no carga si el puerto o dominio difieren.
     */
    public function getDigitalSignatureUrlAttribute(): ?string
    {
        if ($this->firma_digital && Storage::disk('public')->exists($this->firma_digital)) {
            return asset('storage/'.$this->firma_digital);
        }

        return null;
    }

    /**
     * Firma digital incrustable en un PDF, sin el margen vacío que la rodea.
     *
     * @return array{src: string, width: int, height: int}|null
     */
    public function signatureImage(): ?array
    {
        $disk = Storage::disk('public');
        if (! $this->firma_digital || ! $disk->exists($this->firma_digital)) {
            return null;
        }

        $contents = $this->trimImage($disk->get($this->firma_digital));
        $size = @getimagesizefromstring($contents);

        return [
            'src' => 'data:'.($size['mime'] ?? 'image/png').';base64,'.base64_encode($contents),
            'width' => $size[0] ?? 200,
            'height' => $size[1] ?? 105,
        ];
    }

    /**
     * Recorta el borde del color de la esquina. Devuelve la imagen original si no se puede
     * recortar o si es demasiado grande para procesarla en memoria.
     */
    private function trimImage(string $contents): string
    {
        $size = @getimagesizefromstring($contents);
        if (! $size || $size[0] * $size[1] > 12_000_000) {
            return $contents;
        }
        $image = @imagecreatefromstring($contents);
        if (! $image) {
            return $contents;
        }

        imagepalettetotruecolor($image);
        $trimmed = imagecropauto($image, IMG_CROP_THRESHOLD, 1.0, imagecolorat($image, 0, 0));
        if (! $trimmed) {
            return $contents;
        }

        imagesavealpha($trimmed, true);
        ob_start();
        imagepng($trimmed);

        return ob_get_clean();
    }

    /**
     * Nombre, CMP, RNE e imagen de la firma: lo necesario para firmar y sellar un documento.
     */
    public function canSignDocuments(): bool
    {
        return trim((string) $this->name) !== ''
            && trim((string) $this->cmp) !== ''
            && trim((string) $this->rne) !== ''
            && $this->firma_digital
            && Storage::disk('public')->exists($this->firma_digital);
    }

    public function getSpecialtyNameAttribute()
    {
        if (is_numeric($this->specialty)) {
            $spec = Specialty::find($this->specialty);

            return $spec ? $spec->descripcion : 'Médico Neumólogo';
        }

        return $this->specialty ?: 'Médico Neumólogo';
    }

    public function getProfilePhotoUrlAttribute()
    {
        // URL externa
        if ($this->avatar && filter_var($this->avatar, FILTER_VALIDATE_URL)) {
            return $this->avatar;
        }

        // Imagen local existe
        if ($this->avatar && Storage::disk('public')->exists($this->avatar)) {
            return Storage::url($this->avatar);
        }

        // Imagen por defecto
        return asset('storage/img/usuarios/default/anonymous.png');
    }

    public function getFormattedNameAttribute()
    {
        if (empty($this->name)) {
            return '';
        }

        $parts = array_filter(explode(' ', $this->name));

        switch (count($parts)) {
            case 0:
                return '';
            case 1:
                return $this->name;
            case 2:
            case 3:
                return $this->name;
            default:
                $firstName = $parts[0];
                $middleInitial = strlen($parts[1]) > 0 ? substr($parts[1], 0, 1).'.' : '';
                $lastName = $parts[count($parts) - 2];

                return trim("{$firstName} {$middleInitial} {$lastName}");
        }
    }

    public static function getUserByRole($userId)
    {
        return DB::table('model_has_roles')->where('model_id', $userId)->get();
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class, 'id_perfil', 'id');
    }

    public function lastLogin(): HasOne
    {
        return $this->hasOne(UserLastLogin::class, 'id_user', 'id');
    }

    public function specialty(): HasOne
    {
        return $this->hasOne(Specialty::class, 'id_especialidad', 'id');
    }
}
