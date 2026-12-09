<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class DailyAttendance extends Model
{
    use HasFactory, LogsActivity;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SIGNED = 'signed';
    public const STATUS_FINAL = 'final';
    public const STATUS_REOPENED = 'reopened';

    protected $fillable = [
        'class_group_id',
        'weekly_review_id',
        'responsible_teacher_id',
        'date',
        'status',
        'signed_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'signed_at' => 'datetime',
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
        return $this->status !== self::STATUS_FINAL;
    }

    public function contentHash(): string
    {
        $records = $this->records()
            ->orderBy('student_id')
            ->get(['student_id', 'status', 'note'])
            ->map(fn (AttendanceRecord $r) => [
                'student_id' => $r->student_id,
                'status' => $r->status,
                'note' => $r->note,
            ])
            ->values()
            ->all();

        return hash('sha256', json_encode([
            'id' => $this->id,
            'class_group_id' => $this->class_group_id,
            'responsible_teacher_id' => $this->responsible_teacher_id,
            'date' => $this->date?->format('Y-m-d'),
            'note' => $this->note,
            'records' => $records,
        ], JSON_THROW_ON_ERROR));
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function weeklyReview(): BelongsTo
    {
        return $this->belongsTo(WeeklyAttendanceReview::class, 'weekly_review_id');
    }

    public function responsibleTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'responsible_teacher_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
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
