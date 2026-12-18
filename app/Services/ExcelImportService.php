<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\ImportBatch;
use App\Models\ImportBatchRow;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class ExcelImportService
{
    public function __construct(
        private readonly ScheduleConflictService $conflictService,
        private readonly RoleSyncService $roleSyncService,
    ) {
    }

    /**
     * @return array<string, array{label:string, columns:array<int, string>, example:array<int, string>}>
     */
    public static function typeDefinitions(): array
    {
        return [
            'programs' => [
                'label' => 'Program Keahlian',
                'columns' => ['code', 'name', 'active'],
                'example' => ['TM', 'Teknik Mesin', '1'],
            ],
            'teachers' => [
                'label' => 'Data Guru',
                'columns' => ['employee_no', 'name', 'email', 'phone', 'active'],
                'example' => ['198501012010011001', 'Budi Santoso, S.Pd', 'budi@smkn4.sch.id', '08123456789', '1'],
            ],
            'class_groups' => [
                'label' => 'Rombongan Belajar',
                'columns' => ['academic_year', 'program_code', 'name', 'grade', 'active', 'homeroom_employee_no'],
                'example' => ['2026/2027', 'TM', 'X TM 1', '10', '1', '198501012010011001'],
            ],
            'subjects' => [
                'label' => 'Mata Pelajaran',
                'columns' => ['name', 'program_code', 'group_type', 'grade', 'active'],
                'example' => ['Gambar Teknik Mesin', 'TM', 'kejuruan', '10', '1'],
            ],
            'schedules' => [
                'label' => 'Jadwal Blok',
                'columns' => [
                    'academic_year',
                    'semester_name',
                    'class_group_name',
                    'subject_name',
                    'program_code',
                    'teacher_employee_no',
                    'day_of_week',
                    'period_start',
                    'period_end',
                    'starts_at',
                    'ends_at',
                    'room',
                    'active',
                    'kind',
                    'recurrence_weeks',
                    'anchor_date',
                    'replaces_key',
                ],
                'example' => [
                    '2026/2027',
                    'Ganjil',
                    'X TM 1',
                    'Gambar Teknik Mesin',
                    'TM',
                    '198501012010011001',
                    '1',
                    '1',
                    '3',
                    '07:00',
                    '09:15',
                    'Bengkel TM 1',
                    '1',
                    'pelajaran',
                    '1',
                    '',
                    '',
                ],
            ],
        ];
    }

    public function generateTemplateSpreadsheet(string $type): Spreadsheet
    {
        $definitions = self::typeDefinitions();
        if (! isset($definitions[$type])) {
            throw ValidationException::withMessages(['type' => 'Tipe import tidak valid.']);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($type);

        $columns = $definitions[$type]['columns'];
        $example = $definitions[$type]['example'];

        foreach ($columns as $idx => $col) {
            $cellCoord = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1) . '1';
            $sheet->setCellValue($cellCoord, $col);
        }

        foreach ($example as $idx => $val) {
            $cellCoord = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1) . '2';
            $sheet->setCellValue($cellCoord, $val);
        }

        return $spreadsheet;
    }

    public function createPreviewBatch(UploadedFile $file, string $type, User $user): ImportBatch
    {
        if (! in_array($type, ImportBatch::TYPES, true)) {
            throw ValidationException::withMessages(['type' => 'Tipe import tidak dikenali.']);
        }

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'file' => 'Gagal membaca file Excel/CSV: ' . $e->getMessage(),
            ]);
        }

        $rawRows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        if (count($rawRows) < 2) {
            throw ValidationException::withMessages([
                'file' => 'File tidak memiliki baris data (minimal header dan 1 baris data).',
            ]);
        }

        $headers = array_map(
            fn ($h) => strtolower(trim(str_replace([' ', '-'], '_', (string) $h))),
            $rawRows[0]
        );

        $requiredHeaders = $this->requiredHeadersFor($type);
        $missingHeaders = array_diff($requiredHeaders, $headers);
        if ($missingHeaders !== []) {
            throw ValidationException::withMessages([
                'file' => 'Kolom wajib tidak ditemukan pada header: ' . implode(', ', $missingHeaders),
            ]);
        }

        return DB::transaction(function () use ($file, $type, $user, $rawRows, $headers): ImportBatch {
            $batch = ImportBatch::query()->create([
                'user_id' => $user->id,
                'type' => $type,
                'file_name' => $file->getClientOriginalName(),
                'status' => ImportBatch::STATUS_PREVIEW,
                'total_rows' => 0,
                'valid_rows' => 0,
                'error_rows' => 0,
            ]);

            $seenKeys = [];
            $stagedSchedules = [];
            $lookup = $this->buildValidationLookup($type);
            $totalRows = 0;
            $validRows = 0;
            $errorRows = 0;
            $rowsToInsert = [];
            $nowTs = now();

            foreach (array_slice($rawRows, 1) as $index => $rowValues) {
                $rowNo = $index + 2;
                $assoc = [];
                $allEmpty = true;

                foreach ($headers as $colIndex => $header) {
                    if ($header === '') {
                        continue;
                    }
                    $val = $rowValues[$colIndex] ?? null;
                    if (is_string($val)) {
                        $val = trim($val);
                    }
                    if ($val !== null && $val !== '') {
                        $allEmpty = false;
                    }
                    $assoc[$header] = $val;
                }

                if ($allEmpty) {
                    continue;
                }

                $totalRows++;
                $validation = $this->validateRow($type, $assoc, $seenKeys, $stagedSchedules, $lookup);

                if ($validation['error'] === null) {
                    $validRows++;
                    $status = ImportBatchRow::STATUS_VALID;
                } else {
                    $errorRows++;
                    $status = ImportBatchRow::STATUS_ERROR;
                }

                $rowsToInsert[] = [
                    'import_batch_id' => $batch->id,
                    'row_no' => $rowNo,
                    'payload' => json_encode($validation['normalized'], JSON_UNESCAPED_UNICODE),
                    'status' => $status,
                    'error_message' => $validation['error'],
                    'created_at' => $nowTs,
                    'updated_at' => $nowTs,
                ];
            }

            foreach (array_chunk($rowsToInsert, 200) as $chunk) {
                ImportBatchRow::query()->insert($chunk);
            }

            $batch->update([
                'total_rows' => $totalRows,
                'valid_rows' => $validRows,
                'error_rows' => $errorRows,
            ]);

            return $batch->fresh('rows');
        });
    }

    public function confirmBatch(ImportBatch $batch, User $actor): ImportBatch
    {
        if ($batch->status !== ImportBatch::STATUS_PREVIEW) {
            throw ValidationException::withMessages([
                'status' => 'Batch import ini tidak berada dalam status preview.',
            ]);
        }

        if ($batch->valid_rows === 0) {
            throw ValidationException::withMessages([
                'rows' => 'Tidak ada baris valid untuk diproses.',
            ]);
        }

        try {
            DB::transaction(function () use ($batch, $actor): void {
                $validRows = $batch->rows()
                    ->where('status', ImportBatchRow::STATUS_VALID)
                    ->orderBy('row_no')
                    ->get();

                $syncUsers = false;

                foreach ($validRows as $row) {
                    $payload = $row->payload;
                    match ($batch->type) {
                        'programs' => $this->upsertProgram($payload),
                        'teachers' => $this->upsertTeacher($payload),
                        'class_groups' => $this->upsertClassGroup($payload),
                        'subjects' => $this->upsertSubject($payload),
                        'schedules' => $this->upsertSchedule($payload),
                        default => throw new \RuntimeException("Tipe import tidak didukung: {$batch->type}"),
                    };

                    if (in_array($batch->type, ['teachers', 'class_groups'], true)) {
                        $syncUsers = true;
                    }
                }

                if ($syncUsers) {
                    foreach (Teacher::whereNotNull('user_id')->with('user')->get() as $teacher) {
                        $this->roleSyncService->syncUserAutoRoles($teacher->user);
                    }
                }

                $batch->update([
                    'status' => ImportBatch::STATUS_CONFIRMED,
                    'confirmed_at' => now(),
                ]);

                activity()
                    ->causedBy($actor)
                    ->performedOn($batch)
                    ->withProperties(['type' => $batch->type, 'valid_rows' => $batch->valid_rows])
                    ->log('Mengonfirmasi import Excel ke data master');
            });
        } catch (\Throwable $e) {
            $batch->update(['status' => ImportBatch::STATUS_FAILED]);
            throw $e;
        }

        return $batch->fresh('rows');
    }

    public function cancelBatch(ImportBatch $batch): ImportBatch
    {
        if ($batch->status !== ImportBatch::STATUS_PREVIEW) {
            throw ValidationException::withMessages([
                'status' => 'Hanya batch berstatus preview yang dapat dibatalkan.',
            ]);
        }

        $batch->update(['status' => ImportBatch::STATUS_CANCELLED]);

        return $batch->fresh();
    }

    /**
     * @return array<int, string>
     */
    private function requiredHeadersFor(string $type): array
    {
        return match ($type) {
            'programs' => ['code', 'name'],
            'teachers' => ['employee_no', 'name'],
            'class_groups' => ['academic_year', 'program_code', 'name', 'grade'],
            'subjects' => ['name', 'group_type', 'grade'],
            'schedules' => ['class_group_name', 'subject_name', 'day_of_week', 'period_start', 'period_end', 'starts_at', 'ends_at'],
            default => [],
        };
    }

    /**
     * Preload kamus referensi sekali di awal batch agar validasi ratusan baris bebas N+1 query.
     *
     * @return array<string, mixed>
     */
    private function buildValidationLookup(string $type): array
    {
        if (! in_array($type, ['class_groups', 'subjects', 'schedules'], true)) {
            return [];
        }

        $programs = Program::query()->get()->keyBy(fn (Program $p) => strtoupper($p->code));
        $teachersByEmp = Teacher::query()->get()->keyBy('employee_no');
        $academicYears = AcademicYear::query()->get()->keyBy('name');

        $lookup = [
            'programs' => $programs,
            'teachers' => $teachersByEmp,
            'academic_years' => $academicYears,
        ];

        if ($type === 'schedules') {
            $lookup['semesters'] = Semester::query()->with('academicYear')->get();
            $lookup['current_year'] = $academicYears->firstWhere('is_current', true);
            $lookup['current_semester'] = $lookup['semesters']->firstWhere('is_current', true);
            $lookup['class_groups'] = ClassGroup::query()
                ->get()
                ->keyBy(fn (ClassGroup $cg) => $cg->academic_year_id . '|' . $cg->name);
            $lookup['subjects'] = Subject::query()
                ->get()
                ->groupBy(fn (Subject $s) => $s->name . '|' . $s->grade);
        }

        return $lookup;
    }

    /**
     * @param  array<string, mixed>  $assoc
     * @param  array<string, bool>  $seenKeys
     * @param  array<int, array<string, mixed>>  $stagedSchedules
     * @param  array<string, mixed>  $lookup
     * @return array{normalized: array<string, mixed>, error: ?string}
     */
    private function validateRow(string $type, array $assoc, array &$seenKeys, array &$stagedSchedules, array $lookup = []): array
    {
        $errors = [];
        $normalized = $assoc;

        switch ($type) {
            case 'programs':
                $code = strtoupper(trim((string) ($assoc['code'] ?? '')));
                $name = trim((string) ($assoc['name'] ?? ''));
                $active = $this->parseBool($assoc['active'] ?? true);
                if ($code === '') {
                    $errors[] = 'Kode program wajib diisi.';
                }
                if ($name === '') {
                    $errors[] = 'Nama program wajib diisi.';
                }
                if ($code !== '' && isset($seenKeys["program:{$code}"])) {
                    $errors[] = "Duplikasi kode program '{$code}' di dalam file.";
                }
                $seenKeys["program:{$code}"] = true;
                $normalized = compact('code', 'name', 'active');
                break;

            case 'teachers':
                $employeeNo = trim((string) ($assoc['employee_no'] ?? ''));
                $name = trim((string) ($assoc['name'] ?? ''));
                $email = $this->nullIfEmpty($assoc['email'] ?? null);
                $phone = $this->nullIfEmpty($assoc['phone'] ?? null);
                $active = $this->parseBool($assoc['active'] ?? true);

                if ($employeeNo === '') {
                    $errors[] = 'NIP/NUPTK (employee_no) wajib diisi.';
                }
                if ($name === '') {
                    $errors[] = 'Nama guru wajib diisi.';
                }
                if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Format email tidak valid: {$email}.";
                }
                if ($employeeNo !== '' && isset($seenKeys["teacher:{$employeeNo}"])) {
                    $errors[] = "Duplikasi employee_no '{$employeeNo}' di dalam file.";
                }
                $seenKeys["teacher:{$employeeNo}"] = true;
                $normalized = [
                    'employee_no' => $employeeNo,
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'active' => $active,
                ];
                break;

            case 'class_groups':
                $academicYearName = trim((string) ($assoc['academic_year'] ?? ''));
                $programCode = strtoupper(trim((string) ($assoc['program_code'] ?? '')));
                $name = trim((string) ($assoc['name'] ?? ''));
                $grade = (int) ($assoc['grade'] ?? 0);
                $active = $this->parseBool($assoc['active'] ?? true);
                $hasHomeroomCol = array_key_exists('homeroom_employee_no', $assoc);
                $homeroomEmployeeNo = $this->nullIfEmpty($assoc['homeroom_employee_no'] ?? null);

                $academicYear = isset($lookup['academic_years'])
                    ? $lookup['academic_years']->get($academicYearName)
                    : AcademicYear::where('name', $academicYearName)->first();
                if (! $academicYear) {
                    $errors[] = "Tahun ajaran '{$academicYearName}' tidak ditemukan.";
                }
                $program = isset($lookup['programs'])
                    ? $lookup['programs']->get($programCode)
                    : Program::where('code', $programCode)->first();
                if (! $program) {
                    $errors[] = "Program '{$programCode}' tidak ditemukan.";
                }
                if ($name === '') {
                    $errors[] = 'Nama rombel wajib diisi.';
                }
                if (! in_array($grade, [10, 11, 12], true)) {
                    $errors[] = 'Tingkat (grade) harus 10, 11, atau 12.';
                }

                $homeroomTeacher = null;
                if ($homeroomEmployeeNo !== null) {
                    $foundTeacher = isset($lookup['teachers'])
                        ? $lookup['teachers']->get($homeroomEmployeeNo)
                        : Teacher::where('employee_no', $homeroomEmployeeNo)->first();
                    $homeroomTeacher = ($foundTeacher && $foundTeacher->active) ? $foundTeacher : null;
                    if (! $homeroomTeacher) {
                        $errors[] = "Guru wali dengan employee_no '{$homeroomEmployeeNo}' tidak ditemukan atau tidak aktif.";
                    }
                }

                $dupKey = "cg:{$academicYearName}:{$name}";
                if ($name !== '' && isset($seenKeys[$dupKey])) {
                    $errors[] = "Duplikasi rombel '{$name}' pada tahun ajaran '{$academicYearName}' di file.";
                }
                $seenKeys[$dupKey] = true;

                $normalized = [
                    'academic_year' => $academicYearName,
                    'academic_year_id' => $academicYear?->id,
                    'program_code' => $programCode,
                    'program_id' => $program?->id,
                    'name' => $name,
                    'grade' => $grade,
                    'active' => $active,
                    'has_homeroom_column' => $hasHomeroomCol,
                    'homeroom_employee_no' => $homeroomEmployeeNo,
                    'homeroom_teacher_id' => $homeroomTeacher?->id,
                ];
                break;

            case 'subjects':
                $name = trim((string) ($assoc['name'] ?? ''));
                $programCode = $this->nullIfEmpty($assoc['program_code'] ?? null);
                $programCode = $programCode ? strtoupper($programCode) : null;
                $groupType = strtolower(trim((string) ($assoc['group_type'] ?? '')));
                $grade = (int) ($assoc['grade'] ?? 0);
                $active = $this->parseBool($assoc['active'] ?? true);

                if ($name === '') {
                    $errors[] = 'Nama mapel wajib diisi.';
                }
                $program = null;
                if ($programCode !== null) {
                    $program = isset($lookup['programs'])
                        ? $lookup['programs']->get($programCode)
                        : Program::where('code', $programCode)->first();
                    if (! $program) {
                        $errors[] = "Program '{$programCode}' tidak ditemukan.";
                    }
                }
                if (! in_array($groupType, Subject::GROUP_TYPES, true)) {
                    $errors[] = 'group_type harus salah satu dari: ' . implode(', ', Subject::GROUP_TYPES);
                }
                if (! in_array($grade, [10, 11, 12], true)) {
                    $errors[] = 'Tingkat (grade) harus 10, 11, atau 12.';
                }
                $dupKey = 'subject:' . mb_strtolower($name) . ':' . ($program?->id ?? 0) . ':' . $grade;
                if ($name !== '' && isset($seenKeys[$dupKey])) {
                    $errors[] = "Duplikasi mapel '{$name}' untuk program & tingkat yang sama di file.";
                }
                $seenKeys[$dupKey] = true;

                $normalized = [
                    'name' => $name,
                    'program_code' => $programCode,
                    'program_id' => $program?->id,
                    'group_type' => $groupType,
                    'grade' => $grade,
                    'active' => $active,
                ];
                break;

            case 'schedules':
                $academicYearName = $this->nullIfEmpty($assoc['academic_year'] ?? null);
                $semesterName = $this->nullIfEmpty($assoc['semester_name'] ?? null);
                $classGroupName = trim((string) ($assoc['class_group_name'] ?? ''));
                $subjectName = trim((string) ($assoc['subject_name'] ?? ''));
                $programCode = $this->nullIfEmpty($assoc['program_code'] ?? null);
                $programCode = $programCode ? strtoupper($programCode) : null;
                $teacherNo = $this->nullIfEmpty($assoc['teacher_employee_no'] ?? null);
                $dayOfWeek = $this->parseDayOfWeek($assoc['day_of_week'] ?? null);
                $periodStart = (int) ($assoc['period_start'] ?? 0);
                $periodEnd = (int) ($assoc['period_end'] ?? 0);
                $startsAt = $this->parseTime($assoc['starts_at'] ?? null);
                $endsAt = $this->parseTime($assoc['ends_at'] ?? null);
                $room = $this->nullIfEmpty($assoc['room'] ?? null);
                $active = $this->parseBool($assoc['active'] ?? true);

                $kind = strtolower(trim((string) ($assoc['kind'] ?? '')));
                if ($kind === '') {
                    $kind = Schedule::KIND_PELAJARAN;
                }
                if (! array_key_exists($kind, Schedule::KINDS)) {
                    $errors[] = 'kind harus "pelajaran" atau "perwalian".';
                }

                $rawRecurrence = $this->nullIfEmpty($assoc['recurrence_weeks'] ?? null);
                $recurrenceWeeks = $rawRecurrence !== null
                    ? (int) $rawRecurrence
                    : ($kind === Schedule::KIND_PERWALIAN ? 2 : 1);

                $rawAnchor = $assoc['anchor_date'] ?? null;
                $anchorDate = null;
                if ($rawAnchor !== null && trim((string) $rawAnchor) !== '') {
                    $anchorDate = $this->parseDate($rawAnchor);
                    if ($anchorDate === null) {
                        $errors[] = 'Format anchor_date tidak valid (gunakan YYYY-MM-DD).';
                    }
                }

                $replacesKey = $this->nullIfEmpty($assoc['replaces_key'] ?? null);

                $semester = $this->resolveSemester($academicYearName, $semesterName, $lookup);
                if (! $semester) {
                    $errors[] = 'Semester tidak ditemukan atau belum ada semester aktif.';
                }

                $classGroup = null;
                if ($semester) {
                    $classGroup = isset($lookup['class_groups'])
                        ? $lookup['class_groups']->get($semester->academic_year_id . '|' . $classGroupName)
                        : ClassGroup::where('academic_year_id', $semester->academic_year_id)
                            ->where('name', $classGroupName)
                            ->first();
                }
                if (! $classGroup) {
                    $errors[] = "Rombel '{$classGroupName}' tidak ditemukan.";
                }

                $subject = null;
                if ($classGroup) {
                    $subjectCandidates = isset($lookup['subjects'])
                        ? $lookup['subjects']->get($subjectName . '|' . $classGroup->grade, collect())
                        : Subject::query()
                            ->where('name', $subjectName)
                            ->where('grade', $classGroup->grade)
                            ->get();

                    if ($programCode !== null) {
                        $prog = isset($lookup['programs'])
                            ? $lookup['programs']->get($programCode)
                            : Program::where('code', $programCode)->first();
                        if ($prog) {
                            $subject = $subjectCandidates->firstWhere('program_id', $prog->id);
                        } else {
                            $errors[] = "Program '{$programCode}' tidak ditemukan.";
                        }
                    } else {
                        $subject = $subjectCandidates->firstWhere('program_id', $classGroup->program_id)
                            ?? $subjectCandidates->first(fn (Subject $s) => $s->program_id === null);
                    }
                }
                if (! $subject) {
                    $errors[] = "Mata pelajaran '{$subjectName}' tidak ditemukan untuk tingkat/program rombel.";
                }

                $teacher = null;
                if ($teacherNo !== null) {
                    $teacher = isset($lookup['teachers'])
                        ? $lookup['teachers']->get($teacherNo)
                        : Teacher::where('employee_no', $teacherNo)->first();
                    if (! $teacher) {
                        $errors[] = "Guru dengan employee_no '{$teacherNo}' tidak ditemukan.";
                    }
                }

                $replacesScheduleId = null;
                $stagedReplaced = null;
                if ($replacesKey !== null && $semester) {
                    $resolved = $this->resolveReplacesTarget($replacesKey, $semester->id, $stagedSchedules);
                    if ($resolved['db_id'] !== null) {
                        $replacesScheduleId = $resolved['db_id'];
                    } elseif ($resolved['staged'] !== null) {
                        $stagedReplaced = $resolved['staged'];
                    } else {
                        $errors[] = "replaces_key '{$replacesKey}' tidak ditemukan (gunakan format NamaRombel|Hari|JamMulai).";
                    }
                }

                if ($dayOfWeek === null) {
                    $errors[] = 'Hari (day_of_week) harus 1–5 atau Senin–Jumat.';
                }
                if ($periodStart < 1 || $periodEnd < 1 || $periodStart > $periodEnd) {
                    $errors[] = 'Rentang jam pelajaran (period_start/period_end) tidak valid.';
                }
                if ($startsAt === null || $endsAt === null || strtotime($startsAt) >= strtotime($endsAt)) {
                    $errors[] = 'Rentang waktu (starts_at/ends_at) tidak valid.';
                }

                if ($errors === [] && $semester && $classGroup) {
                    $candidate = [
                        'semester_id' => $semester->id,
                        'class_group_id' => $classGroup->id,
                        'class_group_name' => $classGroup->name,
                        'subject_id' => $subject?->id,
                        'teacher_id' => $teacher?->id,
                        'kind' => $kind,
                        'recurrence_weeks' => $recurrenceWeeks,
                        'anchor_date' => $anchorDate,
                        'replaces_schedule_id' => $replacesScheduleId,
                        'replaces_key' => $replacesKey,
                        'day_of_week' => $dayOfWeek,
                        'period_start' => $periodStart,
                        'period_end' => $periodEnd,
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                        'room' => $room,
                        'active' => $active,
                    ];

                    if ($stagedReplaced !== null && $kind === Schedule::KIND_PERWALIAN) {
                        $sameScope = (int) $stagedReplaced['class_group_id'] === $candidate['class_group_id']
                            && (int) $stagedReplaced['day_of_week'] === $candidate['day_of_week']
                            && (int) $stagedReplaced['period_start'] === $candidate['period_start']
                            && (int) $stagedReplaced['period_end'] === $candidate['period_end']
                            && substr((string) $stagedReplaced['starts_at'], 0, 5) === substr((string) $candidate['starts_at'], 0, 5)
                            && substr((string) $stagedReplaced['ends_at'], 0, 5) === substr((string) $candidate['ends_at'], 0, 5);
                        if (! $sameScope) {
                            $errors[] = 'Perwalian pengganti wajib memiliki semester, rombel, hari, jam ke-, dan waktu yang sama persis dengan pelajaran yang digantikan.';
                        }
                    }

                    $existingSchedule = Schedule::withTrashed()
                        ->where('semester_id', $semester->id)
                        ->where('class_group_id', $classGroup->id)
                        ->where('kind', $kind)
                        ->where('day_of_week', $dayOfWeek)
                        ->where('period_start', $periodStart)
                        ->where('period_end', $periodEnd)
                        ->first();

                    $conflictCheck = $this->conflictService->check($candidate, $existingSchedule?->id);
                    $errors = array_merge($errors, $conflictCheck['errors']);

                    if ($active) {
                        $candAnchor = $anchorDate ? Carbon::parse($anchorDate)->startOfWeek(\Carbon\CarbonInterface::MONDAY) : $semester->starts_on?->copy()->startOfWeek(\Carbon\CarbonInterface::MONDAY);

                        foreach ($stagedSchedules as $staged) {
                            if (
                                $staged['semester_id'] === $candidate['semester_id']
                                && $staged['day_of_week'] === $candidate['day_of_week']
                                && $staged['period_start'] <= $candidate['period_end']
                                && $staged['period_end'] >= $candidate['period_start']
                            ) {
                                // Pengecualian pasangan perwalian pengganti terhadap baris staged yang digantikannya
                                if ($stagedReplaced !== null && (int) $staged['class_group_id'] === (int) $stagedReplaced['class_group_id'] && (int) $staged['day_of_week'] === (int) $stagedReplaced['day_of_week'] && (int) $staged['period_start'] === (int) $stagedReplaced['period_start']) {
                                    continue;
                                }

                                $stagedAnchor = ! empty($staged['anchor_date'])
                                    ? Carbon::parse($staged['anchor_date'])->startOfWeek(\Carbon\CarbonInterface::MONDAY)
                                    : $semester->starts_on?->copy()->startOfWeek(\Carbon\CarbonInterface::MONDAY);

                                if (! $this->conflictService->weeksOverlap(
                                    $recurrenceWeeks,
                                    $candAnchor,
                                    (int) ($staged['recurrence_weeks'] ?? 1),
                                    $stagedAnchor
                                )) {
                                    continue;
                                }

                                if ($staged['class_group_id'] === $candidate['class_group_id']) {
                                    $errors[] = 'Bentrok dengan baris rombel lain di dalam file upload yang sama.';
                                }
                                if ($candidate['teacher_id'] !== null && $staged['teacher_id'] === $candidate['teacher_id']) {
                                    $errors[] = 'Bentrok dengan baris guru lain di dalam file upload yang sama.';
                                }
                            }
                        }

                        if ($errors === []) {
                            $stagedSchedules[] = $candidate;
                        }
                    }
                }

                $normalized = [
                    'academic_year' => $semester?->academicYear?->name ?? $academicYearName,
                    'semester_id' => $semester?->id,
                    'semester_name' => $semester?->name ?? $semesterName,
                    'class_group_id' => $classGroup?->id,
                    'class_group_name' => $classGroupName,
                    'subject_id' => $subject?->id,
                    'subject_name' => $subjectName,
                    'program_code' => $programCode,
                    'teacher_id' => $teacher?->id,
                    'teacher_employee_no' => $teacherNo,
                    'kind' => $kind,
                    'recurrence_weeks' => $recurrenceWeeks,
                    'anchor_date' => $anchorDate,
                    'replaces_schedule_id' => $replacesScheduleId,
                    'replaces_key' => $replacesKey,
                    'day_of_week' => $dayOfWeek,
                    'period_start' => $periodStart,
                    'period_end' => $periodEnd,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'room' => $room,
                    'active' => $active,
                ];
                break;
        }

        return [
            'normalized' => $normalized,
            'error' => $errors === [] ? null : implode(' | ', $errors),
        ];
    }

    private function upsertProgram(array $payload): void
    {
        $program = Program::withTrashed()->where('code', $payload['code'])->first() ?? new Program();
        if ($program->trashed()) {
            $program->restore();
        }
        $program->fill([
            'code' => $payload['code'],
            'name' => $payload['name'],
            'active' => (bool) ($payload['active'] ?? true),
        ]);
        $program->save();
    }

    private function upsertTeacher(array $payload): void
    {
        $teacher = Teacher::withTrashed()->where('employee_no', $payload['employee_no'])->first() ?? new Teacher();
        if ($teacher->trashed()) {
            $teacher->restore();
        }
        $teacher->fill([
            'employee_no' => $payload['employee_no'],
            'name' => $payload['name'],
            'email' => $payload['email'] ?? null,
            'phone' => $payload['phone'] ?? null,
            'active' => (bool) ($payload['active'] ?? true),
        ]);
        $teacher->save();
    }

    private function upsertClassGroup(array $payload): void
    {
        $cg = ClassGroup::withTrashed()
            ->where('academic_year_id', $payload['academic_year_id'])
            ->where('name', $payload['name'])
            ->first() ?? new ClassGroup();

        if ($cg->trashed()) {
            $cg->restore();
        }

        $data = [
            'academic_year_id' => $payload['academic_year_id'],
            'program_id' => $payload['program_id'],
            'name' => $payload['name'],
            'grade' => $payload['grade'],
            'active' => (bool) ($payload['active'] ?? true),
        ];

        if (! empty($payload['has_homeroom_column'])) {
            $data['homeroom_teacher_id'] = $payload['homeroom_teacher_id'] ?? null;
        }

        $cg->fill($data);
        $cg->save();
    }

    private function upsertSubject(array $payload): void
    {
        $query = Subject::withTrashed()
            ->where('name', $payload['name'])
            ->where('grade', $payload['grade']);

        if (! empty($payload['program_id'])) {
            $query->where('program_id', $payload['program_id']);
        } else {
            $query->whereNull('program_id');
        }

        $subject = $query->first() ?? new Subject();
        if ($subject->trashed()) {
            $subject->restore();
        }

        $subject->fill([
            'program_id' => $payload['program_id'] ?? null,
            'name' => $payload['name'],
            'group_type' => $payload['group_type'],
            'grade' => $payload['grade'],
            'active' => (bool) ($payload['active'] ?? true),
        ]);
        $subject->save();
    }

    private function upsertSchedule(array $payload): void
    {
        $kind = $payload['kind'] ?? Schedule::KIND_PELAJARAN;

        $schedule = Schedule::withTrashed()
            ->where('semester_id', $payload['semester_id'])
            ->where('class_group_id', $payload['class_group_id'])
            ->where('kind', $kind)
            ->where('day_of_week', $payload['day_of_week'])
            ->where('period_start', $payload['period_start'])
            ->where('period_end', $payload['period_end'])
            ->first() ?? new Schedule();

        if ($schedule->trashed()) {
            $schedule->restore();
        }

        $replacesScheduleId = $payload['replaces_schedule_id'] ?? null;
        if ($replacesScheduleId === null && ! empty($payload['replaces_key'])) {
            $resolved = $this->resolveReplacesTarget((string) $payload['replaces_key'], (int) $payload['semester_id'], []);
            $replacesScheduleId = $resolved['db_id'];
        }

        $this->conflictService->validateOrFail([
            'semester_id' => $payload['semester_id'],
            'class_group_id' => $payload['class_group_id'],
            'subject_id' => $payload['subject_id'],
            'teacher_id' => $payload['teacher_id'] ?? null,
            'kind' => $kind,
            'recurrence_weeks' => (int) ($payload['recurrence_weeks'] ?? 1),
            'anchor_date' => $payload['anchor_date'] ?? null,
            'replaces_schedule_id' => $replacesScheduleId,
            'day_of_week' => $payload['day_of_week'],
            'period_start' => $payload['period_start'],
            'period_end' => $payload['period_end'],
            'starts_at' => $payload['starts_at'],
            'ends_at' => $payload['ends_at'],
            'room' => $payload['room'] ?? null,
            'active' => (bool) ($payload['active'] ?? true),
        ], $schedule->exists ? $schedule->id : null);

        $schedule->fill([
            'semester_id' => $payload['semester_id'],
            'class_group_id' => $payload['class_group_id'],
            'subject_id' => $payload['subject_id'],
            'teacher_id' => $payload['teacher_id'] ?? null,
            'kind' => $kind,
            'recurrence_weeks' => (int) ($payload['recurrence_weeks'] ?? 1),
            'anchor_date' => $payload['anchor_date'] ?? null,
            'replaces_schedule_id' => $replacesScheduleId,
            'day_of_week' => $payload['day_of_week'],
            'period_start' => $payload['period_start'],
            'period_end' => $payload['period_end'],
            'starts_at' => $payload['starts_at'],
            'ends_at' => $payload['ends_at'],
            'room' => $payload['room'] ?? null,
            'active' => (bool) ($payload['active'] ?? true),
        ]);
        $schedule->save();
    }

    private function resolveSemester(?string $academicYearName, ?string $semesterName, array $lookup = []): ?Semester
    {
        if (isset($lookup['semesters'])) {
            if (! $academicYearName && ! $semesterName) {
                return $lookup['current_semester'] ?? null;
            }

            $targetYearId = $academicYearName
                ? ($lookup['academic_years']->get($academicYearName)?->id ?? -1)
                : ($lookup['current_year']?->id ?? null);

            return $lookup['semesters']->first(function (Semester $s) use ($targetYearId, $semesterName): bool {
                if ($targetYearId !== null && (int) $s->academic_year_id !== (int) $targetYearId) {
                    return false;
                }
                if ($semesterName !== null) {
                    return mb_strtolower((string) $s->name) === mb_strtolower($semesterName);
                }

                return (bool) $s->is_current;
            });
        }

        if (! $academicYearName && ! $semesterName) {
            return Semester::current();
        }

        $query = Semester::query()->with('academicYear');
        if ($academicYearName) {
            $query->whereHas('academicYear', fn ($q) => $q->where('name', $academicYearName));
        } else {
            $currentYear = AcademicYear::current();
            if ($currentYear) {
                $query->where('academic_year_id', $currentYear->id);
            }
        }

        if ($semesterName) {
            $query->whereRaw('LOWER(name) = ?', [mb_strtolower($semesterName)]);
        } else {
            $query->where('is_current', true);
        }

        return $query->first();
    }

    private function parseBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        $str = strtolower(trim((string) $value));
        if ($str === '' || in_array($str, ['1', 'true', 'yes', 'ya', 'aktif'], true)) {
            return true;
        }
        if (in_array($str, ['0', 'false', 'no', 'tidak', 'nonaktif'], true)) {
            return false;
        }

        return (bool) $value;
    }

    private function nullIfEmpty(mixed $value): ?string
    {
        $str = trim((string) ($value ?? ''));

        return $str === '' ? null : $str;
    }

    private function parseDayOfWeek(mixed $value): ?int
    {
        if (is_numeric($value)) {
            $num = (int) $value;
            return ($num >= 1 && $num <= 5) ? $num : null;
        }

        $map = [
            'senin' => 1,
            'selasa' => 2,
            'rabu' => 3,
            'kamis' => 4,
            'jumat' => 5,
            "jum'at" => 5,
        ];

        return $map[mb_strtolower(trim((string) $value))] ?? null;
    }

    private function parseTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('H:i:s');
            } catch (\Throwable) {
                return null;
            }
        }

        $ts = strtotime(trim((string) $value));

        return $ts === false ? null : date('H:i:s', $ts);
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        try {
            return Carbon::parse(trim((string) $value))->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $stagedSchedules
     * @return array{db_id: ?int, staged: ?array<string, mixed>}
     */
    private function resolveReplacesTarget(string $replacesKey, int $semesterId, array $stagedSchedules): array
    {
        $parts = array_map('trim', explode('|', $replacesKey));
        if (count($parts) < 3) {
            return ['db_id' => null, 'staged' => null];
        }

        $cgName = $parts[0];
        $day = $this->parseDayOfWeek($parts[1]);
        $pStart = (int) $parts[2];

        if ($cgName === '' || $day === null || $pStart < 1) {
            return ['db_id' => null, 'staged' => null];
        }

        foreach ($stagedSchedules as $staged) {
            if (
                (int) $staged['semester_id'] === $semesterId
                && mb_strtolower((string) $staged['class_group_name']) === mb_strtolower($cgName)
                && (int) $staged['day_of_week'] === $day
                && (int) $staged['period_start'] === $pStart
                && ($staged['kind'] ?? Schedule::KIND_PELAJARAN) === Schedule::KIND_PELAJARAN
            ) {
                return ['db_id' => null, 'staged' => $staged];
            }
        }

        $dbSchedule = Schedule::query()
            ->where('semester_id', $semesterId)
            ->where('kind', Schedule::KIND_PELAJARAN)
            ->where('day_of_week', $day)
            ->where('period_start', $pStart)
            ->whereHas('classGroup', fn ($q) => $q->where('name', $cgName))
            ->first();

        return ['db_id' => $dbSchedule?->id, 'staged' => null];
    }

    private function makeScheduleKey(string $classGroupName, int $dayOfWeek, int $periodStart): string
    {
        return "{$classGroupName}|{$dayOfWeek}|{$periodStart}";
    }
}
