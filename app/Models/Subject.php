<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Subject extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    public const GROUP_TYPES = ['umum', 'kejuruan', 'pilihan', 'mulok', 'pembinaan'];

    protected $fillable = [
        'program_id',
        'name',
        'group_type',
        'grade',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'grade' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty();
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function teacherJournals(): HasMany
    {
        return $this->hasMany(TeacherJournal::class);
    }
}
