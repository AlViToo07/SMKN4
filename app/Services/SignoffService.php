<?php

namespace App\Services;

use App\Models\SignoffLog;
use App\Models\TeacherJournal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SignoffService
{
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
            $action = match (true) {
                $journal->status === TeacherJournal::STATUS_RETURNED => SignoffLog::ACTION_RESIGN,
                $onBehalf => SignoffLog::ACTION_SIGN_ON_BEHALF,
                default => SignoffLog::ACTION_SIGN,
            };

            $journal->status = TeacherJournal::STATUS_SIGNED;
            $journal->signed_at = now();
            $journal->save();

            $this->writeLog($journal->id, $user, $action, $journal->contentHash(), $ip, $note);

            return $journal->fresh();
        });
    }

    public function validateTeacherJournal(
        TeacherJournal $journal,
        User $validator,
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

        return DB::transaction(function () use ($journal, $validator, $decision, $validationNote, $ip): TeacherJournal {
            $journal->validated_by = $validator->id;
            $journal->validated_at = now();
            $journal->validation_note = $validationNote;
            $journal->status = $decision === 'validate'
                ? TeacherJournal::STATUS_VALIDATED
                : TeacherJournal::STATUS_RETURNED;
            $journal->save();

            $this->writeLog(
                $journal->id,
                $validator,
                $decision === 'validate' ? SignoffLog::ACTION_VALIDATE : SignoffLog::ACTION_RETURN,
                $journal->contentHash(),
                $ip,
                $validationNote
            );

            return $journal->fresh();
        });
    }

    private function writeLog(
        int $journalId,
        User $user,
        string $action,
        string $contentHash,
        ?string $ip,
        ?string $note
    ): SignoffLog {
        return SignoffLog::query()->create([
            'document_type' => 'teacher_journal',
            'document_id' => $journalId,
            'user_id' => $user->id,
            'name_snapshot' => $user->name,
            'role' => $this->resolvePrimaryRole($user),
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
            RoleSyncService::ROLE_KEPSEK,
            RoleSyncService::ROLE_WAKA_KURIKULUM,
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
