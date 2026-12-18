<?php

namespace App\Models;

use App\Contracts\Signable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class CocurricularJournal extends Model implements Signable
{
    use HasFactory, LogsActivity;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SIGNED = 'signed';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_RETURNED = 'returned';

    public const ROLE_WALI_KELAS = 'wali_kelas';
    public const ROLE_PENDAMPING = 'pendamping';

    public const FACILITATOR_ROLES = [
        self::ROLE_WALI_KELAS => 'Guru Wali Kelas',
        self::ROLE_PENDAMPING => 'Pendamping / Fasilitator',
    ];

    protected $fillable = [
        'session_id',
        'cocurricular_activity_id',
        'semester_id',
        'teacher_id',
        'facilitator_role',
        'title',
        'date',
        'starts_at',
        'ends_at',
        'mode',
        'location',
        'class_group_names',
        'facilitator_names',
        'activity',
        'outcome',
        'obstacles',
        'participant_count_actual',
        'notes',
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
            'class_group_names' => 'array',
            'facilitator_names' => 'array',
            'participant_count_actual' => 'integer',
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
        return 'cocurricular_journal';
    }

    public function documentTypeLabel(): string
    {
        return 'Jurnal Kokurikuler';
    }

    public function documentStatus(): string
    {
        return (string) $this->status;
    }

    public function owningTeacherId(): ?int
    {
        return $this->teacher_id ? (int) $this->teacher_id : null;
    }

    public function facilitatorRoleLabel(): string
    {
        return self::FACILITATOR_ROLES[$this->facilitator_role] ?? (string) $this->facilitator_role;
    }

    public function validateReadyForSign(): void
    {
        if (! $this->teacher_id) {
            throw ValidationException::withMessages([
                'teacher_id' => 'Guru pelaksana wajib diisi.',
            ]);
        }

        if (trim((string) $this->title) === '') {
            throw ValidationException::withMessages([
                'title' => 'Judul kegiatan kokurikuler wajib diisi.',
            ]);
        }

        if (trim((string) $this->activity) === '') {
            throw ValidationException::withMessages([
                'activity' => 'Uraian kegiatan kokurikuler wajib diisi sebelum mengesahkan jurnal.',
            ]);
        }
    }

    public function applySignoff(string $status, ?User $validator = null, ?string $validationNote = null): void
    {
        if ($status === self::STATUS_SIGNED) {
            $this->status = self::STATUS_SIGNED;
            $this->signed_at = now();
            $this->save();

            if ($this->session && $this->session->status === CocurricularSession::STATUS_PLANNED) {
                $this->session->update(['status' => CocurricularSession::STATUS_HELD]);
            }

            return;
        }

        $this->validated_by = $validator?->id;
        $this->validated_at = now();
        $this->validation_note = $validationNote;
        $this->status = $status;
        $this->save();
    }

    public function openForCorrection(string $reason): void
    {
        $this->status = self::STATUS_RETURNED;
        $this->validation_note = 'Koreksi disetujui oleh Waka Kurikulum: ' . $reason;
        $this->save();
    }

    public function contentHash(): string
    {
        return hash('sha256', json_encode([
            'id' => $this->id,
            'session_id' => $this->session_id,
            'cocurricular_activity_id' => $this->cocurricular_activity_id,
            'teacher_id' => $this->teacher_id,
            'facilitator_role' => $this->facilitator_role,
            'title' => $this->title,
            'date' => $this->date?->format('Y-m-d'),
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
            'mode' => $this->mode,
            'location' => $this->location,
            'class_group_names' => $this->class_group_names,
            'facilitator_names' => $this->facilitator_names,
            'activity' => $this->activity,
            'outcome' => $this->outcome,
            'obstacles' => $this->obstacles,
            'participant_count_actual' => $this->participant_count_actual,
            'notes' => $this->notes,
        ], JSON_THROW_ON_ERROR));
    }

    public function documentTitle(): string
    {
        return (string) $this->title;
    }

    public function documentSubtitle(): string
    {
        $dateText = $this->date?->translatedFormat('d M Y') ?? '—';
        $time = substr((string) $this->starts_at, 0, 5) . '–' . substr((string) $this->ends_at, 0, 5);

        return "{$dateText} · {$time} · {$this->facilitatorRoleLabel()}";
    }

    public function detailUrl(): string
    {
        return route('cocurricular.journals.show', $this);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CocurricularSession::class, 'session_id');
    }

    public function activityMaster(): BelongsTo
    {
        return $this->belongsTo(CocurricularActivity::class, 'cocurricular_activity_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function classGroups(): BelongsToMany
    {
        return $this->belongsToMany(
            ClassGroup::class,
            'cocurricular_journal_class_groups',
            'journal_id',
            'class_group_id'
        )->withTimestamps();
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

    public function attachments(): HasMany
    {
        return $this->hasMany(CocurricularAttachment::class, 'cocurricular_journal_id');
    }
}
