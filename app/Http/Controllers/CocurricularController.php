<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\CocurricularActivity;
use App\Models\CocurricularAttachment;
use App\Models\CocurricularJournal;
use App\Models\CocurricularSession;
use App\Models\Semester;
use App\Services\CocurricularService;
use App\Services\RoleSyncService;
use App\Services\SignoffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CocurricularController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isMonitor = $user->hasAnyRole(RoleSyncService::MONITOR_ROLES);
        $isTeacher = $this->userIsActiveTeacher($user);
        $statusFilter = $request->query('status', 'all');
        $modeFilter = $request->query('mode', 'all');

        $query = CocurricularJournal::query()
            ->with(['teacher', 'validator', 'activityMaster', 'classGroups', 'session'])
            ->orderByDesc('date')
            ->orderBy('starts_at');

        if (! $isMonitor) {
            if (! $user->teacher) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('teacher_id', $user->teacher->id);
            }
        }

        if (in_array($statusFilter, ['draft', 'signed', 'validated', 'returned'], true)) {
            $query->where('status', $statusFilter);
        }

        if (array_key_exists($modeFilter, CocurricularSession::MODES)) {
            $query->where('mode', $modeFilter);
        }

        return view('cocurricular.index', [
            'journals' => $query->paginate(20)->withQueryString(),
            'statusFilter' => $statusFilter,
            'modeFilter' => $modeFilter,
            'isMonitor' => $isMonitor,
            'isTeacher' => $isTeacher,
            'currentTeacher' => $user->teacher,
            'modes' => CocurricularSession::MODES,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $this->ensureTeacher($user);

        $semester = Semester::current();

        $classGroups = ClassGroup::query()
            ->where('active', true)
            ->with(['program', 'academicYear'])
            ->orderByDesc('academic_year_id')
            ->orderBy('grade')
            ->orderBy('name')
            ->get();

        $masterActivities = CocurricularActivity::query()
            ->where('active', true)
            ->orderBy('name')
            ->get();

        $existingSessions = $semester
            ? CocurricularSession::query()
                ->where('semester_id', $semester->id)
                ->where('status', '!=', CocurricularSession::STATUS_CANCELLED)
                ->with('classGroupEntries')
                ->orderByDesc('date')
                ->limit(30)
                ->get()
            : collect();

        $homeroomClassIds = $classGroups
            ->where('homeroom_teacher_id', $user->teacher->id)
            ->pluck('id')
            ->values()
            ->all();

        return view('cocurricular.create', [
            'semester' => $semester,
            'classGroups' => $classGroups,
            'masterActivities' => $masterActivities,
            'existingSessions' => $existingSessions,
            'homeroomClassIds' => $homeroomClassIds,
            'currentTeacher' => $user->teacher,
            'modes' => CocurricularSession::MODES,
            'facilitatorRoles' => CocurricularJournal::FACILITATOR_ROLES,
        ]);
    }

    public function store(
        Request $request,
        CocurricularService $service,
        SignoffService $signoffService
    ): RedirectResponse {
        $user = $request->user();
        $this->ensureTeacher($user);

        if (empty($request->input('class_group_ids')) && $request->filled('fallback_class_group_id')) {
            $request->merge([
                'class_group_ids' => [(int) $request->input('fallback_class_group_id')],
            ]);
        }

        $validated = $request->validate([
            'session_id' => ['nullable', 'exists:cocurricular_sessions,id'],
            'cocurricular_activity_id' => ['nullable', 'exists:cocurricular_activities,id'],
            'facilitator_role' => ['required', 'in:wali_kelas,pendamping'],
            'title' => ['required_without:cocurricular_activity_id', 'nullable', 'string', 'max:200'],
            'date' => ['required', 'date'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'mode' => ['required', 'in:dalam_sekolah,luar_sekolah'],
            'location' => ['nullable', 'string', 'max:200'],
            'class_group_ids' => ['required', 'array', 'min:1'],
            'class_group_ids.*' => ['integer', 'exists:class_groups,id'],
            'activity' => ['required', 'string'],
            'outcome' => ['nullable', 'string'],
            'obstacles' => ['nullable', 'string'],
            'participant_count_actual' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'notes' => ['nullable', 'string'],
            'submit_action' => ['nullable', 'in:draft,sign'],
            'attachments' => ['nullable', 'array', 'max:' . CocurricularAttachment::MAX_FILES_PER_JOURNAL],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:' . CocurricularAttachment::MAX_FILE_SIZE_KB],
        ]);

        $result = $service->createJournalByTeacher($validated, $user);
        $journal = $result['journal'];

        $this->storeUploadedAttachments($journal, $request->file('attachments', []), $user);

        if (($validated['submit_action'] ?? 'draft') === 'sign') {
            $signoffService->sign($journal, $user, $request->ip());
            $redirect = redirect()
                ->route('cocurricular.journals.show', $journal)
                ->with('success', 'Formulir jurnal kokurikuler berhasil dibuat dan disahkan untuk divalidasi.');
        } else {
            $redirect = redirect()
                ->route('cocurricular.journals.show', $journal)
                ->with('success', 'Formulir jurnal kokurikuler berhasil disimpan sebagai draf.');
        }

        if ($result['warnings'] !== []) {
            $redirect->with('warning', implode(' ', $result['warnings']));
        }

        return $redirect;
    }

    public function showJournal(Request $request, CocurricularJournal $journal): View
    {
        $user = $request->user();
        $journal->load([
            'session',
            'activityMaster',
            'semester.academicYear',
            'classGroups.program',
            'teacher',
            'validator',
            'signoffLogs.user',
            'correctionRequests.requester',
            'attachments.uploader',
        ]);

        $isMonitor = $user->hasAnyRole(RoleSyncService::MONITOR_ROLES);
        $isTeacher = $this->userIsActiveTeacher($user);
        $isOwner = $user->teacher && (int) $journal->teacher_id === (int) $user->teacher->id;

        if (! $isMonitor && ! $isOwner) {
            abort(403, 'Anda tidak memiliki akses untuk melihat jurnal kokurikuler ini.');
        }

        $canEdit = $isTeacher && $isOwner && $journal->isEditable();
        $canRequestCorrection = $isTeacher
            && $isOwner
            && in_array($journal->status, [CocurricularJournal::STATUS_SIGNED, CocurricularJournal::STATUS_VALIDATED], true);

        $classGroups = $canEdit
            ? ClassGroup::query()
                ->where('active', true)
                ->with(['program', 'academicYear'])
                ->orderByDesc('academic_year_id')
                ->orderBy('grade')
                ->orderBy('name')
                ->get()
            : collect();

        $homeroomClassIds = $canEdit && $user->teacher
            ? $classGroups->where('homeroom_teacher_id', $user->teacher->id)->pluck('id')->values()->all()
            : [];

        return view('cocurricular.journal', [
            'journal' => $journal,
            'canEdit' => $canEdit,
            'canValidate' => $isMonitor,
            'canRequestCorrection' => $canRequestCorrection,
            'isOwner' => $isOwner,
            'classGroups' => $classGroups,
            'homeroomClassIds' => $homeroomClassIds,
            'masterActivities' => $canEdit ? CocurricularActivity::query()->where('active', true)->orderBy('name')->get() : collect(),
            'modes' => CocurricularSession::MODES,
            'facilitatorRoles' => CocurricularJournal::FACILITATOR_ROLES,
        ]);
    }

    public function updateJournal(
        Request $request,
        CocurricularJournal $journal,
        CocurricularService $service
    ): RedirectResponse {
        $user = $request->user();
        $this->ensureTeacher($user);
        if ((int) $journal->teacher_id !== (int) $user->teacher->id) {
            abort(403, 'Anda hanya dapat mengubah jurnal kokurikuler milik Anda sendiri.');
        }

        if (empty($request->input('class_group_ids')) && $request->filled('fallback_class_group_id')) {
            $request->merge([
                'class_group_ids' => [(int) $request->input('fallback_class_group_id')],
            ]);
        }

        $validated = $request->validate([
            'cocurricular_activity_id' => ['nullable', 'exists:cocurricular_activities,id'],
            'facilitator_role' => ['required', 'in:wali_kelas,pendamping'],
            'title' => ['required', 'string', 'max:200'],
            'date' => ['required', 'date'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'mode' => ['required', 'in:dalam_sekolah,luar_sekolah'],
            'location' => ['nullable', 'string', 'max:200'],
            'class_group_ids' => ['required', 'array', 'min:1'],
            'class_group_ids.*' => ['integer', 'exists:class_groups,id'],
            'activity' => ['required', 'string'],
            'outcome' => ['nullable', 'string'],
            'obstacles' => ['nullable', 'string'],
            'participant_count_actual' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'notes' => ['nullable', 'string'],
        ]);

        $result = $service->updateJournalByTeacher($journal, $validated, $user);

        $redirect = back()->with('success', 'Perubahan draf jurnal kokurikuler berhasil disimpan.');
        if ($result['warnings'] !== []) {
            $redirect->with('warning', implode(' ', $result['warnings']));
        }

        return $redirect;
    }

    public function showSession(Request $request, CocurricularSession $session): View
    {
        $user = $request->user();
        $session->load([
            'semester.academicYear',
            'activityMaster',
            'classGroupEntries.classGroup.program',
            'facilitators.teacher',
            'journals.teacher',
            'journals.validator',
        ]);

        $isMonitor = $user->hasAnyRole(RoleSyncService::MONITOR_ROLES);
        $isParticipant = $user->teacher && (
            $session->facilitators->contains('teacher_id', $user->teacher->id)
            || $session->journals->contains('teacher_id', $user->teacher->id)
        );

        if (! $isMonitor && ! $isParticipant) {
            abort(403, 'Anda tidak terdaftar dalam kegiatan kokurikuler ini.');
        }

        return view('cocurricular.show', [
            'session' => $session,
            'isMonitor' => $isMonitor,
            'isTeacher' => $this->userIsActiveTeacher($user),
            'myJournal' => $user->teacher ? $session->journals->firstWhere('teacher_id', $user->teacher->id) : null,
        ]);
    }

    public function signJournal(
        Request $request,
        CocurricularJournal $journal,
        SignoffService $signoffService
    ): RedirectResponse {
        $user = $request->user();
        $this->ensureTeacher($user);
        if ((int) $journal->teacher_id !== (int) $user->teacher->id) {
            abort(403, 'Hanya guru pelaksana pemilik jurnal yang dapat mengesahkan jurnal kokurikuler ini.');
        }

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $signoffService->sign($journal, $user, $request->ip(), $validated['note'] ?? null);

        return back()->with('success', 'Jurnal kokurikuler telah disahkan dan menunggu validasi pimpinan.');
    }

    public function validateJournal(
        Request $request,
        CocurricularJournal $journal,
        SignoffService $signoffService
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', 'in:validate,return'],
            'validation_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $signoffService->validateDecision(
            $journal,
            $request->user(),
            $validated['decision'],
            $validated['validation_note'] ?? null,
            $request->ip()
        );

        $msg = $validated['decision'] === 'validate'
            ? 'Jurnal kokurikuler berhasil divalidasi dan dikunci.'
            : 'Jurnal kokurikuler dikembalikan kepada guru dengan catatan revisi.';

        return back()->with('success', $msg);
    }

    public function uploadAttachment(Request $request, CocurricularJournal $journal): RedirectResponse
    {
        $user = $request->user();
        $this->ensureTeacher($user);
        if ((int) $journal->teacher_id !== (int) $user->teacher->id) {
            abort(403, 'Anda hanya dapat mengunggah lampiran pada jurnal kokurikuler milik Anda sendiri.');
        }

        if (! $journal->isEditable()) {
            throw ValidationException::withMessages([
                'attachments' => 'Lampiran hanya dapat diubah saat jurnal berstatus Draf atau Dikembalikan.',
            ]);
        }

        $validated = $request->validate([
            'attachments' => ['required', 'array', 'min:1'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:' . CocurricularAttachment::MAX_FILE_SIZE_KB],
        ], [
            'attachments.required' => 'Pilih minimal satu berkas bukti kegiatan.',
            'attachments.*.mimes' => 'Format lampiran harus JPG, PNG, atau PDF.',
            'attachments.*.max' => 'Ukuran setiap lampiran maksimal 5 MB.',
        ]);

        $existingCount = $journal->attachments()->count();
        $incomingCount = count($request->file('attachments', []));
        if ($existingCount + $incomingCount > CocurricularAttachment::MAX_FILES_PER_JOURNAL) {
            throw ValidationException::withMessages([
                'attachments' => 'Maksimal ' . CocurricularAttachment::MAX_FILES_PER_JOURNAL . ' lampiran per jurnal kokurikuler.',
            ]);
        }

        $this->storeUploadedAttachments($journal, $request->file('attachments', []), $user);

        return back()->with('success', 'Lampiran bukti kegiatan berhasil diunggah.');
    }

    public function deleteAttachment(Request $request, CocurricularAttachment $attachment): RedirectResponse
    {
        $user = $request->user();
        $this->ensureTeacher($user);
        $journal = $attachment->journal;

        if (! $journal || (int) $journal->teacher_id !== (int) $user->teacher->id) {
            abort(403, 'Anda tidak berhak menghapus lampiran ini.');
        }

        if (! $journal->isEditable()) {
            throw ValidationException::withMessages([
                'attachments' => 'Lampiran tidak dapat dihapus karena jurnal sudah disahkan/divalidasi.',
            ]);
        }

        Storage::disk($attachment->disk)->delete($attachment->path);
        $attachment->delete();

        return back()->with('success', 'Lampiran berhasil dihapus.');
    }

    public function downloadAttachment(Request $request, CocurricularAttachment $attachment): StreamedResponse
    {
        $user = $request->user();
        $journal = $attachment->journal;
        $isMonitor = $user->hasAnyRole(RoleSyncService::MONITOR_ROLES);
        $isOwner = $user->teacher && $journal && (int) $journal->teacher_id === (int) $user->teacher->id;

        if (! $isMonitor && ! $isOwner) {
            abort(403, 'Anda tidak memiliki akses untuk mengunduh lampiran ini.');
        }

        if (! Storage::disk($attachment->disk)->exists($attachment->path)) {
            abort(404, 'Berkas lampiran tidak ditemukan di penyimpanan.');
        }

        if ($request->boolean('inline') && (str_starts_with((string) $attachment->mime_type, 'image/') || $attachment->mime_type === 'application/pdf')) {
            return Storage::disk($attachment->disk)->response($attachment->path, $attachment->original_name, [
                'Content-Type' => $attachment->mime_type,
                'Cache-Control' => 'private, max-age=300',
            ]);
        }

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    private function storeUploadedAttachments(CocurricularJournal $journal, array $files, $user): void
    {
        foreach ($files as $file) {
            $path = $file->store("private/cocurricular/{$journal->id}", 'local');
            $journal->attachments()->create([
                'uploaded_by' => $user->id,
                'disk' => 'local',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                'size_bytes' => (int) $file->getSize(),
            ]);
        }
    }

    private function userIsActiveTeacher($user): bool
    {
        return $user->hasRole(RoleSyncService::ROLE_GURU)
            && $user->teacher !== null
            && $user->teacher->active;
    }

    private function ensureTeacher($user): void
    {
        if (! $this->userIsActiveTeacher($user)) {
            abort(403, 'Hanya guru wali kelas atau pendamping/fasilitator yang dapat membuat atau mengubah jurnal kokurikuler.');
        }
    }
}
