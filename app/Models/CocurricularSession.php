<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class CocurricularSession extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    public const MODE_INDOOR = 'dalam_sekolah';
    public const MODE_OUTDOOR = 'luar_sekolah';

    public const MODES = [
        self::MODE_INDOOR => 'Dalam Sekolah',
        self::MODE_OUTDOOR => 'Luar Sekolah',
    ];

    public const STATUS_PLANNED = 'planned';
    public const STATUS_HELD = 'held';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PLANNED => 'Direncanakan',
        self::STATUS_HELD => 'Terlaksana',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    protected $fillable = [
        'semester_id',
        'cocurricular_activity_id',
        'series_key',
        'title',
        'description',
        'mode',
        'location',
        'date',
        'original_date',
        'starts_at',
        'ends_at',
        'status',
        'cancel_reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'original_date' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty();
    }

    public function canRescheduleOrCancel(): bool
    {
        if ($this->status === self::STATUS_CANCELLED) {
            return false;
        }

        if ($this->journal && ! $this->journal->isEditable()) {
            return false;
        }

        return true;
    }

    public function primaryFacilitator(): ?CocurricularSessionFacilitator
    {
        if ($this->relationLoaded('facilitators')) {
            return $this->facilitators->firstWhere('role', CocurricularSessionFacilitator::ROLE_PRIMARY);
        }

        return $this->facilitators()->where('role', CocurricularSessionFacilitator::ROLE_PRIMARY)->first();
    }

    public function isPrimaryTeacher(?int $teacherId): bool
    {
        if (! $teacherId) {
            return false;
        }

        $primary = $this->primaryFacilitator();

        return $primary !== null && (int) $primary->teacher_id === (int) $teacherId;
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function activityMaster(): BelongsTo
    {
        return $this->belongsTo(CocurricularActivity::class, 'cocurricular_activity_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function classGroupEntries(): HasMany
    {
        return $this->hasMany(CocurricularSessionClassGroup::class, 'session_id');
    }

    public function facilitators(): HasMany
    {
        return $this->hasMany(CocurricularSessionFacilitator::class, 'session_id');
    }

    public function journals(): HasMany
    {
        return $this->hasMany(CocurricularJournal::class, 'session_id');
    }

    public function journal(): HasOne
    {
        return $this->hasOne(CocurricularJournal::class, 'session_id');
    }

    public function impactedTeacherJournals(): HasMany
    {
        return $this->hasMany(TeacherJournal::class, 'cocurricular_session_id');
    }
}
