<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'id_historia',
        'name',
        'email',
        'phone',
        'date',
        'message',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    protected $dates = ['deleted_at'];

    protected $casts = [
        'date' => 'date',
    ];

    protected $table = 'reservations';

    protected $primaryKey = 'id';

    public function history(): BelongsTo
    {
        return $this->belongsTo(History::class, 'id_historia', 'id')->withTrashed();
    }
}
