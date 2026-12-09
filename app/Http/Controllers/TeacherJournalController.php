<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherJournal;
use App\Services\RoleSyncService;
use App\Services\SignoffService;
use App\Services\TeacherJournalService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherJournalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $date = Carbon::parse($request->query('date', now()->toDateString()));
        $semester = Semester::query()
            ->where('starts_on', '<=', $date->toDateString())
            ->where('ends_on', '>=', $date->toDateString())
            ->first() ?? Semester::current();

        $holiday = $semester
            ? Holiday::query()->where('semester_id', $semester->id)->whereDate('date', $date->toDateString())->first()
            : null;

        $isEffectiveDay = $date->dayOfWeekIso <= 5 && $holiday === null;
        $canMonitorAll = $user->hasAnyRole([RoleSyncService::ROLE_ADMIN, RoleSyncService::ROLE_WAKA_KEPSEK]);
        $isTeacher = $this->userIsActiveTeacher($user);
        $scope = $request->query('scope', $canMonitorAll ? 'all' : 'mine');

        $schedules = collect();
        if ($semester && $isEffectiveDay) {
            $query = Schedule::query()
                ->where('semester_id', $semester->id)
                ->where('day_of_week', $date->dayOfWeekIso)
                ->where('active', true)
                ->with(['classGroup', 'subject', 'teacher'])
                ->orderBy('period_start');

            if ($scope === 'mine' && $user->teacher) {
                $query->where('teacher_id', $user->teacher->id);
            } elseif (! $canMonitorAll && $user->teacher) {
                $query->where(function ($q) use ($user): void {
                    $q->where('teacher_id', $user->teacher->id)
                        ->orWhereNull('teacher_id');
                });
            }

            $schedules = $query->get();
            $journalsBySchedule = TeacherJournal::query()
                ->whereIn('schedule_id', $schedules->pluck('id'))
                ->whereDate('date', $date->toDateString())
                ->with(['teacher', 'validator'])
                ->get()
                ->keyBy('schedule_id');

            $schedules->each(function (Schedule $s) use ($journalsBySchedule): void {
                $s->setRelation('todayJournal', $journalsBySchedule->get($s->id));
            });
        }

        // Jurnal baru/mandiri (tanpa schedule_id atau tambahan oleh guru) pada tanggal terpilih
        $standaloneJournalsQuery = TeacherJournal::query()
            ->whereDate('date', $date->toDateString())
            ->whereNull('schedule_id')
            ->with(['classGroup', 'subject', 'teacher', 'validator'])
            ->orderBy('period_start');

        if (! $canMonitorAll || $scope === 'mine') {
            $standaloneJournalsQuery->where('teacher_id', $user->teacher?->id ?? 0);
        }

        $standaloneJournals = $standaloneJournalsQuery->get();

        return view('journals.index', [
            'date' => $date,
            'semester' => $semester,
            'holiday' => $holiday,
            'isEffectiveDay' => $isEffectiveDay,
            'schedules' => $schedules,
            'standaloneJournals' => $standaloneJournals,
            'scope' => $scope,
            'canMonitorAll' => $canMonitorAll,
            'isTeacher' => $isTeacher,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $this->ensureTeacher($user);

        $date = Carbon::parse($request->query('date', now()->toDateString()));
        $currentYear = AcademicYear::current();
        $semester = Semester::query()
            ->where('starts_on', '<=', $date->toDateString())
            ->where('ends_on', '>=', $date->toDateString())
            ->first() ?? Semester::current();

        $mySchedules = $semester
            ? Schedule::query()
                ->where('semester_id', $semester->id)
                ->where('active', true)
                ->where(function ($q) use ($user): void {
                    $q->where('teacher_id', $user->teacher->id)
                        ->orWhereNull('teacher_id');
                })
                ->with(['classGroup', 'subject'])
                ->orderBy('day_of_week')
                ->orderBy('period_start')
                ->get()
            : collect();

        $classGroups = ClassGroup::query()
            ->when($currentYear, fn ($q) => $q->where('academic_year_id', $currentYear->id))
            ->where('active', true)
            ->orderBy('grade')
            ->orderBy('name')
            ->get();

        $subjects = Subject::query()
            ->where('active', true)
            ->with('program')
            ->orderBy('grade')
            ->orderBy('name')
            ->get();

        $teachers = Teacher::query()->where('active', true)->orderBy('name')->get();

        return view('journals.create', [
            'date' => $date,
            'mySchedules' => $mySchedules,
            'classGroups' => $classGroups,
            'subjects' => $subjects,
            'teachers' => $teachers,
            'sessionStatuses' => TeacherJournal::SESSION_STATUSES,
            'absenceReasons' => TeacherJournal::ABSENCE_REASONS,
        ]);
    }

    public function store(
        Request $request,
        TeacherJournalService $journalService,
        SignoffService $signoffService
    ): RedirectResponse {
        $user = $request->user();
        $this->ensureTeacher($user);

        $validated = $request->validate([
            'schedule_id' => ['nullable', 'exists:schedules,id'],
            'date' => ['required', 'date'],
            'class_group_id' => ['required_without:schedule_id', 'nullable', 'exists:class_groups,id'],
            'subject_id' => ['required_without:schedule_id', 'nullable', 'exists:subjects,id'],
            'period_start' => ['required_without:schedule_id', 'nullable', 'integer', 'min:1', 'max:15'],
            'period_end' => ['required_without:schedule_id', 'nullable', 'integer', 'min:1', 'max:15', 'gte:period_start'],
            'starts_at' => ['required_without:schedule_id', 'nullable', 'date_format:H:i'],
            'ends_at' => ['required_without:schedule_id', 'nullable', 'date_format:H:i', 'after:starts_at'],
            'session_status' => ['required', 'in:held,teacher_absent,replaced'],
            'absence_reason' => ['nullable', 'in:izin,sakit,dinas,tanpa_keterangan'],
            'teacher_id' => ['nullable', 'exists:teachers,id'],
            'room' => ['nullable', 'string', 'max:100'],
            'topic' => ['nullable', 'string', 'max:255'],
            'objective' => ['nullable', 'string'],
            'activity' => ['nullable', 'string'],
            'method' => ['nullable', 'string', 'max:150'],
            'resources' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'submit_action' => ['nullable', 'in:draft,sign'],
        ]);

        if (empty($validated['teacher_id']) && ($validated['session_status'] !== TeacherJournal::SESSION_TEACHER_ABSENT)) {
            $validated['teacher_id'] = $user->teacher->id;
        }

        $journal = $journalService->createNew($validated, $user);

        if (($validated['submit_action'] ?? 'draft') === 'sign') {
            $signoffService->signTeacherJournal($journal, $user, $request->ip());

            return redirect()
                ->route('journals.show', $journal)
                ->with('success', 'Jurnal baru berhasil dibuat dan langsung disahkan untuk divalidasi.');
        }

        return redirect()
            ->route('journals.show', $journal)
            ->with('success', 'Jurnal pembelajaran baru berhasil disimpan sebagai draf.');
    }

    public function show(Request $request, TeacherJournal $journal): View
    {
        $user = $request->user();
        $journal->load(['schedule', 'classGroup', 'subject', 'teacher', 'validator', 'signoffLogs.user', 'correctionRequests.requester']);

        $canEdit = $this->canEditJournal($user, $journal) && $journal->isEditable();
        $canValidate = $user->hasAnyRole([RoleSyncService::ROLE_ADMIN, RoleSyncService::ROLE_WAKA_KEPSEK]);

        if (! $canEdit && ! $canValidate && $journal->teacher_id !== $user->teacher?->id) {
            abort(403, 'Anda tidak memiliki akses untuk melihat jurnal ini.');
        }

        return view('journals.edit', [
            'schedule' => $journal->schedule,
            'date' => $journal->date,
            'journal' => $journal,
            'teachers' => Teacher::query()->where('active', true)->orderBy('name')->get(),
            'sessionStatuses' => TeacherJournal::SESSION_STATUSES,
            'absenceReasons' => TeacherJournal::ABSENCE_REASONS,
            'canEdit' => $canEdit,
            'canValidate' => $canValidate,
        ]);
    }

    public function update(
        Request $request,
        TeacherJournal $journal,
        TeacherJournalService $journalService
    ): RedirectResponse {
        $user = $request->user();
        if (! $this->canEditJournal($user, $journal)) {
            abort(403, 'Hanya guru yang dapat membuat atau mengubah isi jurnal pembelajaran. Admin hanya memantau dan memvalidasi.');
        }

        $validated = $request->validate([
            'session_status' => ['required', 'in:held,teacher_absent,replaced'],
            'absence_reason' => ['nullable', 'in:izin,sakit,dinas,tanpa_keterangan'],
            'teacher_id' => ['nullable', 'exists:teachers,id'],
            'room' => ['nullable', 'string', 'max:100'],
            'topic' => ['nullable', 'string', 'max:255'],
            'objective' => ['nullable', 'string'],
            'activity' => ['nullable', 'string'],
            'method' => ['nullable', 'string', 'max:150'],
            'resources' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $journalService->updateJournal($journal, $validated, $user);

        return redirect()
            ->route('journals.show', $journal)
            ->with('success', 'Perubahan draf jurnal berhasil disimpan.');
    }

    public function edit(Request $request, Schedule $schedule): View
    {
        $user = $request->user();
        $date = Carbon::parse($request->query('date', now()->toDateString()));
        $schedule->load(['semester', 'classGroup', 'subject', 'teacher']);

        $journal = TeacherJournal::query()
            ->where('schedule_id', $schedule->id)
            ->whereDate('date', $date->toDateString())
            ->with(['teacher', 'validator', 'signoffLogs.user', 'correctionRequests.requester'])
            ->first();

        $isTeacher = $this->userIsActiveTeacher($user);
        $canValidate = $user->hasAnyRole([RoleSyncService::ROLE_ADMIN, RoleSyncService::ROLE_WAKA_KEPSEK]);

        if (! $journal && ! $isTeacher) {
            abort(403, 'Hanya guru yang dapat membuat jurnal pembelajaran baru. Admin hanya memantau dan memvalidasi.');
        }

        $canEdit = $isTeacher && (! $journal || ($journal->isEditable() && $this->canEditJournal($user, $journal)));

        return view('journals.edit', [
            'schedule' => $schedule,
            'date' => $date,
            'journal' => $journal,
            'teachers' => Teacher::query()->where('active', true)->orderBy('name')->get(),
            'sessionStatuses' => TeacherJournal::SESSION_STATUSES,
            'absenceReasons' => TeacherJournal::ABSENCE_REASONS,
            'canEdit' => $canEdit,
            'canValidate' => $canValidate,
        ]);
    }

    public function save(
        Request $request,
        Schedule $schedule,
        TeacherJournalService $journalService
    ): RedirectResponse {
        $user = $request->user();
        $this->ensureTeacher($user);

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'session_status' => ['required', 'in:held,teacher_absent,replaced'],
            'absence_reason' => ['nullable', 'in:izin,sakit,dinas,tanpa_keterangan'],
            'teacher_id' => ['nullable', 'exists:teachers,id'],
            'room' => ['nullable', 'string', 'max:100'],
            'topic' => ['nullable', 'string', 'max:255'],
            'objective' => ['nullable', 'string'],
            'activity' => ['nullable', 'string'],
            'method' => ['nullable', 'string', 'max:150'],
            'resources' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $date = Carbon::parse($validated['date']);
        $journal = $journalService->saveForSchedule($schedule, $date, $validated, $user);

        return redirect()
            ->route('journals.show', $journal)
            ->with('success', 'Draf jurnal berhasil disimpan.');
    }

    public function sign(
        Request $request,
        TeacherJournal $journal,
        SignoffService $signoffService
    ): RedirectResponse {
        $user = $request->user();
        if (! $this->canEditJournal($user, $journal)) {
            abort(403, 'Hanya guru yang dapat mengesahkan jurnal pembelajaran. Admin hanya memantau dan memvalidasi.');
        }

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
            'on_behalf' => ['nullable', 'boolean'],
        ]);

        $onBehalf = (bool) ($validated['on_behalf'] ?? false);
        if (! $onBehalf && $journal->teacher_id && $user->teacher?->id !== $journal->teacher_id) {
            $onBehalf = true;
        }

        $signoffService->signTeacherJournal(
            $journal,
            $user,
            $request->ip(),
            $validated['note'] ?? null,
            $onBehalf
        );

        return back()->with('success', 'Jurnal pembelajaran telah disahkan dan menunggu validasi.');
    }

    public function validationQueue(Request $request): View
    {
        $statusFilter = $request->query('status', TeacherJournal::STATUS_SIGNED);

        $journals = TeacherJournal::query()
            ->when($statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->with(['classGroup', 'subject', 'teacher', 'validator', 'schedule'])
            ->orderByDesc('date')
            ->orderBy('period_start')
            ->paginate(25)
            ->withQueryString();

        return view('journals.validation', [
            'journals' => $journals,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function validateDecision(
        Request $request,
        TeacherJournal $journal,
        SignoffService $signoffService
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', 'in:validate,return'],
            'validation_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $signoffService->validateTeacherJournal(
            $journal,
            $request->user(),
            $validated['decision'],
            $validated['validation_note'] ?? null,
            $request->ip()
        );

        $msg = $validated['decision'] === 'validate'
            ? 'Jurnal berhasil divalidasi dan dikunci.'
            : 'Jurnal dikembalikan ke guru dengan catatan revisi.';

        return back()->with('success', $msg);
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
            abort(403, 'Hanya guru yang dapat membuat atau mengubah jurnal pembelajaran. Admin hanya memantau dan memvalidasi.');
        }
    }

    private function canEditJournal($user, TeacherJournal $journal): bool
    {
        if (! $this->userIsActiveTeacher($user)) {
            return false;
        }

        $teacherId = $user->teacher->id;

        if ($journal->teacher_id === null || $journal->teacher_id === $teacherId) {
            return true;
        }

        return $journal->schedule?->teacher_id === $teacherId;
    }
}
