<?php

namespace App\Services;

use App\Contracts\Signable;
use App\Models\SignoffLog;
use App\Models\TeacherJournal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SignoffService
{
    public function sign(
        Signable $document,
        User $user,
        ?string $ip = null,
        ?string $note = null,
        bool $onBehalf = false
    ): Signable {
        if (! $document->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'Jurnal tidak berada pada status yang dapat disahkan.',
            ]);
        }

        $document->validateReadyForSign();

        if ($onBehalf && trim((string) $note) === '') {
            throw ValidationException::withMessages([
                'note' => 'Catatan wajib diisi untuk pengesahan atas nama orang lain.',
            ]);
        }

        return DB::transaction(function () use ($document, $user, $ip, $note, $onBehalf): Signable {
            $action = match (true) {
                $document->documentStatus() === TeacherJournal::STATUS_RETURNED => SignoffLog::ACTION_RESIGN,
                $onBehalf => SignoffLog::ACTION_SIGN_ON_BEHALF,
                default => SignoffLog::ACTION_SIGN,
            };

            $document->applySignoff(TeacherJournal::STATUS_SIGNED);

            $this->writeLog($document, $user, $action, $document->contentHash(), $ip, $note);

            return $document->fresh();
        });
    }

    public function validateDecision(
        Signable $document,
        User $validator,
        string $decision,
        ?string $validationNote = null,
        ?string $ip = null
    ): Signable {
        if ($document->documentStatus() !== TeacherJournal::STATUS_SIGNED) {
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

        return DB::transaction(function () use ($document, $validator, $decision, $validationNote, $ip): Signable {
            $nextStatus = $decision === 'validate'
                ? TeacherJournal::STATUS_VALIDATED
                : TeacherJournal::STATUS_RETURNED;

            $document->applySignoff($nextStatus, $validator, $validationNote);

            $this->writeLog(
                $document,
                $validator,
                $decision === 'validate' ? SignoffLog::ACTION_VALIDATE : SignoffLog::ACTION_RETURN,
                $document->contentHash(),
                $ip,
                $validationNote
            );

            return $document->fresh();
        });
    }

    public function signTeacherJournal(
        TeacherJournal $journal,
        User $user,
        ?string $ip = null,
        ?string $note = null,
        bool $onBehalf = false
    ): TeacherJournal {
        /** @var TeacherJournal $signed */
        $signed = $this->sign($journal, $user, $ip, $note, $onBehalf);

        return $signed;
    }

    public function validateTeacherJournal(
        TeacherJournal $journal,
        User $validator,
        string $decision,
        ?string $validationNote = null,
        ?string $ip = null
    ): TeacherJournal {
        /** @var TeacherJournal $validated */
        $validated = $this->validateDecision($journal, $validator, $decision, $validationNote, $ip);

        return $validated;
    }

    private function writeLog(
        Signable $document,
        User $user,
        string $action,
        string $contentHash,
        ?string $ip,
        ?string $note
    ): SignoffLog {
        return SignoffLog::query()->create([
            'document_type' => $document->documentType(),
            'document_id' => $document->getKey(),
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
