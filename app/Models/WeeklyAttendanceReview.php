<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class WeeklyAttendanceReview extends Model
{
    use HasFactory, LogsActivity;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_NEEDS_CORRECTION = 'needs_correction';

    protected $fillable = [
        'class_group_id',
        'week_start',
        'week_end',
        'status',
        'reviewed_by',
        'reviewed_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'week_end' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty();
    }

    public function contentHash(): string
    {
        $dailySummary = $this->dailyAttendances()
            ->orderBy('date')
            ->get(['id', 'date', 'status', 'signed_at'])
            ->map(fn (DailyAttendance $d) => [
                'id' => $d->id,
                'date' => $d->date?->format('Y-m-d'),
                'status' => $d->status,
                'signed_at' => $d->signed_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return hash('sha256', json_encode([
            'id' => $this->id,
            'class_group_id' => $this->class_group_id,
            'week_start' => $this->week_start?->format('Y-m-d'),
            'week_end' => $this->week_end?->format('Y-m-d'),
            'note' => $this->note,
            'daily_attendances' => $dailySummary,
        ], JSON_THROW_ON_ERROR));
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function dailyAttendances(): HasMany
    {
        return $this->hasMany(DailyAttendance::class, 'weekly_review_id');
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
