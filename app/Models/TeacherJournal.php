<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class TeacherJournal extends Model
{
    use HasFactory, LogsActivity;

    public const SESSION_HELD = 'held';
    public const SESSION_TEACHER_ABSENT = 'teacher_absent';
    public const SESSION_REPLACED = 'replaced';

    public const SESSION_STATUSES = [
        self::SESSION_HELD => 'Terlaksana',
        self::SESSION_TEACHER_ABSENT => 'Guru Berhalangan',
        self::SESSION_REPLACED => 'Digantikan',
    ];

    public const ABSENCE_REASONS = [
        'izin' => 'Izin',
        'sakit' => 'Sakit',
        'dinas' => 'Dinas Luar',
        'tanpa_keterangan' => 'Tanpa Keterangan',
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SIGNED = 'signed';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_RETURNED = 'returned';

    protected $fillable = [
        'schedule_id',
        'class_group_id',
        'subject_id',
        'teacher_id',
        'date',
        'period_start',
        'period_end',
        'starts_at',
        'ends_at',
        'room',
        'topic',
        'objective',
        'activity',
        'method',
        'resources',
        'notes',
        'session_status',
        'absence_reason',
        'status',
        'signed_at',
        'validated_by',
        'validated_at',
        'validation_note',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'period_start' => 'integer',
            'period_end' => 'integer',
            'signed_at' => 'datetime',
            'validated_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty();
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_RETURNED], true);
    }

    public function contentHash(): string
    {
        return hash('sha256', json_encode([
            'id' => $this->id,
            'schedule_id' => $this->schedule_id,
            'class_group_id' => $this->class_group_id,
            'subject_id' => $this->subject_id,
            'teacher_id' => $this->teacher_id,
            'date' => $this->date?->format('Y-m-d'),
            'period_start' => $this->period_start,
            'period_end' => $this->period_end,
            'room' => $this->room,
            'topic' => $this->topic,
            'objective' => $this->objective,
            'activity' => $this->activity,
            'method' => $this->method,
            'resources' => $this->resources,
            'notes' => $this->notes,
            'session_status' => $this->session_status,
            'absence_reason' => $this->absence_reason,
        ], JSON_THROW_ON_ERROR));
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function signoffLogs(): MorphMany
    {
        return $this->morphMany(SignoffLog::class, 'document', 'document_type', 'document_id');
    }

    public function correctionRequests(): MorphMany
    {
        return $this->morphMany(CorrectionRequest::class, 'document', 'document_type', 'document_id');
    }
}
