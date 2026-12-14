<?php

namespace App\Services;

use App\Models\CorrectionRequest;
use App\Models\TeacherJournal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CorrectionRequestService
{
    public function submit(int $journalId, User $requester, string $reason): CorrectionRequest
    {
        $journal = TeacherJournal::find($journalId);

        if (! $journal) {
            throw ValidationException::withMessages(['document_id' => 'Jurnal tidak ditemukan.']);
        }

        if (! $requester->hasRole(RoleSyncService::ROLE_GURU) || ! $requester->teacher) {
            throw ValidationException::withMessages([
                'requester' => 'Permintaan koreksi hanya dapat diajukan oleh guru.',
            ]);
        }

        if ($journal->teacher_id !== $requester->teacher->id) {
            throw ValidationException::withMessages([
                'document_id' => 'Anda hanya dapat mengajukan koreksi untuk jurnal yang Anda buat sendiri.',
            ]);
        }

        if (! in_array($journal->status, [TeacherJournal::STATUS_SIGNED, TeacherJournal::STATUS_VALIDATED], true)) {
            throw ValidationException::withMessages([
                'status' => 'Jurnal masih dapat diedit langsung tanpa perlu mengajukan permintaan koreksi.',
            ]);
        }

        $alreadyPending = CorrectionRequest::query()
            ->where('document_type', 'teacher_journal')
            ->where('document_id', $journalId)
            ->where('status', CorrectionRequest::STATUS_PENDING)
            ->exists();

        if ($alreadyPending) {
            throw ValidationException::withMessages([
                'document_id' => 'Sudah ada permintaan koreksi yang menunggu persetujuan Waka Kurikulum untuk jurnal ini.',
            ]);
        }

        return CorrectionRequest::query()->create([
            'document_type' => 'teacher_journal',
            'document_id' => $journalId,
            'requested_by' => $requester->id,
            'reason' => $reason,
            'status' => CorrectionRequest::STATUS_PENDING,
        ]);
    }

    public function decide(CorrectionRequest $request, User $decider, string $decision): CorrectionRequest
    {
        if (! $decider->hasRole(RoleSyncService::ROLE_WAKA_KURIKULUM)) {
            throw ValidationException::withMessages([
                'decider' => 'Permintaan koreksi jurnal hanya dapat diputuskan oleh Waka Kurikulum.',
            ]);
        }

        if ($request->status !== CorrectionRequest::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => 'Permintaan koreksi ini sudah diputuskan sebelumnya.',
            ]);
        }

        if (! in_array($decision, [CorrectionRequest::STATUS_APPROVED, CorrectionRequest::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages(['decision' => 'Keputusan tidak valid.']);
        }

        return DB::transaction(function () use ($request, $decider, $decision): CorrectionRequest {
            $request->status = $decision;
            $request->decided_by = $decider->id;
            $request->decided_at = now();
            $request->save();

            if ($decision === CorrectionRequest::STATUS_APPROVED) {
                $journal = TeacherJournal::find($request->document_id);
                if ($journal) {
                    $journal->status = TeacherJournal::STATUS_RETURNED;
                    $journal->validation_note = 'Koreksi disetujui oleh Waka Kurikulum: ' . $request->reason;
                    $journal->save();
                }
            }

            activity()
                ->causedBy($decider)
                ->performedOn($request)
                ->withProperties(['decision' => $decision])
                ->log("Waka Kurikulum memutuskan permintaan koreksi: {$decision}");

            return $request->fresh(['requester', 'decider']);
        });
    }
}
