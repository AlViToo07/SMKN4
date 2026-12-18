<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CocurricularSessionClassGroup extends Model
{
    protected $fillable = [
        'session_id',
        'class_group_id',
        'participant_count',
    ];

    protected function casts(): array
    {
        return [
            'participant_count' => 'integer',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CocurricularSession::class, 'session_id');
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }
}
