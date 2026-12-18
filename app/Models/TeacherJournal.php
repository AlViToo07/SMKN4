<?php

namespace App\Models;

use App\Contracts\Signable;
use App\Support\SessionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class TeacherJournal extends Model implements Signable
{
    use HasFactory, LogsActivity;

    public const SESSION_HELD = 'held';
    public const SESSION_TEACHER_ABSENT = 'teacher_absent';
    public const SESSION_REPLACED = 'replaced';
    public const SESSION_CLASS_ACTIVITY = 'class_activity';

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

    public const KIND_PELAJARAN = 'pelajaran';
    public const KIND_PERWALIAN = 'perwalian';

    public const KINDS = [
        self::KIND_PELAJARAN => 'Pembelajaran',
        self::KIND_PERWALIAN => 'Perwalian',
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SIGNED = 'signed';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_RETURNED = 'returned';

    protected $fillable = [
        'schedule_id',
        'kind',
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
        'cocurricular_session_id',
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

    public function documentType(): string
    {
        return 'teacher_journal';
    }

    public function documentTypeLabel(): string
    {
        return 'Jurnal Pembelajaran';
    }

    public function documentStatus(): string
    {
        return (string) $this->status;
    }

    public function owningTeacherId(): ?int
    {
        return $this->teacher_id ? (int) $this->teacher_id : null;
    }

    public function validateReadyForSign(): void
    {
        $sessionStatus = (string) $this->session_status;

        if (SessionStatus::requiresReason($sessionStatus)) {
            if (trim((string) $this->absence_reason) === '') {
                throw ValidationException::withMessages([
                    'absence_reason' => 'Alasan ketidakhadiran guru wajib dipilih.',
                ]);
            }

            return;
        }

        if (SessionStatus::requiresSessionLink($sessionStatus) && ! $this->cocurricular_session_id) {
            throw ValidationException::withMessages([
                'cocurricular_session_id' => 'Tautan sesi kokurikuler wajib dipilih untuk status Kelas Mengikuti Kegiatan.',
            ]);
        }

        if (SessionStatus::requiresTopicAndActivity($sessionStatus)) {
            if (trim((string) $this->topic) === '' || trim((string) $this->activity) === '') {
                throw ValidationException::withMessages([
                    'topic' => 'Materi dan uraian kegiatan wajib diisi sebelum mengesahkan jurnal.',
                ]);
            }
        }

        if (! $this->teacher_id) {
            throw ValidationException::withMessages([
                'teacher_id' => 'Guru pelaksana wajib diisi.',
            ]);
        }
    }

    public function applySignoff(string $status, ?User $validator = null, ?string $validationNote = null): void
    {
        if ($status === self::STATUS_SIGNED) {
            $this->status = self::STATUS_SIGNED;
            $this->signed_at = now();
        } else {
            $this->validated_by = $validator?->id;
            $this->validated_at = now();
            $this->validation_note = $validationNote;
            $this->status = $status;
        }

        $this->save();
    }

    public function openForCorrection(string $reason): void
    {
        $this->status = self::STATUS_RETURNED;
        $this->validation_note = 'Koreksi disetujui oleh Waka Kurikulum: ' . $reason;
        $this->save();
    }

    public function documentTitle(): string
    {
        return ($this->classGroup?->name ?? 'Rombel') . ' — ' . ($this->subject?->name ?? 'Mapel');
    }

    public function documentSubtitle(): string
    {
        $dateText = $this->date?->translatedFormat('d M Y') ?? '—';

        return "{$dateText} · Jam ke-{$this->period_start}–{$this->period_end}";
    }

    public function detailUrl(): string
    {
        return route('journals.show', $this);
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
            'cocurricular_session_id' => $this->cocurricular_session_id,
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

    public function cocurricularSession(): BelongsTo
    {
        return $this->belongsTo(CocurricularSession::class, 'cocurricular_session_id');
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
