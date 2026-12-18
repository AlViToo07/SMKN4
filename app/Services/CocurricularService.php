<?php

namespace App\Services;

use App\Models\ClassGroup;
use App\Models\CocurricularActivity;
use App\Models\CocurricularJournal;
use App\Models\CocurricularSession;
use App\Models\CocurricularSessionClassGroup;
use App\Models\CocurricularSessionFacilitator;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\TeacherJournal;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CocurricularService
{
    /**
     * Formulir Kokurikuler dibuat langsung oleh Guru (Wali Kelas atau Pendamping / Fasilitator).
     * Setiap guru mengisi 1 jurnal miliknya sendiri dengan teacher_id terkunci ke akun login (Pasal II).
     *
     * @param  array<string, mixed>  $data
     * @return array{journal: CocurricularJournal, warnings: array<int, string>}
     */
    public function createJournalByTeacher(array $data, User $actor): array
    {
        $teacher = $actor->teacher;
        if (! $teacher || ! $teacher->active) {
            throw ValidationException::withMessages([
                'teacher_id' => 'Akun pengguna harus terhubung dengan profil guru aktif.',
            ]);
        }

        $date = Carbon::parse((string) $data['date']);
        $semester = $this->resolveSemesterForDate($date);
        if (! $semester) {
            throw ValidationException::withMessages([
                'date' => "Tidak ditemukan semester yang mencakup tanggal {$date->format('d M Y')}.",
            ]);
        }

        $this->ensureValidCalendarDate($date, $semester);

        $startsAt = $this->normalizeTime((string) $data['starts_at']);
        $endsAt = $this->normalizeTime((string) $data['ends_at']);
        if (strtotime($startsAt) >= strtotime($endsAt)) {
            throw ValidationException::withMessages([
                'ends_at' => 'Waktu selesai harus lebih akhir dari waktu mulai.',
            ]);
        }

        $classGroupIds = array_values(array_unique(array_map('intval', $data['class_group_ids'] ?? [])));
        if ($classGroupIds === []) {
            throw ValidationException::withMessages([
                'class_group_ids' => 'Pilih minimal satu rombel yang mengikuti kegiatan.',
            ]);
        }

        $facilitatorRole = (string) ($data['facilitator_role'] ?? CocurricularJournal::ROLE_PENDAMPING);
        $this->validateFacilitatorRole($facilitatorRole, $teacher->id, $classGroupIds);

        $activityMaster = ! empty($data['cocurricular_activity_id'])
            ? CocurricularActivity::query()->find($data['cocurricular_activity_id'])
            : null;

        $title = trim((string) ($data['title'] ?? $activityMaster?->name ?? ''));
        if ($title === '') {
            throw ValidationException::withMessages([
                'title' => 'Judul kegiatan kokurikuler wajib diisi atau dipilih dari Master Kegiatan.',
            ]);
        }

        if (trim((string) ($data['activity'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'activity' => 'Uraian kegiatan kokurikuler wajib diisi.',
            ]);
        }

        $mode = (string) ($data['mode'] ?? $activityMaster?->mode ?? CocurricularSession::MODE_OUTDOOR);
        $location = trim((string) ($data['location'] ?? $activityMaster?->default_location ?? '')) ?: null;

        return DB::transaction(function () use (
            $data,
            $actor,
            $teacher,
            $semester,
            $date,
            $startsAt,
            $endsAt,
            $classGroupIds,
            $facilitatorRole,
            $activityMaster,
            $title,
            $mode,
            $location
        ): array {
            $session = $this->resolveOrCreateSessionForJournal(
                $data['session_id'] ?? null,
                $semester,
                $activityMaster?->id,
                $title,
                $mode,
                $location,
                $date,
                $startsAt,
                $endsAt,
                $classGroupIds,
                $teacher->id,
                $facilitatorRole,
                $actor
            );

            $alreadyFilled = CocurricularJournal::query()
                ->where('session_id', $session->id)
                ->where('teacher_id', $teacher->id)
                ->exists();

            if ($alreadyFilled) {
                throw ValidationException::withMessages([
                    'session_id' => 'Anda sudah memiliki jurnal kokurikuler untuk sesi kegiatan ini. Silakan edit jurnal tersebut.',
                ]);
            }

            $classGroupNames = ClassGroup::query()
                ->whereIn('id', $classGroupIds)
                ->orderBy('name')
                ->pluck('name')
                ->values()
                ->all();

            $journal = CocurricularJournal::query()->create([
                'session_id' => $session->id,
                'cocurricular_activity_id' => $activityMaster?->id,
                'semester_id' => $semester->id,
                'teacher_id' => $teacher->id,
                'facilitator_role' => $facilitatorRole,
                'title' => $title,
                'date' => $date->toDateString(),
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'mode' => $mode,
                'location' => $location,
                'class_group_names' => $classGroupNames,
                'facilitator_names' => [$teacher->name . ' (' . (CocurricularJournal::FACILITATOR_ROLES[$facilitatorRole] ?? $facilitatorRole) . ')'],
                'activity' => $data['activity'],
                'outcome' => $data['outcome'] ?? null,
                'obstacles' => $data['obstacles'] ?? null,
                'participant_count_actual' => isset($data['participant_count_actual']) && $data['participant_count_actual'] !== ''
                    ? (int) $data['participant_count_actual']
                    : null,
                'notes' => $data['notes'] ?? null,
                'status' => CocurricularJournal::STATUS_DRAFT,
            ]);

            $journal->classGroups()->sync($classGroupIds);

            $warnings = $this->collectNonBlockingWarnings(
                $semester,
                $date,
                $startsAt,
                $endsAt,
                $classGroupIds,
                [$teacher->id]
            );

            activity()
                ->causedBy($actor)
                ->performedOn($journal)
                ->withProperties(['facilitator_role' => $facilitatorRole, 'session_id' => $session->id])
                ->log('Membuat formulir jurnal kokurikuler');

            return [
                'journal' => $journal->fresh(['session', 'activityMaster', 'classGroups', 'teacher']),
                'warnings' => $warnings,
            ];
        });
    }

    /**
     * Perbarui draf / jurnal dikembalikan milik guru pelaksana sendiri.
     *
     * @param  array<string, mixed>  $data
     * @return array{journal: CocurricularJournal, warnings: array<int, string>}
     */
    public function updateJournalByTeacher(CocurricularJournal $journal, array $data, User $actor): array
    {
        $teacher = $actor->teacher;
        if (! $teacher || ! $teacher->active || (int) $journal->teacher_id !== (int) $teacher->id) {
            throw ValidationException::withMessages([
                'teacher_id' => 'Anda hanya dapat mengubah jurnal kokurikuler milik Anda sendiri.',
            ]);
        }

        if (! $journal->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'Jurnal kokurikuler sudah disahkan atau divalidasi dan tidak dapat diedit.',
            ]);
        }

        $date = isset($data['date']) ? Carbon::parse((string) $data['date']) : $journal->date;
        $semester = $this->resolveSemesterForDate($date) ?? $journal->semester;
        if ($semester) {
            $this->ensureValidCalendarDate($date, $semester);
        }

        $startsAt = isset($data['starts_at']) ? $this->normalizeTime((string) $data['starts_at']) : $journal->starts_at;
        $endsAt = isset($data['ends_at']) ? $this->normalizeTime((string) $data['ends_at']) : $journal->ends_at;
        if (strtotime($startsAt) >= strtotime($endsAt)) {
            throw ValidationException::withMessages([
                'ends_at' => 'Waktu selesai harus lebih akhir dari waktu mulai.',
            ]);
        }

        $classGroupIds = array_values(array_unique(array_map(
            'intval',
            $data['class_group_ids'] ?? $journal->classGroups()->pluck('class_groups.id')->all()
        )));
        if ($classGroupIds === []) {
            throw ValidationException::withMessages([
                'class_group_ids' => 'Pilih minimal satu rombel yang mengikuti kegiatan.',
            ]);
        }

        $facilitatorRole = (string) ($data['facilitator_role'] ?? $journal->facilitator_role);
        $this->validateFacilitatorRole($facilitatorRole, $teacher->id, $classGroupIds);

        $activityMaster = array_key_exists('cocurricular_activity_id', $data)
            ? (! empty($data['cocurricular_activity_id']) ? CocurricularActivity::query()->find($data['cocurricular_activity_id']) : null)
            : $journal->activityMaster;

        $title = trim((string) ($data['title'] ?? $activityMaster?->name ?? $journal->title));
        if ($title === '') {
            throw ValidationException::withMessages([
                'title' => 'Judul kegiatan kokurikuler wajib diisi.',
            ]);
        }

        if (trim((string) ($data['activity'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'activity' => 'Uraian kegiatan kokurikuler wajib diisi.',
            ]);
        }

        $mode = (string) ($data['mode'] ?? $journal->mode);
        $location = array_key_exists('location', $data)
            ? (trim((string) $data['location']) ?: null)
            : $journal->location;

        return DB::transaction(function () use (
            $journal,
            $data,
            $actor,
            $teacher,
            $semester,
            $date,
            $startsAt,
            $endsAt,
            $classGroupIds,
            $facilitatorRole,
            $activityMaster,
            $title,
            $mode,
            $location
        ): array {
            $classGroupNames = ClassGroup::query()
                ->whereIn('id', $classGroupIds)
                ->orderBy('name')
                ->pluck('name')
                ->values()
                ->all();

            $journal->fill([
                'cocurricular_activity_id' => $activityMaster?->id,
                'semester_id' => $semester?->id,
                'facilitator_role' => $facilitatorRole,
                'title' => $title,
                'date' => $date->toDateString(),
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'mode' => $mode,
                'location' => $location,
                'class_group_names' => $classGroupNames,
                'facilitator_names' => [$teacher->name . ' (' . (CocurricularJournal::FACILITATOR_ROLES[$facilitatorRole] ?? $facilitatorRole) . ')'],
                'activity' => $data['activity'],
                'outcome' => $data['outcome'] ?? null,
                'obstacles' => $data['obstacles'] ?? null,
                'participant_count_actual' => isset($data['participant_count_actual']) && $data['participant_count_actual'] !== ''
                    ? (int) $data['participant_count_actual']
                    : null,
                'notes' => $data['notes'] ?? null,
            ]);
            $journal->save();
            $journal->classGroups()->sync($classGroupIds);

            if ($journal->session) {
                foreach ($classGroupIds as $cgId) {
                    CocurricularSessionClassGroup::query()->firstOrCreate([
                        'session_id' => $journal->session_id,
                        'class_group_id' => $cgId,
                    ]);
                }

                // Jika sesi hanya punya jurnal ini (belum ada jurnal lain yang disahkan), sinkronkan metadata sesi
                $otherSignedExists = $journal->session->journals()
                    ->whereKeyNot($journal->id)
                    ->whereIn('status', [CocurricularJournal::STATUS_SIGNED, CocurricularJournal::STATUS_VALIDATED])
                    ->exists();
                if (! $otherSignedExists && $journal->session->status !== CocurricularSession::STATUS_CANCELLED) {
                    $journal->session->update([
                        'cocurricular_activity_id' => $activityMaster?->id,
                        'title' => $title,
                        'mode' => $mode,
                        'location' => $location,
                        'date' => $date->toDateString(),
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                    ]);
                }
            }

            $warnings = $semester
                ? $this->collectNonBlockingWarnings($semester, $date, $startsAt, $endsAt, $classGroupIds, [$teacher->id])
                : [];

            activity()
                ->causedBy($actor)
                ->performedOn($journal)
                ->log('Memperbarui jurnal kokurikuler');

            return [
                'journal' => $journal->fresh(['session', 'activityMaster', 'classGroups', 'teacher']),
                'warnings' => $warnings,
            ];
        });
    }

    /**
     * Pembatalan sesi kokurikuler (jika tidak ada jurnal yang sudah disahkan/divalidasi).
     *
     * @return array{session: CocurricularSession, impacted_journals_count: int}
     */
    public function cancelSession(CocurricularSession $session, string $reason, User $actor): array
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'cancel_reason' => 'Alasan pembatalan sesi wajib diisi.',
            ]);
        }

        $hasLockedJournal = $session->journals()
            ->whereIn('status', [CocurricularJournal::STATUS_SIGNED, CocurricularJournal::STATUS_VALIDATED])
            ->exists();
        if ($hasLockedJournal) {
            throw ValidationException::withMessages([
                'status' => 'Sesi tidak dapat dibatalkan karena sudah ada jurnal yang disahkan atau divalidasi.',
            ]);
        }

        return DB::transaction(function () use ($session, $reason, $actor): array {
            $session->update([
                'status' => CocurricularSession::STATUS_CANCELLED,
                'cancel_reason' => trim($reason),
            ]);

            $impactedCount = TeacherJournal::query()
                ->where('cocurricular_session_id', $session->id)
                ->count();

            activity()
                ->causedBy($actor)
                ->performedOn($session)
                ->withProperties(['cancel_reason' => trim($reason), 'impacted_journals' => $impactedCount])
                ->log('Membatalkan sesi kokurikuler');

            return [
                'session' => $session->fresh(),
                'impacted_journals_count' => $impactedCount,
            ];
        });
    }

    /**
     * Daftar pelajaran reguler yang berpotensi tergeser kegiatan kokurikuler pada $date (Dashboard Waka/Kepsek).
     *
     * @param  array<int, string>|null  $holidayDates
     * @return Collection<int, array<string, mixed>>
     */
    public function potentiallyDisplacedLessons(CarbonInterface $date, ?Semester $semester = null, ?array $holidayDates = null): Collection
    {
        $semester ??= $this->resolveSemesterForDate($date);
        if (! $semester || $date->dayOfWeekIso > 5) {
            return collect();
        }

        $dateStr = $date->toDateString();

        $sessions = CocurricularSession::query()
            ->where('semester_id', $semester->id)
            ->whereDate('date', $dateStr)
            ->where('status', '!=', CocurricularSession::STATUS_CANCELLED)
            ->with('classGroupEntries')
            ->get();

        if ($sessions->isEmpty()) {
            return collect();
        }

        $holidayDates ??= Holiday::query()
            ->where('semester_id', $semester->id)
            ->pluck('date')
            ->map(fn ($d) => $d->toDateString())
            ->all();

        $schedules = Schedule::query()
            ->where('semester_id', $semester->id)
            ->where('kind', Schedule::KIND_PELAJARAN)
            ->where('day_of_week', $date->dayOfWeekIso)
            ->where('active', true)
            ->with(['classGroup', 'subject', 'teacher', 'semester', 'replacedBySchedules.semester'])
            ->get()
            ->filter(fn (Schedule $s) => $s->occursOn($date, $holidayDates));

        $journalsBySchedule = TeacherJournal::query()
            ->whereIn('schedule_id', $schedules->pluck('id'))
            ->whereDate('date', $dateStr)
            ->get()
            ->keyBy('schedule_id');

        $displaced = collect();

        foreach ($schedules as $sch) {
            $schStart = substr((string) $sch->starts_at, 0, 5);
            $schEnd = substr((string) $sch->ends_at, 0, 5);

            foreach ($sessions as $sess) {
                if (! $sess->classGroupEntries->contains('class_group_id', $sch->class_group_id)) {
                    continue;
                }

                $sStart = substr((string) $sess->starts_at, 0, 5);
                $sEnd = substr((string) $sess->ends_at, 0, 5);

                if ($sStart < $schEnd && $sEnd > $schStart) {
                    $journal = $journalsBySchedule->get($sch->id);
                    $displaced->push([
                        'schedule' => $sch,
                        'session' => $sess,
                        'journal' => $journal,
                        'marked_class_activity' => $journal?->session_status === TeacherJournal::SESSION_CLASS_ACTIVITY,
                    ]);
                    break;
                }
            }
        }

        return $displaced;
    }

    /**
     * @return array<int, string>
     */
    public function collectNonBlockingWarnings(
        Semester $semester,
        CarbonInterface $date,
        string $startsAt,
        string $endsAt,
        array $classGroupIds,
        array $teacherIds
    ): array {
        $warnings = [];
        $sStart = substr($startsAt, 0, 5);
        $sEnd = substr($endsAt, 0, 5);

        $daySchedules = Schedule::query()
            ->where('semester_id', $semester->id)
            ->where('day_of_week', $date->dayOfWeekIso)
            ->where('active', true)
            ->where(function ($q) use ($classGroupIds, $teacherIds): void {
                $q->whereIn('class_group_id', $classGroupIds)
                    ->orWhereIn('teacher_id', $teacherIds);
            })
            ->with(['classGroup', 'subject', 'teacher', 'semester', 'replacedBySchedules.semester'])
            ->get()
            ->filter(function (Schedule $sch) use ($date, $sStart, $sEnd): bool {
                if (! $sch->occursOn($date)) {
                    return false;
                }
                $schStart = substr((string) $sch->starts_at, 0, 5);
                $schEnd = substr((string) $sch->ends_at, 0, 5);

                return $schStart < $sEnd && $schEnd > $sStart;
            });

        foreach ($daySchedules as $sch) {
            if (in_array((int) $sch->class_group_id, $classGroupIds, true) && ! $sch->isPerwalian()) {
                $warnings[] = sprintf(
                    'Pelajaran reguler beririsan pada %s: %s — %s (%s–%s) dapat ditandai "Kelas Mengikuti Kegiatan" oleh gurunya.',
                    $date->format('d M Y'),
                    $sch->classGroup?->name ?? 'Rombel',
                    $sch->subject?->name ?? 'Mapel',
                    substr((string) $sch->starts_at, 0, 5),
                    substr((string) $sch->ends_at, 0, 5)
                );
            }
            if ($sch->teacher_id && in_array((int) $sch->teacher_id, $teacherIds, true)) {
                $warnings[] = sprintf(
                    'Anda memiliki jadwal mengajar %s di %s pada jam %s–%s.',
                    $sch->subject?->name ?? 'Mapel',
                    $sch->classGroup?->name ?? 'Rombel',
                    substr((string) $sch->starts_at, 0, 5),
                    substr((string) $sch->ends_at, 0, 5)
                );
            }
        }

        return $warnings;
    }

    private function resolveOrCreateSessionForJournal(
        mixed $sessionId,
        Semester $semester,
        ?int $activityMasterId,
        string $title,
        string $mode,
        ?string $location,
        CarbonInterface $date,
        string $startsAt,
        string $endsAt,
        array $classGroupIds,
        int $teacherId,
        string $facilitatorRole,
        User $actor
    ): CocurricularSession {
        if (! empty($sessionId)) {
            $session = CocurricularSession::query()->find($sessionId);
            if (! $session || $session->status === CocurricularSession::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'session_id' => 'Sesi kokurikuler yang dipilih tidak ditemukan atau sudah dibatalkan.',
                ]);
            }
        } else {
            // Temukan sesi dengan judul, tanggal, dan rentang jam yang sama agar beberapa guru (wali kelas + pendamping) terhubung ke kegiatan yang sama
            $session = CocurricularSession::query()
                ->whereDate('date', $date->toDateString())
                ->where('title', $title)
                ->where('starts_at', $startsAt)
                ->where('ends_at', $endsAt)
                ->where('status', '!=', CocurricularSession::STATUS_CANCELLED)
                ->first();

            if (! $session) {
                $session = CocurricularSession::query()->create([
                    'semester_id' => $semester->id,
                    'cocurricular_activity_id' => $activityMasterId,
                    'title' => $title,
                    'mode' => $mode,
                    'location' => $location,
                    'date' => $date->toDateString(),
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'status' => CocurricularSession::STATUS_PLANNED,
                    'created_by' => $actor->id,
                ]);
            }
        }

        foreach ($classGroupIds as $cgId) {
            CocurricularSessionClassGroup::query()->firstOrCreate([
                'session_id' => $session->id,
                'class_group_id' => $cgId,
            ]);
        }

        CocurricularSessionFacilitator::query()->firstOrCreate(
            ['session_id' => $session->id, 'teacher_id' => $teacherId],
            ['role' => $facilitatorRole === CocurricularJournal::ROLE_WALI_KELAS ? CocurricularSessionFacilitator::ROLE_PRIMARY : CocurricularSessionFacilitator::ROLE_COMPANION]
        );

        return $session;
    }

    private function validateFacilitatorRole(string $role, int $teacherId, array $classGroupIds): void
    {
        if (! array_key_exists($role, CocurricularJournal::FACILITATOR_ROLES)) {
            throw ValidationException::withMessages([
                'facilitator_role' => 'Peran pelaksana kokurikuler tidak valid.',
            ]);
        }

        if ($role === CocurricularJournal::ROLE_WALI_KELAS) {
            $isHomeroomOfSelected = ClassGroup::query()
                ->whereIn('id', $classGroupIds)
                ->where('homeroom_teacher_id', $teacherId)
                ->exists();

            if (! $isHomeroomOfSelected) {
                throw ValidationException::withMessages([
                    'facilitator_role' => 'Anda tidak terdaftar sebagai Guru Wali dari rombel yang dipilih. Pilih peran Pendamping / Fasilitator atau pilih rombel binaan Anda.',
                ]);
            }
        }
    }

    private function ensureValidCalendarDate(CarbonInterface $date, Semester $semester): void
    {
        if ($date->dayOfWeekIso > 5) {
            throw ValidationException::withMessages([
                'date' => 'Kegiatan kokurikuler hanya dapat dicatat pada hari kerja (Senin–Jumat).',
            ]);
        }

        $holiday = Holiday::query()
            ->where('semester_id', $semester->id)
            ->whereDate('date', $date->toDateString())
            ->first();

        if ($holiday && $holiday->type !== 'kegiatan') {
            throw ValidationException::withMessages([
                'date' => 'Tanggal ini merupakan hari libur/ujian (' . ($holiday->note ?: $holiday->type) . ').',
            ]);
        }
    }

    private function resolveSemesterForDate(CarbonInterface $date): ?Semester
    {
        return Semester::query()
            ->where('starts_on', '<=', $date->toDateString())
            ->where('ends_on', '>=', $date->toDateString())
            ->first()
            ?? Semester::current();
    }

    private function normalizeTime(string $time): string
    {
        $ts = strtotime($time);

        return $ts === false ? $time : date('H:i:s', $ts);
    }
}
