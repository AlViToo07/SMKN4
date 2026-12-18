<?php

namespace App\Services;

use App\Contracts\Signable;
use App\Models\CorrectionRequest;
use App\Models\TeacherJournal;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CorrectionRequestService
{
    public function submit(int $journalId, User $requester, string $reason): CorrectionRequest
    {
        return $this->submitDocument('teacher_journal', $journalId, $requester, $reason);
    }

    public function submitDocument(string $documentType, int $documentId, User $requester, string $reason): CorrectionRequest
    {
        $modelClass = Relation::getMorphedModel($documentType);
        if (! $modelClass || ! is_subclass_of($modelClass, Signable::class)) {
            throw ValidationException::withMessages(['document_type' => 'Tipe dokumen tidak didukung.']);
        }

        /** @var Signable|null $document */
        $document = $modelClass::query()->find($documentId);

        if (! $document) {
            throw ValidationException::withMessages(['document_id' => 'Jurnal tidak ditemukan.']);
        }

        if (! $requester->hasRole(RoleSyncService::ROLE_GURU) || ! $requester->teacher) {
            throw ValidationException::withMessages([
                'requester' => 'Permintaan koreksi hanya dapat diajukan oleh guru.',
            ]);
        }

        if ($document->owningTeacherId() !== $requester->teacher->id) {
            throw ValidationException::withMessages([
                'document_id' => 'Anda hanya dapat mengajukan koreksi untuk jurnal yang Anda buat sendiri.',
            ]);
        }

        if (! in_array($document->documentStatus(), [TeacherJournal::STATUS_SIGNED, TeacherJournal::STATUS_VALIDATED], true)) {
            throw ValidationException::withMessages([
                'status' => 'Jurnal masih dapat diedit langsung tanpa perlu mengajukan permintaan koreksi.',
            ]);
        }

        $alreadyPending = CorrectionRequest::query()
            ->where('document_type', $documentType)
            ->where('document_id', $documentId)
            ->where('status', CorrectionRequest::STATUS_PENDING)
            ->exists();

        if ($alreadyPending) {
            throw ValidationException::withMessages([
                'document_id' => 'Sudah ada permintaan koreksi yang menunggu persetujuan Waka Kurikulum untuk jurnal ini.',
            ]);
        }

        return CorrectionRequest::query()->create([
            'document_type' => $documentType,
            'document_id' => $documentId,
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
                $doc = $request->document;
                if ($doc instanceof Signable) {
                    $doc->openForCorrection($request->reason);
                }
            }

            activity()
                ->causedBy($decider)
                ->performedOn($request)
                ->withProperties([
                    'decision' => $decision,
                    'document_type' => $request->document_type,
                    'document_id' => $request->document_id,
                ])
                ->log("Waka Kurikulum memutuskan permintaan koreksi: {$decision}");

            return $request->fresh(['requester', 'decider']);
        });
    }
}
