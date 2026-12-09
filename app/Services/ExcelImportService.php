<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\ImportBatch;
use App\Models\ImportBatchRow;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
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
                'columns' => ['academic_year', 'program_code', 'name', 'grade', 'homeroom_employee_no', 'active'],
                'example' => ['2026/2027', 'TM', 'X TM 1', '10', '198501012010011001', '1'],
            ],
            'students' => [
                'label' => 'Data Siswa',
                'columns' => ['student_no', 'name', 'class_group_name', 'academic_year', 'email', 'active'],
                'example' => ['20260001', 'Ahmad Fauzi', 'X TM 1', '2026/2027', 'ahmad@siswa.smkn4.sch.id', '1'],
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
            $totalRows = 0;
            $validRows = 0;
            $errorRows = 0;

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
                $validation = $this->validateRow($type, $assoc, $seenKeys, $stagedSchedules);

                if ($validation['error'] === null) {
                    $validRows++;
                    $status = ImportBatchRow::STATUS_VALID;
                } else {
                    $errorRows++;
                    $status = ImportBatchRow::STATUS_ERROR;
                }

                ImportBatchRow::query()->create([
                    'import_batch_id' => $batch->id,
                    'row_no' => $rowNo,
                    'payload' => $validation['normalized'],
                    'status' => $status,
                    'error_message' => $validation['error'],
                ]);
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
                        'students' => $this->upsertStudent($payload),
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
            'students' => ['student_no', 'name', 'class_group_name'],
            'subjects' => ['name', 'group_type', 'grade'],
            'schedules' => ['class_group_name', 'subject_name', 'day_of_week', 'period_start', 'period_end', 'starts_at', 'ends_at'],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $assoc
     * @param  array<string, bool>  $seenKeys
     * @param  array<int, array<string, mixed>>  $stagedSchedules
     * @return array{normalized: array<string, mixed>, error: ?string}
     */
    private function validateRow(string $type, array $assoc, array &$seenKeys, array &$stagedSchedules): array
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
                $homeroomNo = $this->nullIfEmpty($assoc['homeroom_employee_no'] ?? null);
                $active = $this->parseBool($assoc['active'] ?? true);

                $academicYear = AcademicYear::where('name', $academicYearName)->first();
                if (! $academicYear) {
                    $errors[] = "Tahun ajaran '{$academicYearName}' tidak ditemukan.";
                }
                $program = Program::where('code', $programCode)->first();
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
                if ($homeroomNo !== null) {
                    $homeroomTeacher = Teacher::where('employee_no', $homeroomNo)->first();
                    if (! $homeroomTeacher) {
                        $errors[] = "Wali kelas dengan employee_no '{$homeroomNo}' tidak ditemukan.";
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
                    'homeroom_employee_no' => $homeroomNo,
                    'homeroom_teacher_id' => $homeroomTeacher?->id,
                    'active' => $active,
                ];
                break;

            case 'students':
                $studentNo = trim((string) ($assoc['student_no'] ?? ''));
                $name = trim((string) ($assoc['name'] ?? ''));
                $classGroupName = trim((string) ($assoc['class_group_name'] ?? ''));
                $academicYearName = $this->nullIfEmpty($assoc['academic_year'] ?? null);
                $email = $this->nullIfEmpty($assoc['email'] ?? null);
                $active = $this->parseBool($assoc['active'] ?? true);

                if ($studentNo === '') {
                    $errors[] = 'NIS (student_no) wajib diisi.';
                }
                if ($name === '') {
                    $errors[] = 'Nama siswa wajib diisi.';
                }
                $academicYear = $academicYearName
                    ? AcademicYear::where('name', $academicYearName)->first()
                    : AcademicYear::current();
                if (! $academicYear) {
                    $errors[] = 'Tahun ajaran tidak ditemukan atau belum ada tahun ajaran aktif.';
                }
                $classGroup = $academicYear
                    ? ClassGroup::where('academic_year_id', $academicYear->id)->where('name', $classGroupName)->first()
                    : null;
                if (! $classGroup) {
                    $errors[] = "Rombel '{$classGroupName}' tidak ditemukan pada tahun ajaran terkait.";
                }
                if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Format email tidak valid: {$email}.";
                }
                if ($studentNo !== '' && isset($seenKeys["student:{$studentNo}"])) {
                    $errors[] = "Duplikasi student_no '{$studentNo}' di file.";
                }
                $seenKeys["student:{$studentNo}"] = true;

                $normalized = [
                    'student_no' => $studentNo,
                    'name' => $name,
                    'class_group_name' => $classGroupName,
                    'class_group_id' => $classGroup?->id,
                    'academic_year' => $academicYear?->name,
                    'email' => $email,
                    'active' => $active,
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
                    $program = Program::where('code', $programCode)->first();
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

                $semester = $this->resolveSemester($academicYearName, $semesterName);
                if (! $semester) {
                    $errors[] = 'Semester tidak ditemukan atau belum ada semester aktif.';
                }

                $classGroup = $semester
                    ? ClassGroup::where('academic_year_id', $semester->academic_year_id)
                        ->where('name', $classGroupName)
                        ->first()
                    : null;
                if (! $classGroup) {
                    $errors[] = "Rombel '{$classGroupName}' tidak ditemukan.";
                }

                $subject = null;
                if ($classGroup) {
                    $subjectQuery = Subject::query()
                        ->where('name', $subjectName)
                        ->where('grade', $classGroup->grade);

                    if ($programCode !== null) {
                        $prog = Program::where('code', $programCode)->first();
                        if ($prog) {
                            $subjectQuery->where('program_id', $prog->id);
                        } else {
                            $errors[] = "Program '{$programCode}' tidak ditemukan.";
                        }
                    } else {
                        $subjectQuery->where(function ($q) use ($classGroup): void {
                            $q->where('program_id', $classGroup->program_id)
                                ->orWhereNull('program_id');
                        });
                    }
                    $subject = $subjectQuery->first();
                }
                if (! $subject) {
                    $errors[] = "Mata pelajaran '{$subjectName}' tidak ditemukan untuk tingkat/program rombel.";
                }

                $teacher = null;
                if ($teacherNo !== null) {
                    $teacher = Teacher::where('employee_no', $teacherNo)->first();
                    if (! $teacher) {
                        $errors[] = "Guru dengan employee_no '{$teacherNo}' tidak ditemukan.";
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
                        'teacher_id' => $teacher?->id,
                        'day_of_week' => $dayOfWeek,
                        'period_start' => $periodStart,
                        'period_end' => $periodEnd,
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                        'room' => $room,
                        'active' => $active,
                    ];

                    $existingSchedule = Schedule::withTrashed()
                        ->where('semester_id', $semester->id)
                        ->where('class_group_id', $classGroup->id)
                        ->where('day_of_week', $dayOfWeek)
                        ->where('period_start', $periodStart)
                        ->where('period_end', $periodEnd)
                        ->first();

                    $conflictCheck = $this->conflictService->check($candidate, $existingSchedule?->id);
                    $errors = array_merge($errors, $conflictCheck['errors']);

                    if ($active) {
                        foreach ($stagedSchedules as $staged) {
                            if (
                                $staged['semester_id'] === $candidate['semester_id']
                                && $staged['day_of_week'] === $candidate['day_of_week']
                                && $staged['period_start'] <= $candidate['period_end']
                                && $staged['period_end'] >= $candidate['period_start']
                            ) {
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

        $cg->fill([
            'academic_year_id' => $payload['academic_year_id'],
            'program_id' => $payload['program_id'],
            'homeroom_teacher_id' => $payload['homeroom_teacher_id'] ?? null,
            'name' => $payload['name'],
            'grade' => $payload['grade'],
            'active' => (bool) ($payload['active'] ?? true),
        ]);
        $cg->save();
    }

    private function upsertStudent(array $payload): void
    {
        $student = Student::withTrashed()->where('student_no', $payload['student_no'])->first() ?? new Student();
        if ($student->trashed()) {
            $student->restore();
        }
        $student->fill([
            'student_no' => $payload['student_no'],
            'name' => $payload['name'],
            'class_group_id' => $payload['class_group_id'],
            'email' => $payload['email'] ?? null,
            'active' => (bool) ($payload['active'] ?? true),
        ]);
        $student->save();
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
        $schedule = Schedule::withTrashed()
            ->where('semester_id', $payload['semester_id'])
            ->where('class_group_id', $payload['class_group_id'])
            ->where('day_of_week', $payload['day_of_week'])
            ->where('period_start', $payload['period_start'])
            ->where('period_end', $payload['period_end'])
            ->first() ?? new Schedule();

        if ($schedule->trashed()) {
            $schedule->restore();
        }

        $this->conflictService->validateOrFail([
            'semester_id' => $payload['semester_id'],
            'class_group_id' => $payload['class_group_id'],
            'teacher_id' => $payload['teacher_id'] ?? null,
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

    private function resolveSemester(?string $academicYearName, ?string $semesterName): ?Semester
    {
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
}
