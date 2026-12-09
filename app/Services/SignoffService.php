<?php

namespace App\Services;

use App\Models\DailyAttendance;
use App\Models\SignoffLog;
use App\Models\TeacherJournal;
use App\Models\User;
use App\Models\WeeklyAttendanceReview;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SignoffService
{
    public function signDailyAttendance(
        DailyAttendance $attendance,
        User $user,
        ?string $ip = null,
        ?string $note = null,
        bool $onBehalf = false
    ): DailyAttendance {
        if (! $attendance->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'Absensi harian sudah final dan tidak dapat disahkan langsung.',
            ]);
        }

        if ($onBehalf && trim((string) $note) === '') {
            throw ValidationException::withMessages([
                'note' => 'Catatan wajib diisi untuk pengesahan atas nama orang lain.',
            ]);
        }

        return DB::transaction(function () use ($attendance, $user, $ip, $note, $onBehalf): DailyAttendance {
            $action = match (true) {
                $attendance->status === DailyAttendance::STATUS_REOPENED => SignoffLog::ACTION_RESIGN,
                $onBehalf => SignoffLog::ACTION_SIGN_ON_BEHALF,
                default => SignoffLog::ACTION_SIGN,
            };

            $attendance->status = DailyAttendance::STATUS_SIGNED;
            $attendance->signed_at = now();
            $attendance->save();

            $this->writeLog(
                'daily_attendance',
                $attendance->id,
                $user,
                $this->resolvePrimaryRole($user),
                $action,
                $attendance->contentHash(),
                $ip,
                $note
            );

            return $attendance->fresh();
        });
    }

    public function reviewWeeklyAttendance(
        WeeklyAttendanceReview $review,
        User $waliKelas,
        string $decision,
        ?string $note = null,
        ?string $ip = null
    ): WeeklyAttendanceReview {
        if (! in_array($decision, ['approve', 'needs_correction'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Keputusan cek silang mingguan tidak valid.',
            ]);
        }

        if ($decision === 'needs_correction' && trim((string) $note) === '') {
            throw ValidationException::withMessages([
                'note' => 'Catatan wajib diisi saat meminta koreksi.',
            ]);
        }

        return DB::transaction(function () use ($review, $waliKelas, $decision, $note, $ip): WeeklyAttendanceReview {
            $review->reviewed_by = $waliKelas->id;
            $review->reviewed_at = now();
            $review->note = $note;

            if ($decision === 'approve') {
                $review->status = WeeklyAttendanceReview::STATUS_APPROVED;
                $review->save();

                DailyAttendance::query()
                    ->where('class_group_id', $review->class_group_id)
                    ->whereBetween('date', [$review->week_start->toDateString(), $review->week_end->toDateString()])
                    ->update([
                        'weekly_review_id' => $review->id,
                        'status' => DailyAttendance::STATUS_FINAL,
                    ]);

                $action = SignoffLog::ACTION_CROSS_CHECK;
            } else {
                $review->status = WeeklyAttendanceReview::STATUS_NEEDS_CORRECTION;
                $review->save();

                DailyAttendance::query()
                    ->where('class_group_id', $review->class_group_id)
                    ->whereBetween('date', [$review->week_start->toDateString(), $review->week_end->toDateString()])
                    ->where('status', DailyAttendance::STATUS_SIGNED)
                    ->update([
                        'weekly_review_id' => $review->id,
                        'status' => DailyAttendance::STATUS_DRAFT,
                    ]);

                $action = SignoffLog::ACTION_REQUEST_CORRECTION;
            }

            $this->writeLog(
                'weekly_review',
                $review->id,
                $waliKelas,
                $waliKelas->hasRole(RoleSyncService::ROLE_WALI_KELAS)
                    ? RoleSyncService::ROLE_WALI_KELAS
                    : $this->resolvePrimaryRole($waliKelas),
                $action,
                $review->contentHash(),
                $ip,
                $note
            );

            return $review->fresh(['dailyAttendances', 'reviewer']);
        });
    }

    public function signTeacherJournal(
        TeacherJournal $journal,
        User $user,
        ?string $ip = null,
        ?string $note = null,
        bool $onBehalf = false
    ): TeacherJournal {
        if (! $journal->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'Jurnal tidak berada pada status yang dapat disahkan.',
            ]);
        }

        if ($journal->session_status === TeacherJournal::SESSION_TEACHER_ABSENT) {
            if (trim((string) $journal->absence_reason) === '') {
                throw ValidationException::withMessages([
                    'absence_reason' => 'Alasan ketidakhadiran guru wajib dipilih.',
                ]);
            }
        } else {
            if (trim((string) $journal->topic) === '' || trim((string) $journal->activity) === '') {
                throw ValidationException::withMessages([
                    'topic' => 'Materi dan uraian kegiatan wajib diisi sebelum mengesahkan jurnal.',
                ]);
            }
            if (! $journal->teacher_id) {
                throw ValidationException::withMessages([
                    'teacher_id' => 'Guru pelaksana wajib diisi.',
                ]);
            }
        }

        if ($onBehalf && trim((string) $note) === '') {
            throw ValidationException::withMessages([
                'note' => 'Catatan wajib diisi untuk pengesahan atas nama orang lain.',
            ]);
        }

        return DB::transaction(function () use ($journal, $user, $ip, $note, $onBehalf): TeacherJournal {
            $wasReturned = $journal->status === TeacherJournal::STATUS_RETURNED;

            $action = match (true) {
                $wasReturned => SignoffLog::ACTION_RESIGN,
                $onBehalf => SignoffLog::ACTION_SIGN_ON_BEHALF,
                default => SignoffLog::ACTION_SIGN,
            };

            $journal->status = TeacherJournal::STATUS_SIGNED;
            $journal->signed_at = now();
            $journal->save();

            $this->writeLog(
                'teacher_journal',
                $journal->id,
                $user,
                $this->resolvePrimaryRole($user),
                $action,
                $journal->contentHash(),
                $ip,
                $note
            );

            return $journal->fresh();
        });
    }

    public function validateTeacherJournal(
        TeacherJournal $journal,
        User $waka,
        string $decision,
        ?string $validationNote = null,
        ?string $ip = null
    ): TeacherJournal {
        if ($journal->status !== TeacherJournal::STATUS_SIGNED) {
            throw ValidationException::withMessages([
                'status' => 'Hanya jurnal berstatus disahkan yang dapat divalidasi atau dikembalikan.',
            ]);
        }

        if (! in_array($decision, ['validate', 'return'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Keputusan validasi jurnal tidak valid.',
            ]);
        }

        if ($decision === 'return' && trim((string) $validationNote) === '') {
            throw ValidationException::withMessages([
                'validation_note' => 'Catatan pengembalian wajib diisi saat mengembalikan jurnal.',
            ]);
        }

        return DB::transaction(function () use ($journal, $waka, $decision, $validationNote, $ip): TeacherJournal {
            $journal->validated_by = $waka->id;
            $journal->validated_at = now();
            $journal->validation_note = $validationNote;
            $journal->status = $decision === 'validate'
                ? TeacherJournal::STATUS_VALIDATED
                : TeacherJournal::STATUS_RETURNED;
            $journal->save();

            $this->writeLog(
                'teacher_journal',
                $journal->id,
                $waka,
                $waka->hasRole(RoleSyncService::ROLE_WAKA_KEPSEK)
                    ? RoleSyncService::ROLE_WAKA_KEPSEK
                    : $this->resolvePrimaryRole($waka),
                $decision === 'validate' ? SignoffLog::ACTION_VALIDATE : SignoffLog::ACTION_RETURN,
                $journal->contentHash(),
                $ip,
                $validationNote
            );

            return $journal->fresh();
        });
    }

    private function writeLog(
        string $documentType,
        int $documentId,
        User $user,
        string $role,
        string $action,
        string $contentHash,
        ?string $ip,
        ?string $note
    ): SignoffLog {
        return SignoffLog::query()->create([
            'document_type' => $documentType,
            'document_id' => $documentId,
            'user_id' => $user->id,
            'name_snapshot' => $user->name,
            'role' => $role,
            'action' => $action,
            'content_hash' => $contentHash,
            'ip_address' => $ip,
            'note' => $note,
            'created_at' => now(),
        ]);
    }

    private function resolvePrimaryRole(User $user): string
    {
        foreach ([
            RoleSyncService::ROLE_WAKA_KEPSEK,
            RoleSyncService::ROLE_WALI_KELAS,
            RoleSyncService::ROLE_GURU,
            RoleSyncService::ROLE_ADMIN,
        ] as $role) {
            if ($user->hasRole($role)) {
                return $role;
            }
        }

        return $user->getRoleNames()->first() ?? 'user';
    }
}
