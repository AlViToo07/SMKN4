<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Schedule extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    public const KIND_PELAJARAN = 'pelajaran';
    public const KIND_PERWALIAN = 'perwalian';

    public const KINDS = [
        self::KIND_PELAJARAN => 'Pelajaran',
        self::KIND_PERWALIAN => 'Perwalian',
    ];

    public const DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
    ];

    protected $fillable = [
        'semester_id',
        'class_group_id',
        'subject_id',
        'teacher_id',
        'kind',
        'recurrence_weeks',
        'anchor_date',
        'replaces_schedule_id',
        'day_of_week',
        'period_start',
        'period_end',
        'starts_at',
        'ends_at',
        'room',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'period_start' => 'integer',
            'period_end' => 'integer',
            'recurrence_weeks' => 'integer',
            'anchor_date' => 'date',
            'active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty();
    }

    public function dayName(): string
    {
        return self::DAY_NAMES[$this->day_of_week] ?? (string) $this->day_of_week;
    }

    public function periodLabel(): string
    {
        return $this->period_start === $this->period_end
            ? "Jam ke-{$this->period_start}"
            : "Jam ke-{$this->period_start}–{$this->period_end}";
    }

    public function isPerwalian(): bool
    {
        return ($this->kind ?? self::KIND_PELAJARAN) === self::KIND_PERWALIAN;
    }

    /**
     * Cek apakah jadwal ini berlaku pada tanggal tertentu (bagian 5.3 Addendum):
     * 1. date adalah hari kerja (Senin–Jumat) dan bukan hari libur pada semester jadwal
     * 2. day_of_week jadwal = hari pada date
     * 3. selisih pekan (date - anchor_date) habis dibagi recurrence_weeks
     * 4. jika pelajaran & ada perwalian pengganti aktif yang occursOn(date), hasil false
     *
     * @param  array<int, string>|null  $holidayDates  Daftar Y-m-d libur pada semester ini (opsional cache)
     */
    public function occursOn(
        CarbonInterface $date,
        ?array $holidayDates = null,
        bool $ignoreReplacement = false
    ): bool {
        if (! $this->active) {
            return false;
        }

        if ($date->dayOfWeekIso > 5) {
            return false;
        }

        if ((int) $this->day_of_week !== $date->dayOfWeekIso) {
            return false;
        }

        $dateStr = $date->toDateString();
        if ($this->isHolidayOn($dateStr, $holidayDates)) {
            return false;
        }

        $recurrence = max(1, (int) ($this->recurrence_weeks ?: 1));
        if ($recurrence > 1) {
            $anchor = $this->anchor_date ?? $this->semester?->starts_on;
            if ($anchor) {
                $anchorMonday = Carbon::parse($anchor->toDateString())->startOfWeek(CarbonInterface::MONDAY);
                $targetMonday = Carbon::parse($dateStr)->startOfWeek(CarbonInterface::MONDAY);
                $weeksDiff = intdiv((int) $anchorMonday->diffInDays($targetMonday, false), 7);

                if (abs($weeksDiff) % $recurrence !== 0) {
                    return false;
                }
            }
        }

        if (! $ignoreReplacement && ! $this->isPerwalian()) {
            if ($this->replacingPerwalianOn($date, $holidayDates) !== null) {
                return false;
            }
        }

        return true;
    }

    /**
     * Kembalikan jadwal perwalian pengganti yang aktif menggantikan pelajaran ini pada $date.
     *
     * @param  array<int, string>|null  $holidayDates
     */
    public function replacingPerwalianOn(CarbonInterface $date, ?array $holidayDates = null): ?self
    {
        if ($this->isPerwalian()) {
            return null;
        }

        $replacers = $this->relationLoaded('replacedBySchedules')
            ? $this->replacedBySchedules
            : $this->replacedBySchedules()->with('semester')->get();

        foreach ($replacers as $rep) {
            if ($rep->active && $rep->occursOn($date, $holidayDates, true)) {
                return $rep;
            }
        }

        return null;
    }

    public function needsReplacementReview(): bool
    {
        if (! $this->isPerwalian() || $this->replaces_schedule_id === null) {
            return false;
        }

        $target = $this->relationLoaded('replacedScheduleWithTrashed')
            ? $this->replacedScheduleWithTrashed
            : Schedule::withTrashed()->find($this->replaces_schedule_id);

        return ! $target || $target->trashed() || ! $target->active;
    }

    /**
     * @param  array<int, string>|null  $holidayDates
     */
    private function isHolidayOn(string $dateStr, ?array $holidayDates): bool
    {
        if ($holidayDates !== null) {
            return in_array($dateStr, $holidayDates, true);
        }

        if ($this->relationLoaded('semester') && $this->semester?->relationLoaded('holidays')) {
            return $this->semester->holidays->contains(
                fn (Holiday $h) => $h->date?->toDateString() === $dateStr
            );
        }

        return Holiday::query()
            ->where('semester_id', $this->semester_id)
            ->whereDate('date', $dateStr)
            ->exists();
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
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

    public function replacedSchedule(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_schedule_id');
    }

    public function replacedScheduleWithTrashed(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_schedule_id')->withTrashed();
    }

    public function replacedBySchedules(): HasMany
    {
        return $this->hasMany(self::class, 'replaces_schedule_id')->where('active', true);
    }

    public function teacherJournals(): HasMany
    {
        return $this->hasMany(TeacherJournal::class);
    }
}
