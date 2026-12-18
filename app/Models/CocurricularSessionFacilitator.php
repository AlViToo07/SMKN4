<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CocurricularSessionFacilitator extends Model
{
    public const ROLE_PRIMARY = 'utama';
    public const ROLE_COMPANION = 'pendamping';

    public const ROLES = [
        self::ROLE_PRIMARY => 'Fasilitator Utama',
        self::ROLE_COMPANION => 'Pendamping',
    ];

    protected $fillable = [
        'session_id',
        'teacher_id',
        'role',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(CocurricularSession::class, 'session_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }
}
