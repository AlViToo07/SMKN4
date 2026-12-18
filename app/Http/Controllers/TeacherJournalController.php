<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\CocurricularJournal;
use App\Models\CocurricularSession;
use App\Models\Holiday;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherJournal;
use App\Services\RoleSyncService;
use App\Services\SignoffService;
use App\Services\TeacherJournalService;
use App\Support\SessionStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        $canMonitorAll = $user->hasAnyRole(RoleSyncService::MONITOR_ROLES);
        $isTeacher = $this->userIsActiveTeacher($user);
        $scope = $request->query('scope', $canMonitorAll ? 'all' : 'mine');

        $schedules = collect();
        $replacedSchedules = collect();
        if ($semester && $isEffectiveDay) {
            $holidayDates = [$date->toDateString()]; // if effective day, no holiday on this date
            $query = Schedule::query()
                ->where('semester_id', $semester->id)
                ->where('day_of_week', $date->dayOfWeekIso)
                ->where('active', true)
                ->with(['classGroup', 'subject', 'teacher', 'semester', 'replacedBySchedules.semester'])
                ->orderBy('period_start');

            if ($scope === 'mine' && $user->teacher) {
                $query->where('teacher_id', $user->teacher->id);
            } elseif (! $canMonitorAll && $user->teacher) {
                $query->where(function ($q) use ($user): void {
                    $q->where('teacher_id', $user->teacher->id)
                        ->orWhereNull('teacher_id');
                });
            }

            $rawSchedules = $query->get();
            $schedules = $rawSchedules->filter(fn (Schedule $s) => $s->occursOn($date, []))->values();
            $replacedSchedules = $rawSchedules
                ->filter(fn (Schedule $s) => ! $s->isPerwalian() && $s->replacingPerwalianOn($date, []) !== null)
                ->values();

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
            'replacedSchedules' => $replacedSchedules,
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

        $holidayDates = $semester
            ? Holiday::query()->where('semester_id', $semester->id)->pluck('date')->map(fn ($d) => $d->toDateString())->all()
            : [];

        $mySchedules = $semester
            ? Schedule::query()
                ->where('semester_id', $semester->id)
                ->where('active', true)
                ->where(function ($q) use ($user): void {
                    $q->where('teacher_id', $user->teacher->id)
                        ->orWhereNull('teacher_id');
                })
                ->with(['classGroup', 'subject', 'semester', 'replacedBySchedules.semester'])
                ->orderBy('day_of_week')
                ->orderBy('period_start')
                ->get()
                ->filter(fn (Schedule $s) => $s->occursOn($date, $holidayDates))
                ->values()
            : collect();

        $classGroups = ClassGroup::query()
            ->when($currentYear, fn ($q) => $q->where('academic_year_id', $currentYear->id))
            ->where('active', true)
            ->with('program')
            ->orderBy('grade')
            ->orderBy('name')
            ->get();

        $subjects = Subject::query()
            ->where('active', true)
            ->with('program')
            ->orderBy('grade')
            ->orderBy('name')
            ->get();

        $cocurricularSessions = $semester
            ? CocurricularSession::query()
                ->where('semester_id', $semester->id)
                ->where('status', '!=', CocurricularSession::STATUS_CANCELLED)
                ->with('classGroupEntries:id,session_id,class_group_id')
                ->orderBy('date')
                ->orderBy('starts_at')
                ->get()
            : collect();

        return view('journals.create', [
            'date' => $date,
            'mySchedules' => $mySchedules,
            'classGroups' => $classGroups,
            'subjects' => $subjects,
            'cocurricularSessions' => $cocurricularSessions,
            'currentTeacher' => $user->teacher,
            'sessionStatuses' => SessionStatus::labels(),
            'absenceReasons' => SessionStatus::absenceReasons(),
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
            'session_status' => ['required', 'in:' . implode(',', SessionStatus::keys())],
            'cocurricular_session_id' => ['nullable', 'exists:cocurricular_sessions,id'],
            'absence_reason' => ['nullable', 'in:' . implode(',', array_keys(SessionStatus::absenceReasons()))],
            'room' => ['nullable', 'string', 'max:100'],
            'topic' => ['nullable', 'string', 'max:255'],
            'objective' => ['nullable', 'string'],
            'activity' => ['nullable', 'string'],
            'method' => ['nullable', 'string', 'max:150'],
            'resources' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'submit_action' => ['nullable', 'in:draft,sign'],
        ]);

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
        $journal->load(['schedule', 'classGroup', 'subject', 'teacher', 'validator', 'cocurricularSession', 'signoffLogs.user', 'correctionRequests.requester']);

        $canEdit = $this->canEditJournal($user, $journal) && $journal->isEditable();
        $canValidate = $user->hasAnyRole(RoleSyncService::MONITOR_ROLES);

        if (! $canEdit && ! $canValidate && $journal->teacher_id !== $user->teacher?->id) {
            abort(403, 'Anda tidak memiliki akses untuk melihat jurnal ini.');
        }

        $canRequestCorrection = $this->userIsActiveTeacher($user)
            && $journal->teacher_id === $user->teacher->id
            && in_array($journal->status, [TeacherJournal::STATUS_SIGNED, TeacherJournal::STATUS_VALIDATED], true);

        $cocurricularSessions = $this->matchingCocurricularSessions(
            $journal->date,
            (int) $journal->class_group_id,
            (string) $journal->starts_at,
            (string) $journal->ends_at,
            $journal->cocurricular_session_id
        );

        return view('journals.edit', [
            'schedule' => $journal->schedule,
            'date' => $journal->date,
            'journal' => $journal,
            'cocurricularSessions' => $cocurricularSessions,
            'sessionStatuses' => SessionStatus::labels(),
            'absenceReasons' => SessionStatus::absenceReasons(),
            'canEdit' => $canEdit,
            'canValidate' => $canValidate,
            'canRequestCorrection' => $canRequestCorrection,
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
            'session_status' => ['required', 'in:' . implode(',', SessionStatus::keys())],
            'cocurricular_session_id' => ['nullable', 'exists:cocurricular_sessions,id'],
            'absence_reason' => ['nullable', 'in:' . implode(',', array_keys(SessionStatus::absenceReasons()))],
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
            ->with(['teacher', 'validator', 'cocurricularSession', 'signoffLogs.user', 'correctionRequests.requester'])
            ->first();

        $isTeacher = $this->userIsActiveTeacher($user);
        $canValidate = $user->hasAnyRole(RoleSyncService::MONITOR_ROLES);

        if (! $journal && ! $isTeacher) {
            abort(403, 'Hanya guru yang dapat membuat jurnal pembelajaran baru. Admin hanya memantau dan memvalidasi.');
        }

        $canEdit = $isTeacher && (! $journal || ($journal->isEditable() && $this->canEditJournal($user, $journal)));

        $canRequestCorrection = $isTeacher
            && $journal !== null
            && $journal->teacher_id === $user->teacher->id
            && in_array($journal->status, [TeacherJournal::STATUS_SIGNED, TeacherJournal::STATUS_VALIDATED], true);

        $cocurricularSessions = $this->matchingCocurricularSessions(
            $date,
            (int) $schedule->class_group_id,
            (string) $schedule->starts_at,
            (string) $schedule->ends_at,
            $journal?->cocurricular_session_id
        );

        return view('journals.edit', [
            'schedule' => $schedule,
            'date' => $date,
            'journal' => $journal,
            'cocurricularSessions' => $cocurricularSessions,
            'sessionStatuses' => SessionStatus::labels(),
            'absenceReasons' => SessionStatus::absenceReasons(),
            'canEdit' => $canEdit,
            'canValidate' => $canValidate,
            'canRequestCorrection' => $canRequestCorrection,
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
            'session_status' => ['required', 'in:' . implode(',', SessionStatus::keys())],
            'cocurricular_session_id' => ['nullable', 'exists:cocurricular_sessions,id'],
            'absence_reason' => ['nullable', 'in:' . implode(',', array_keys(SessionStatus::absenceReasons()))],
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
        $docTypeFilter = $request->query('document_type', 'all');
        $fromFilter = trim((string) $request->query('from', ''));
        $toFilter = trim((string) $request->query('to', ''));
        $search = trim((string) $request->query('q', ''));

        $includeTeacher = in_array($docTypeFilter, ['all', 'pelajaran', 'perwalian'], true);
        $includeCocurricular = in_array($docTypeFilter, ['all', 'cocurricular_journal'], true);

        $teacherUnion = DB::table('teacher_journals as tj')
            ->leftJoin('teachers as t', 't.id', '=', 'tj.teacher_id')
            ->selectRaw("'teacher_journal' as doc_type, tj.id as doc_id, tj.date, tj.starts_at, tj.created_at")
            ->when(! $includeTeacher, fn ($q) => $q->whereRaw('1 = 0'))
            ->when($docTypeFilter === 'pelajaran', fn ($q) => $q->where('tj.kind', TeacherJournal::KIND_PELAJARAN))
            ->when($docTypeFilter === 'perwalian', fn ($q) => $q->where('tj.kind', TeacherJournal::KIND_PERWALIAN))
            ->when($statusFilter !== 'all', fn ($q) => $q->where('tj.status', $statusFilter))
            ->when($fromFilter !== '', fn ($q) => $q->whereDate('tj.date', '>=', $fromFilter))
            ->when($toFilter !== '', fn ($q) => $q->whereDate('tj.date', '<=', $toFilter))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('t.name', 'like', "%{$search}%")
                    ->orWhere('tj.topic', 'like', "%{$search}%");
            }));

        $cocurUnion = DB::table('cocurricular_journals as cj')
            ->leftJoin('teachers as t', 't.id', '=', 'cj.teacher_id')
            ->selectRaw("'cocurricular_journal' as doc_type, cj.id as doc_id, cj.date, cj.starts_at, cj.created_at")
            ->when(! $includeCocurricular, fn ($q) => $q->whereRaw('1 = 0'))
            ->when($statusFilter !== 'all', fn ($q) => $q->where('cj.status', $statusFilter))
            ->when($fromFilter !== '', fn ($q) => $q->whereDate('cj.date', '>=', $fromFilter))
            ->when($toFilter !== '', fn ($q) => $q->whereDate('cj.date', '<=', $toFilter))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('t.name', 'like', "%{$search}%")
                    ->orWhere('cj.title', 'like', "%{$search}%");
            }));

        $unionQuery = $teacherUnion->unionAll($cocurUnion);

        /** @var LengthAwarePaginator $paginator */
        $paginator = DB::query()
            ->fromSub($unionQuery, 'queue')
            ->orderByDesc('date')
            ->orderBy('starts_at')
            ->orderByDesc('doc_id')
            ->paginate(25)
            ->withQueryString();

        $pageItems = collect($paginator->items());
        $teacherIds = $pageItems->where('doc_type', 'teacher_journal')->pluck('doc_id')->all();
        $cocurIds = $pageItems->where('doc_type', 'cocurricular_journal')->pluck('doc_id')->all();

        $teacherMap = $teacherIds !== []
            ? TeacherJournal::query()
                ->whereIn('id', $teacherIds)
                ->with(['classGroup', 'subject', 'teacher', 'validator', 'schedule', 'cocurricularSession'])
                ->get()
                ->keyBy('id')
            : collect();

        $cocurMap = $cocurIds !== []
            ? CocurricularJournal::query()
                ->whereIn('id', $cocurIds)
                ->with(['teacher', 'validator', 'session'])
                ->get()
                ->keyBy('id')
            : collect();

        $hydrated = $pageItems
            ->map(fn ($row) => $row->doc_type === 'teacher_journal'
                ? $teacherMap->get((int) $row->doc_id)
                : $cocurMap->get((int) $row->doc_id))
            ->filter()
            ->values();

        $paginator->setCollection($hydrated);

        return view('journals.validation', [
            'journals' => $paginator,
            'statusFilter' => $statusFilter,
            'docTypeFilter' => $docTypeFilter,
            'fromFilter' => $fromFilter,
            'toFilter' => $toFilter,
            'search' => $search,
        ]);
    }

    /**
     * T102: Halaman Arsip Repository Jurnal Pembelajaran dengan filter multi-kriteria.
     */
    public function archive(Request $request): View
    {
        $user = $request->user();
        $canMonitorAll = $user->hasAnyRole(RoleSyncService::MONITOR_ROLES);
        $filters = $this->resolveArchiveFilters($request);

        $journals = $this->buildArchiveQuery($filters, $user, $canMonitorAll)
            ->with(['classGroup.program', 'subject', 'teacher', 'validator'])
            ->orderByDesc('date')
            ->orderBy('period_start')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('journals.archive', [
            'journals' => $journals,
            'filters' => $filters,
            'canMonitorAll' => $canMonitorAll,
            'semesters' => Semester::query()->with('academicYear')->orderByDesc('starts_on')->get(),
            'programs' => Program::query()->where('active', true)->orderBy('code')->get(),
            'classGroups' => ClassGroup::query()->where('active', true)->with('program')->orderBy('grade')->orderBy('name')->get(),
            'subjects' => Subject::query()->where('active', true)->orderBy('grade')->orderBy('name')->get(),
            'teachers' => $canMonitorAll ? Teacher::query()->where('active', true)->orderBy('name')->get() : collect(),
        ]);
    }

    /**
     * T103: Export Excel (.xlsx) hasil pencarian Arsip Repository Jurnal (khusus waka_kurikulum).
     */
    public function exportArchive(Request $request): StreamedResponse
    {
        $user = $request->user();
        if (! $user->hasRole(RoleSyncService::ROLE_WAKA_KURIKULUM)) {
            abort(403, 'Fitur export Excel arsip jurnal khusus untuk Waka Kurikulum.');
        }

        $filters = $this->resolveArchiveFilters($request);
        $journals = $this->buildArchiveQuery($filters, $user, true)
            ->with(['classGroup.program', 'subject', 'teacher', 'validator'])
            ->orderByDesc('date')
            ->orderBy('period_start')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Arsip Jurnal Pembelajaran');

        $sheet->setCellValue('A1', 'ARSIP REPOSITORY JURNAL PEMBELAJARAN SMKN 4 MALANG');
        $sheet->mergeCells('A1:L1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $sheet->setCellValue(
            'A2',
            sprintf('Dicetak oleh: %s | Dicetak pada: %s WIB | Jumlah data: %d', $user->name, now()->translatedFormat('d M Y H:i'), $journals->count())
        );
        $sheet->mergeCells('A2:L2');

        $sheet->fromArray([
            'No', 'Tanggal', 'Jam Ke', 'Waktu', 'Jenis', 'Rombel', 'Jurusan',
            'Mata Pelajaran', 'Guru Pelaksana', 'NIP', 'Status Sesi', 'Materi / Topik & Status Jurnal',
        ], null, 'A4');
        $sheet->getStyle('A4:L4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
        ]);

        $rowNum = 5;
        foreach ($journals as $idx => $j) {
            $statusLabel = strtoupper((string) $j->status);
            $topicSummary = trim(($j->topic ?: '—') . " [{$statusLabel}]");
            $sheet->fromArray([
                $idx + 1,
                $j->date?->format('Y-m-d'),
                "{$j->period_start}-{$j->period_end}",
                substr((string) $j->starts_at, 0, 5) . '-' . substr((string) $j->ends_at, 0, 5),
                $j->kind === TeacherJournal::KIND_PERWALIAN ? 'Perwalian' : 'Pelajaran',
                $j->classGroup?->name,
                $j->classGroup?->program?->code,
                $j->subject?->name,
                $j->teacher?->name ?? '—',
                (string) ($j->teacher?->employee_no ?? ''),
                SessionStatus::label($j->session_status),
                $topicSummary,
            ], null, "A{$rowNum}");
            $rowNum++;
        }

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'arsip-jurnal-' . now()->format('Y-m-d') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * T204: Waka Kurikulum menandai jadwal belum diisi sebagai Guru Berhalangan (darurat).
     */
    public function markAbsent(
        Request $request,
        TeacherJournalService $journalService,
        SignoffService $signoffService
    ): RedirectResponse {
        $validated = $request->validate([
            'schedule_id' => ['required', 'exists:schedules,id'],
            'date' => ['required', 'date'],
            'absence_reason' => ['required', 'in:' . implode(',', array_keys(SessionStatus::absenceReasons()))],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $schedule = Schedule::query()->findOrFail($validated['schedule_id']);
        $date = Carbon::parse($validated['date']);

        $journalService->markAbsentByWaka(
            $schedule,
            $date,
            $validated['absence_reason'],
            $validated['note'] ?? null,
            $request->user(),
            $signoffService,
            $request->ip()
        );

        return back()->with('success', 'Jadwal berhasil ditandai sebagai Guru Berhalangan.');
    }

    /**
     * @return array<string, string>
     */
    private function resolveArchiveFilters(Request $request): array
    {
        return [
            'semester_id' => trim((string) $request->query('semester_id', '')),
            'program_id' => trim((string) $request->query('program_id', '')),
            'class_group_id' => trim((string) $request->query('class_group_id', '')),
            'subject_id' => trim((string) $request->query('subject_id', '')),
            'teacher_id' => trim((string) $request->query('teacher_id', '')),
            'status' => trim((string) $request->query('status', '')),
            'kind' => trim((string) $request->query('kind', '')),
            'from' => trim((string) $request->query('from', '')),
            'to' => trim((string) $request->query('to', '')),
            'q' => trim((string) $request->query('q', '')),
        ];
    }

    private function buildArchiveQuery(array $filters, $user, bool $canMonitorAll): Builder
    {
        $semester = $filters['semester_id'] !== ''
            ? Semester::query()->find((int) $filters['semester_id'])
            : null;

        return TeacherJournal::query()
            ->when(! $canMonitorAll, fn ($q) => $q->where('teacher_id', $user->teacher?->id ?? 0))
            ->when($canMonitorAll && $filters['teacher_id'] !== '', fn ($q) => $q->where('teacher_id', (int) $filters['teacher_id']))
            ->when($semester !== null, fn ($q) => $q
                ->whereDate('date', '>=', $semester->starts_on->toDateString())
                ->whereDate('date', '<=', $semester->ends_on->toDateString()))
            ->when($filters['program_id'] !== '', fn ($q) => $q->whereHas('classGroup', fn ($cg) => $cg->where('program_id', (int) $filters['program_id'])))
            ->when($filters['class_group_id'] !== '', fn ($q) => $q->where('class_group_id', (int) $filters['class_group_id']))
            ->when($filters['subject_id'] !== '', fn ($q) => $q->where('subject_id', (int) $filters['subject_id']))
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['kind'] !== '' && in_array($filters['kind'], [TeacherJournal::KIND_PELAJARAN, TeacherJournal::KIND_PERWALIAN], true), fn ($q) => $q->where('kind', $filters['kind']))
            ->when($filters['from'] !== '', fn ($q) => $q->whereDate('date', '>=', $filters['from']))
            ->when($filters['to'] !== '', fn ($q) => $q->whereDate('date', '<=', $filters['to']))
            ->when($filters['q'] !== '', fn ($q) => $q->where(function ($sub) use ($filters): void {
                $sub->where('topic', 'like', "%{$filters['q']}%")
                    ->orWhere('activity', 'like', "%{$filters['q']}%");
            }));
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

        return $journal->teacher_id === null || $journal->teacher_id === $user->teacher->id;
    }

    private function matchingCocurricularSessions(
        Carbon $date,
        int $classGroupId,
        string $startsAt,
        string $endsAt,
        ?int $selectedId = null
    ) {
        $jStart = substr($startsAt, 0, 5);
        $jEnd = substr($endsAt, 0, 5);

        return CocurricularSession::query()
            ->where(function ($q) use ($date, $classGroupId, $selectedId): void {
                $q->where(function ($q2) use ($date, $classGroupId): void {
                    $q2->whereDate('date', $date->toDateString())
                        ->where('status', '!=', CocurricularSession::STATUS_CANCELLED)
                        ->whereHas('classGroupEntries', fn ($q3) => $q3->where('class_group_id', $classGroupId));
                });
                if ($selectedId) {
                    $q->orWhere('id', $selectedId);
                }
            })
            ->orderBy('starts_at')
            ->get()
            ->filter(function (CocurricularSession $sess) use ($jStart, $jEnd, $selectedId): bool {
                if ($selectedId && $sess->id === $selectedId) {
                    return true;
                }
                $sStart = substr((string) $sess->starts_at, 0, 5);
                $sEnd = substr((string) $sess->ends_at, 0, 5);

                return $sStart < $jEnd && $sEnd > $jStart;
            })
            ->values();
    }
}
