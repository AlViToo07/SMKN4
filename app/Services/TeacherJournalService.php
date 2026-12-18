<?php

namespace App\Services;

use App\Models\CocurricularSession;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\TeacherJournal;
use App\Models\User;
use App\Support\SessionStatus;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeacherJournalService
{
    public function createNew(array $data, User $actor): TeacherJournal
    {
        $date = \Carbon\Carbon::parse($data['date']);

        if ($date->dayOfWeekIso > 5) {
            throw ValidationException::withMessages([
                'date' => 'Jurnal hanya dapat dibuat pada hari kerja (Senin–Jumat).',
            ]);
        }

        if (! empty($data['schedule_id'])) {
            $schedule = Schedule::query()->findOrFail($data['schedule_id']);

            return $this->saveForSchedule($schedule, $date, $data, $actor);
        }

        $semester = Semester::query()
            ->where('starts_on', '<=', $date->toDateString())
            ->where('ends_on', '>=', $date->toDateString())
            ->first() ?? Semester::current();

        $holiday = $semester
            ? Holiday::query()
                ->where('semester_id', $semester->id)
                ->whereDate('date', $date->toDateString())
                ->first()
            : null;

        if ($holiday) {
            throw ValidationException::withMessages([
                'date' => 'Tanggal ini merupakan hari libur/kegiatan (' . ($holiday->note ?: $holiday->type) . ').',
            ]);
        }

        if ((int) $data['period_start'] > (int) $data['period_end']) {
            throw ValidationException::withMessages([
                'period_end' => 'Jam pelajaran selesai harus >= jam mulai.',
            ]);
        }

        if (strtotime((string) $data['starts_at']) >= strtotime((string) $data['ends_at'])) {
            throw ValidationException::withMessages([
                'ends_at' => 'Waktu selesai harus lebih akhir dari waktu mulai.',
            ]);
        }

        $actorTeacherId = $actor->teacher?->id;
        $this->ensureNoStandaloneOverlap(
            $actorTeacherId,
            $date->toDateString(),
            (int) $data['period_start'],
            (int) $data['period_end'],
            (string) $data['starts_at'],
            (string) $data['ends_at']
        );

        $this->validateJournalContent($data, $actorTeacherId, [
            'date' => $date->toDateString(),
            'class_group_id' => (int) $data['class_group_id'],
            'starts_at' => (string) $data['starts_at'],
            'ends_at' => (string) $data['ends_at'],
        ]);

        return DB::transaction(function () use ($data, $date, $actor): TeacherJournal {
            $sessionStatus = $data['session_status'] ?? TeacherJournal::SESSION_HELD;
            $teacherId = $actor->teacher?->id;

            $journal = TeacherJournal::query()->create([
                'schedule_id' => null,
                'kind' => $data['kind'] ?? TeacherJournal::KIND_PELAJARAN,
                'class_group_id' => $data['class_group_id'],
                'subject_id' => $data['subject_id'],
                'teacher_id' => $teacherId ?: null,
                'date' => $date->toDateString(),
                'period_start' => (int) $data['period_start'],
                'period_end' => (int) $data['period_end'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'room' => $data['room'] ?? null,
                'topic' => $data['topic'] ?? null,
                'objective' => $data['objective'] ?? null,
                'activity' => $data['activity'] ?? null,
                'method' => $data['method'] ?? null,
                'resources' => $data['resources'] ?? null,
                'notes' => $data['notes'] ?? null,
                'session_status' => $sessionStatus,
                'cocurricular_session_id' => SessionStatus::requiresSessionLink($sessionStatus)
                    ? ($data['cocurricular_session_id'] ?? null)
                    : null,
                'absence_reason' => SessionStatus::requiresReason($sessionStatus)
                    ? ($data['absence_reason'] ?? null)
                    : null,
                'status' => TeacherJournal::STATUS_DRAFT,
            ]);

            activity()
                ->causedBy($actor)
                ->performedOn($journal)
                ->log('Membuat jurnal pembelajaran baru');

            return $journal->fresh(['classGroup', 'subject', 'teacher']);
        });
    }

    public function updateJournal(TeacherJournal $journal, array $data, User $actor): TeacherJournal
    {
        if ($journal->schedule) {
            return $this->saveForSchedule($journal->schedule, $journal->date, $data, $actor);
        }

        if (! $journal->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'Jurnal sudah disahkan atau divalidasi dan tidak dapat diedit.',
            ]);
        }

        $teacherId = $journal->teacher_id ?? $actor->teacher?->id;
        $periodStart = (int) ($data['period_start'] ?? $journal->period_start);
        $periodEnd = (int) ($data['period_end'] ?? $journal->period_end);
        $startsAt = (string) ($data['starts_at'] ?? $journal->starts_at);
        $endsAt = (string) ($data['ends_at'] ?? $journal->ends_at);

        $this->ensureNoStandaloneOverlap(
            $teacherId,
            $journal->date?->toDateString() ?? '',
            $periodStart,
            $periodEnd,
            $startsAt,
            $endsAt,
            $journal->id
        );

        $this->validateJournalContent($data, $teacherId, [
            'date' => $journal->date?->toDateString(),
            'class_group_id' => (int) ($data['class_group_id'] ?? $journal->class_group_id),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ]);

        return DB::transaction(function () use ($journal, $data, $actor): TeacherJournal {
            $sessionStatus = $data['session_status'] ?? $journal->session_status;
            $teacherId = $journal->teacher_id ?? $actor->teacher?->id;

            $journal->fill([
                'class_group_id' => $data['class_group_id'] ?? $journal->class_group_id,
                'subject_id' => $data['subject_id'] ?? $journal->subject_id,
                'period_start' => $data['period_start'] ?? $journal->period_start,
                'period_end' => $data['period_end'] ?? $journal->period_end,
                'starts_at' => $data['starts_at'] ?? $journal->starts_at,
                'ends_at' => $data['ends_at'] ?? $journal->ends_at,
                'teacher_id' => $teacherId ?: null,
                'room' => $data['room'] ?? null,
                'topic' => $data['topic'] ?? null,
                'objective' => $data['objective'] ?? null,
                'activity' => $data['activity'] ?? null,
                'method' => $data['method'] ?? null,
                'resources' => $data['resources'] ?? null,
                'notes' => $data['notes'] ?? null,
                'session_status' => $sessionStatus,
                'cocurricular_session_id' => SessionStatus::requiresSessionLink($sessionStatus)
                    ? ($data['cocurricular_session_id'] ?? null)
                    : null,
                'absence_reason' => SessionStatus::requiresReason($sessionStatus)
                    ? ($data['absence_reason'] ?? null)
                    : null,
            ]);
            $journal->save();

            activity()
                ->causedBy($actor)
                ->performedOn($journal)
                ->log('Memperbarui jurnal pembelajaran');

            return $journal->fresh(['classGroup', 'subject', 'teacher']);
        });
    }

    public function saveForSchedule(
        Schedule $schedule,
        CarbonInterface $date,
        array $data,
        User $actor
    ): TeacherJournal {
        if ($date->dayOfWeekIso > 5) {
            throw ValidationException::withMessages([
                'date' => 'Jurnal hanya dapat diisi pada hari kerja (Senin–Jumat).',
            ]);
        }

        if ($date->dayOfWeekIso !== (int) $schedule->day_of_week) {
            throw ValidationException::withMessages([
                'date' => 'Tanggal tidak sesuai dengan hari pada jadwal blok ini.',
            ]);
        }

        $holiday = Holiday::query()
            ->where('semester_id', $schedule->semester_id)
            ->whereDate('date', $date->toDateString())
            ->first();

        if ($holiday) {
            throw ValidationException::withMessages([
                'date' => 'Tanggal ini merupakan hari libur/kegiatan (' . ($holiday->note ?: $holiday->type) . ').',
            ]);
        }

        if (! $schedule->occursOn($date)) {
            $reason = $schedule->replacingPerwalianOn($date) !== null
                ? 'Pada tanggal ini jam pelajaran digantikan oleh jadwal Perwalian.'
                : 'Jadwal blok tidak berlaku pada pekan tanggal ini (pengulangan 2 mingguan atau tidak aktif).';

            throw ValidationException::withMessages([
                'date' => $reason,
            ]);
        }

        return DB::transaction(function () use ($schedule, $date, $data, $actor): TeacherJournal {
            $journal = TeacherJournal::query()
                ->where('schedule_id', $schedule->id)
                ->whereDate('date', $date->toDateString())
                ->first();

            if ($journal && ! $journal->isEditable()) {
                throw ValidationException::withMessages([
                    'status' => 'Jurnal sudah disahkan atau divalidasi dan tidak dapat diedit.',
                ]);
            }

            $teacherId = $journal?->teacher_id ?? $actor->teacher?->id;
            $this->validateJournalContent($data, $teacherId, [
                'date' => $date->toDateString(),
                'class_group_id' => (int) $schedule->class_group_id,
                'starts_at' => (string) $schedule->starts_at,
                'ends_at' => (string) $schedule->ends_at,
            ]);

            $sessionStatus = $data['session_status'] ?? TeacherJournal::SESSION_HELD;
            $absenceReason = SessionStatus::requiresReason($sessionStatus)
                ? ($data['absence_reason'] ?? null)
                : null;
            $cocurricularSessionId = SessionStatus::requiresSessionLink($sessionStatus)
                ? ($data['cocurricular_session_id'] ?? null)
                : null;

            if (! $journal) {
                $journal = new TeacherJournal([
                    'schedule_id' => $schedule->id,
                    'kind' => $schedule->kind ?? TeacherJournal::KIND_PELAJARAN,
                    'class_group_id' => $schedule->class_group_id,
                    'subject_id' => $schedule->subject_id,
                    'date' => $date->toDateString(),
                    'period_start' => $schedule->period_start,
                    'period_end' => $schedule->period_end,
                    'starts_at' => $schedule->starts_at,
                    'ends_at' => $schedule->ends_at,
                    'status' => TeacherJournal::STATUS_DRAFT,
                ]);
            }

            $journal->fill([
                'teacher_id' => $teacherId ?: null,
                'room' => $data['room'] ?? $schedule->room,
                'topic' => $data['topic'] ?? null,
                'objective' => $data['objective'] ?? null,
                'activity' => $data['activity'] ?? null,
                'method' => $data['method'] ?? null,
                'resources' => $data['resources'] ?? null,
                'notes' => $data['notes'] ?? null,
                'session_status' => $sessionStatus,
                'cocurricular_session_id' => $cocurricularSessionId,
                'absence_reason' => $absenceReason,
            ]);
            $journal->save();

            activity()
                ->causedBy($actor)
                ->performedOn($journal)
                ->log('Menyimpan jurnal pembelajaran');

            return $journal->fresh(['schedule', 'classGroup', 'subject', 'teacher']);
        });
    }

    /**
     * @param  array{date?: ?string, class_group_id?: int, starts_at?: string, ends_at?: string}  $context
     */
    private function validateJournalContent(array $data, ?int $defaultTeacherId, array $context = []): void
    {
        $sessionStatus = $data['session_status'] ?? TeacherJournal::SESSION_HELD;
        if (! SessionStatus::isValid($sessionStatus)) {
            throw ValidationException::withMessages([
                'session_status' => 'Status sesi tidak valid.',
            ]);
        }

        if (SessionStatus::requiresReason($sessionStatus) && empty($data['absence_reason'])) {
            throw ValidationException::withMessages([
                'absence_reason' => 'Alasan ketidakhadiran wajib diisi bila guru berhalangan.',
            ]);
        }

        if (SessionStatus::requiresTeachingOrActiveTeacher($sessionStatus) && empty($defaultTeacherId)) {
            throw ValidationException::withMessages([
                'teacher_id' => 'Akun pengguna harus terhubung dengan profil guru aktif.',
            ]);
        }

        if (SessionStatus::requiresSessionLink($sessionStatus)) {
            $sessionId = $data['cocurricular_session_id'] ?? null;
            if (empty($sessionId)) {
                throw ValidationException::withMessages([
                    'cocurricular_session_id' => 'Tautan sesi kokurikuler wajib dipilih.',
                ]);
            }

            $session = CocurricularSession::query()
                ->with('classGroupEntries')
                ->find($sessionId);

            if (! $session || $session->status === CocurricularSession::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'cocurricular_session_id' => 'Sesi kokurikuler tidak ditemukan atau sudah dibatalkan.',
                ]);
            }

            if (! empty($context['date']) && $session->date?->toDateString() !== $context['date']) {
                throw ValidationException::withMessages([
                    'cocurricular_session_id' => 'Sesi kokurikuler harus berada pada tanggal yang sama dengan jurnal pelajaran.',
                ]);
            }

            if (! empty($context['class_group_id']) && ! $session->classGroupEntries->contains('class_group_id', (int) $context['class_group_id'])) {
                throw ValidationException::withMessages([
                    'cocurricular_session_id' => 'Sesi kokurikuler yang dipilih tidak diikuti oleh rombel ini.',
                ]);
            }

            if (! empty($context['starts_at']) && ! empty($context['ends_at'])) {
                $jStart = substr((string) $context['starts_at'], 0, 5);
                $jEnd = substr((string) $context['ends_at'], 0, 5);
                $sStart = substr((string) $session->starts_at, 0, 5);
                $sEnd = substr((string) $session->ends_at, 0, 5);

                if (! ($sStart < $jEnd && $sEnd > $jStart)) {
                    throw ValidationException::withMessages([
                        'cocurricular_session_id' => 'Jam sesi kokurikuler tidak beririsan dengan jam pelajaran ini.',
                    ]);
                }
            }
        }

        if (SessionStatus::requiresTopicAndActivity($sessionStatus)) {
            if (trim((string) ($data['topic'] ?? '')) === '' || trim((string) ($data['activity'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    'topic' => 'Materi dan uraian kegiatan wajib diisi.',
                ]);
            }
        }
    }

    /**
     * T101: Cegah duplikasi / irisan jam jurnal mandiri pada tanggal & guru yang sama.
     */
    private function ensureNoStandaloneOverlap(
        ?int $teacherId,
        string $dateStr,
        int $periodStart,
        int $periodEnd,
        string $startsAt,
        string $endsAt,
        ?int $ignoreJournalId = null
    ): void {
        if (! $teacherId || $dateStr === '') {
            return;
        }

        $cStart = substr($startsAt, 0, 5);
        $cEnd = substr($endsAt, 0, 5);

        $existing = TeacherJournal::query()
            ->where('teacher_id', $teacherId)
            ->whereDate('date', $dateStr)
            ->when($ignoreJournalId !== null, fn ($q) => $q->whereKeyNot($ignoreJournalId))
            ->get(['id', 'period_start', 'period_end', 'starts_at', 'ends_at']);

        foreach ($existing as $other) {
            $periodOverlap = $periodStart <= (int) $other->period_end && $periodEnd >= (int) $other->period_start;
            $oStart = substr((string) $other->starts_at, 0, 5);
            $oEnd = substr((string) $other->ends_at, 0, 5);
            $timeOverlap = $cStart < $oEnd && $cEnd > $oStart;

            if ($periodOverlap || $timeOverlap) {
                throw ValidationException::withMessages([
                    'period_start' => sprintf(
                        'Sudah ada jurnal Anda pada tanggal %s yang beririsan (Jam ke-%d–%d / %s–%s). Gunakan atau edit jurnal tersebut agar tidak ganda.',
                        $dateStr,
                        $other->period_start,
                        $other->period_end,
                        $oStart,
                        $oEnd
                    ),
                ]);
            }
        }
    }

    /**
     * T204: Aksi darurat Waka Kurikulum menandai jadwal belum diisi sebagai Guru Berhalangan.
     */
    public function markAbsentByWaka(
        Schedule $schedule,
        CarbonInterface $date,
        string $absenceReason,
        ?string $note,
        User $waka,
        SignoffService $signoffService,
        ?string $ip = null
    ): TeacherJournal {
        if (! $waka->hasRole(RoleSyncService::ROLE_WAKA_KURIKULUM)) {
            abort(403, 'Hanya Waka Kurikulum yang dapat menandai guru berhalangan secara darurat.');
        }

        if (! array_key_exists($absenceReason, SessionStatus::absenceReasons())) {
            throw ValidationException::withMessages([
                'absence_reason' => 'Alasan ketidakhadiran guru tidak valid.',
            ]);
        }

        if (! $schedule->teacher_id) {
            throw ValidationException::withMessages([
                'schedule_id' => 'Jadwal belum memiliki guru pengampu.',
            ]);
        }

        if ($date->dayOfWeekIso > 5 || $date->dayOfWeekIso !== (int) $schedule->day_of_week) {
            throw ValidationException::withMessages([
                'date' => 'Tanggal tidak sesuai dengan hari efektif jadwal blok ini.',
            ]);
        }

        $dateStr = $date->toDateString();
        $holiday = Holiday::query()
            ->where('semester_id', $schedule->semester_id)
            ->whereDate('date', $dateStr)
            ->first();

        if ($holiday || ! $schedule->occursOn($date)) {
            throw ValidationException::withMessages([
                'date' => 'Jadwal tidak berlaku pada tanggal yang dipilih.',
            ]);
        }

        return DB::transaction(function () use ($schedule, $dateStr, $absenceReason, $note, $waka, $signoffService, $ip): TeacherJournal {
            $alreadyExists = TeacherJournal::query()
                ->where('schedule_id', $schedule->id)
                ->whereDate('date', $dateStr)
                ->exists();

            if ($alreadyExists) {
                throw ValidationException::withMessages([
                    'schedule_id' => 'Jadwal ini sudah memiliki jurnal pada tanggal terpilih.',
                ]);
            }

            $reasonLabel = SessionStatus::absenceReasons()[$absenceReason] ?? $absenceReason;
            $cleanNote = trim((string) $note);
            $auditNote = 'Ditandai berhalangan oleh Waka Kurikulum (' . $reasonLabel . ')'
                . ($cleanNote !== '' ? ': ' . $cleanNote : '.');

            $journal = TeacherJournal::query()->create([
                'schedule_id' => $schedule->id,
                'kind' => $schedule->kind ?? TeacherJournal::KIND_PELAJARAN,
                'class_group_id' => $schedule->class_group_id,
                'subject_id' => $schedule->subject_id,
                'teacher_id' => $schedule->teacher_id,
                'date' => $dateStr,
                'period_start' => $schedule->period_start,
                'period_end' => $schedule->period_end,
                'starts_at' => $schedule->starts_at,
                'ends_at' => $schedule->ends_at,
                'room' => $schedule->room,
                'session_status' => TeacherJournal::SESSION_TEACHER_ABSENT,
                'absence_reason' => $absenceReason,
                'notes' => $cleanNote !== '' ? $cleanNote : $auditNote,
                'status' => TeacherJournal::STATUS_DRAFT,
            ]);

            $journal = $signoffService->signTeacherJournal($journal, $waka, $ip, $auditNote, true);
            $journal = $signoffService->validateTeacherJournal($journal, $waka, 'validate', $auditNote, $ip);

            activity()
                ->causedBy($waka)
                ->performedOn($journal)
                ->withProperties(['absence_reason' => $absenceReason])
                ->log('Menandai guru berhalangan dari daftar jadwal belum diisi');

            return $journal->fresh(['schedule', 'classGroup', 'subject', 'teacher', 'validator']);
        });
    }
}
