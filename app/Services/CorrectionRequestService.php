<?php

namespace App\Services;

use App\Models\CorrectionRequest;
use App\Models\DailyAttendance;
use App\Models\TeacherJournal;
use App\Models\User;
use App\Models\WeeklyAttendanceReview;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CorrectionRequestService
{
    public function submit(
        string $documentType,
        int $documentId,
        User $requester,
        string $reason
    ): CorrectionRequest {
        if (! in_array($documentType, ['daily_attendance', 'teacher_journal'], true)) {
            throw ValidationException::withMessages([
                'document_type' => 'Tipe dokumen tidak didukung untuk permintaan koreksi.',
            ]);
        }

        $document = $documentType === 'daily_attendance'
            ? DailyAttendance::find($documentId)
            : TeacherJournal::find($documentId);

        if (! $document) {
            throw ValidationException::withMessages([
                'document_id' => 'Dokumen tidak ditemukan.',
            ]);
        }

        $isLocked = $documentType === 'daily_attendance'
            ? $document->status === DailyAttendance::STATUS_FINAL
            : $document->status === TeacherJournal::STATUS_VALIDATED;

        if (! $isLocked) {
            throw ValidationException::withMessages([
                'status' => 'Hanya dokumen terkunci (final / validated) yang memerlukan permintaan koreksi.',
            ]);
        }

        $alreadyPending = CorrectionRequest::query()
            ->where('document_type', $documentType)
            ->where('document_id', $documentId)
            ->where('status', CorrectionRequest::STATUS_PENDING)
            ->exists();

        if ($alreadyPending) {
            throw ValidationException::withMessages([
                'document_id' => 'Sudah ada permintaan koreksi yang menunggu persetujuan untuk dokumen ini.',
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
        if ($request->status !== CorrectionRequest::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => 'Permintaan koreksi ini sudah diputuskan sebelumnya.',
            ]);
        }

        if (! in_array($decision, [CorrectionRequest::STATUS_APPROVED, CorrectionRequest::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Keputusan tidak valid.',
            ]);
        }

        return DB::transaction(function () use ($request, $decider, $decision): CorrectionRequest {
            $request->status = $decision;
            $request->decided_by = $decider->id;
            $request->decided_at = now();
            $request->save();

            if ($decision === CorrectionRequest::STATUS_APPROVED) {
                if ($request->document_type === 'daily_attendance') {
                    /** @var ?DailyAttendance $attendance */
                    $attendance = DailyAttendance::find($request->document_id);
                    if ($attendance) {
                        $attendance->status = DailyAttendance::STATUS_REOPENED;
                        $attendance->save();

                        if ($attendance->weeklyReview && $attendance->weeklyReview->status === WeeklyAttendanceReview::STATUS_APPROVED) {
                            $attendance->weeklyReview->status = WeeklyAttendanceReview::STATUS_PENDING;
                            $attendance->weeklyReview->save();
                        }
                    }
                } elseif ($request->document_type === 'teacher_journal') {
                    /** @var ?TeacherJournal $journal */
                    $journal = TeacherJournal::find($request->document_id);
                    if ($journal) {
                        $journal->status = TeacherJournal::STATUS_RETURNED;
                        $journal->validation_note = 'Dibuka kembali melalui persetujuan koreksi: ' . $request->reason;
                        $journal->save();
                    }
                }
            }

            activity()
                ->causedBy($decider)
                ->performedOn($request)
                ->withProperties(['decision' => $decision])
                ->log("Memutuskan permintaan koreksi: {$decision}");

            return $request->fresh(['requester', 'decider']);
        });
    }
}
