<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class CocurricularActivity extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    public const MODES = CocurricularSession::MODES;

    protected $fillable = [
        'name',
        'mode',
        'default_location',
        'description',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty();
    }

    public function journals(): HasMany
    {
        return $this->hasMany(CocurricularJournal::class, 'cocurricular_activity_id');
    }
}
