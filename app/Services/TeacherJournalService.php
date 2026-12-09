<?php

namespace App\Services;

use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\TeacherJournal;
use App\Models\User;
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

        if ($semester) {
            $holiday = Holiday::query()
                ->where('semester_id', $semester->id)
                ->whereDate('date', $date->toDateString())
                ->first();

            if ($holiday) {
                throw ValidationException::withMessages([
                    'date' => 'Tanggal ini merupakan hari libur/kegiatan (' . ($holiday->note ?: $holiday->type) . ').',
                ]);
            }
        }

        $this->validateJournalContent($data, $actor->teacher?->id);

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

        return DB::transaction(function () use ($data, $date, $actor): TeacherJournal {
            $sessionStatus = $data['session_status'] ?? TeacherJournal::SESSION_HELD;
            $teacherId = $data['teacher_id'] ?? $actor->teacher?->id;

            $journal = TeacherJournal::query()->create([
                'schedule_id' => null,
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
                'absence_reason' => $sessionStatus === TeacherJournal::SESSION_TEACHER_ABSENT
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

        $this->validateJournalContent($data, $journal->teacher_id ?? $actor->teacher?->id);

        return DB::transaction(function () use ($journal, $data, $actor): TeacherJournal {
            $sessionStatus = $data['session_status'] ?? $journal->session_status;
            $teacherId = $data['teacher_id'] ?? $journal->teacher_id ?? $actor->teacher?->id;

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
                'absence_reason' => $sessionStatus === TeacherJournal::SESSION_TEACHER_ABSENT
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

            $this->validateJournalContent($data, $schedule->teacher_id ?? $actor->teacher?->id);

            $sessionStatus = $data['session_status'] ?? TeacherJournal::SESSION_HELD;
            $absenceReason = $sessionStatus === TeacherJournal::SESSION_TEACHER_ABSENT
                ? ($data['absence_reason'] ?? null)
                : null;
            $teacherId = $data['teacher_id'] ?? $schedule->teacher_id ?? $actor->teacher?->id;

            if (! $journal) {
                $journal = new TeacherJournal([
                    'schedule_id' => $schedule->id,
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

    private function validateJournalContent(array $data, ?int $defaultTeacherId): void
    {
        $sessionStatus = $data['session_status'] ?? TeacherJournal::SESSION_HELD;
        if (! array_key_exists($sessionStatus, TeacherJournal::SESSION_STATUSES)) {
            throw ValidationException::withMessages([
                'session_status' => 'Status sesi tidak valid.',
            ]);
        }

        if ($sessionStatus === TeacherJournal::SESSION_TEACHER_ABSENT && empty($data['absence_reason'])) {
            throw ValidationException::withMessages([
                'absence_reason' => 'Alasan ketidakhadiran wajib diisi bila guru berhalangan.',
            ]);
        }

        $teacherId = $data['teacher_id'] ?? $defaultTeacherId;
        if (in_array($sessionStatus, [TeacherJournal::SESSION_HELD, TeacherJournal::SESSION_REPLACED], true) && empty($teacherId)) {
            throw ValidationException::withMessages([
                'teacher_id' => 'Guru pelaksana wajib diisi untuk sesi terlaksana/digantikan.',
            ]);
        }

        if ($sessionStatus !== TeacherJournal::SESSION_TEACHER_ABSENT) {
            if (trim((string) ($data['topic'] ?? '')) === '' || trim((string) ($data['activity'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    'topic' => 'Materi dan uraian kegiatan wajib diisi.',
                ]);
            }
        }
    }
}
