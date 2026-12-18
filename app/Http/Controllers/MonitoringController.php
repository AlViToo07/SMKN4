<?php

namespace App\Http\Controllers;

use App\Models\CocurricularJournal;
use App\Models\CocurricularSession;
use App\Models\Semester;
use App\Models\TeacherJournal;
use App\Services\DashboardKpiService;
use App\Services\RoleSyncService;
use App\Support\SessionStatus;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MonitoringController extends Controller
{
    public function teachers(Request $request, DashboardKpiService $kpiService): View
    {
        [$from, $to, $semester] = $this->resolveRange($request);

        return view('monitoring.teachers', [
            'from' => $from,
            'to' => $to,
            'semester' => $semester,
            'rows' => $kpiService->teacherPerformance($from, $to, $semester),
        ]);
    }

    public function exportTeachers(Request $request, DashboardKpiService $kpiService): StreamedResponse
    {
        if (! $request->user()->hasRole(RoleSyncService::ROLE_WAKA_KURIKULUM)) {
            abort(403, 'Fitur export Excel monitoring kinerja guru khusus untuk Waka Kurikulum.');
        }

        [$from, $to, $semester] = $this->resolveRange($request);
        $rows = $kpiService->teacherPerformance($from, $to, $semester);

        $spreadsheet = new Spreadsheet();

        // Sheet 1: Rekap Kinerja Guru (kolom A..K tetap, L = Kelas Kegiatan)
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Kinerja Guru');

        $semesterLabel = $semester
            ? $semester->academicYear->name . ' - ' . $semester->name
            : 'Belum ditetapkan';

        $sheet->setCellValue('A1', 'LAPORAN MONITORING KINERJA PENGISIAN JURNAL PEMBELAJARAN GURU');
        $sheet->mergeCells('A1:L1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $sheet->setCellValue(
            'A2',
            sprintf(
                'Semester: %s | Periode: %s s/d %s | Dicetak oleh: %s | Dicetak pada: %s WIB',
                $semesterLabel,
                $from->translatedFormat('d M Y'),
                $to->translatedFormat('d M Y'),
                $request->user()->name,
                now()->translatedFormat('d M Y H:i')
            )
        );
        $sheet->mergeCells('A2:L2');

        $headers = [
            'No',
            'NIP / Kode Guru',
            'Nama Guru',
            'Target Jadwal',
            'Jurnal Terisi',
            'Tingkat Pengisian (%)',
            'Draf',
            'Disahkan',
            'Divalidasi',
            'Dikembalikan',
            'Berhalangan',
            'Kelas Kegiatan',
        ];
        $sheet->fromArray($headers, null, 'A4');
        $sheet->getStyle('A4:L4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $rowNum = 5;
        $totals = [
            'expected' => 0,
            'filled' => 0,
            'draft' => 0,
            'signed' => 0,
            'validated' => 0,
            'returned' => 0,
            'absent' => 0,
            'class_activity' => 0,
        ];

        foreach ($rows as $idx => $row) {
            $sheet->fromArray([
                $idx + 1,
                (string) $row['teacher']->employee_no,
                $row['teacher']->name,
                $row['expected'],
                $row['filled'],
                $row['fill_rate'] !== null ? $row['fill_rate'] . '%' : 'Tanpa jadwal',
                $row['draft'],
                $row['signed'],
                $row['validated'],
                $row['returned'],
                $row['absent'],
                $row['class_activity'] ?? 0,
            ], null, "A{$rowNum}");

            foreach (array_keys($totals) as $key) {
                $totals[$key] += (int) ($row[$key] ?? 0);
            }
            $rowNum++;
        }

        if ($rows->isNotEmpty()) {
            $overallRate = $totals['expected'] > 0
                ? round(min($totals['filled'], $totals['expected']) / $totals['expected'] * 100, 1) . '%'
                : '—';

            $sheet->fromArray([
                '',
                '',
                'TOTAL',
                $totals['expected'],
                $totals['filled'],
                $overallRate,
                $totals['draft'],
                $totals['signed'],
                $totals['validated'],
                $totals['returned'],
                $totals['absent'],
                $totals['class_activity'],
            ], null, "A{$rowNum}");
            $sheet->getStyle("A{$rowNum}:L{$rowNum}")->getFont()->setBold(true);
        }

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Rincian Jurnal pada Periode (kolom A..M tetap, N = Kelas Kegiatan)
        $detailSheet = $spreadsheet->createSheet();
        $detailSheet->setTitle('Rincian Jurnal');

        $detailHeaders = [
            'No',
            'Tanggal',
            'Jam Ke',
            'Waktu',
            'Rombel',
            'Jurusan',
            'Mata Pelajaran',
            'Guru Pelaksana',
            'NIP',
            'Status Sesi',
            'Materi / Topik',
            'Status Jurnal',
            'Validator',
            'Kelas Kegiatan',
        ];
        $detailSheet->fromArray($detailHeaders, null, 'A1');
        $detailSheet->getStyle('A1:N1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
        ]);

        $journals = TeacherJournal::query()
            ->where('kind', TeacherJournal::KIND_PELAJARAN)
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->with(['classGroup.program', 'subject', 'teacher', 'validator', 'cocurricularSession'])
            ->orderBy('date')
            ->orderBy('period_start')
            ->get();

        $dRow = 2;
        foreach ($journals as $i => $j) {
            $kegiatanLabel = $j->session_status === TeacherJournal::SESSION_CLASS_ACTIVITY
                ? ('Ya — ' . ($j->cocurricularSession?->title ?? ('Sesi #' . $j->cocurricular_session_id)))
                : '—';

            $detailSheet->fromArray([
                $i + 1,
                $j->date?->format('Y-m-d'),
                "{$j->period_start}-{$j->period_end}",
                substr((string) $j->starts_at, 0, 5) . '-' . substr((string) $j->ends_at, 0, 5),
                $j->classGroup?->name,
                $j->classGroup?->program?->code,
                $j->subject?->name,
                $j->teacher?->name,
                $j->teacher?->employee_no,
                SessionStatus::label($j->session_status),
                $j->topic,
                strtoupper($j->status),
                $j->validator?->name,
                $kegiatanLabel,
            ], null, "A{$dRow}");
            $dRow++;
        }

        foreach (range('A', 'N') as $col) {
            $detailSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        $fileName = sprintf(
            'monitoring-kinerja-guru-%s_sd_%s.xlsx',
            $from->format('Y-m-d'),
            $to->format('Y-m-d')
        );

        return $this->streamSpreadsheet($spreadsheet, $fileName);
    }

    public function perwalian(Request $request, DashboardKpiService $kpiService): View
    {
        [$from, $to, $semester] = $this->resolveRange($request);
        $data = $kpiService->perwalianPerformance($from, $to, $semester);

        return view('monitoring.perwalian', [
            'from' => $from,
            'to' => $to,
            'semester' => $semester,
            'rows' => $data['rows'],
            'withoutHomeroom' => $data['without_homeroom'],
            'withoutSchedule' => $data['without_schedule'],
            'staleGuidance' => $data['stale_guidance'],
        ]);
    }

    public function exportPerwalian(Request $request, DashboardKpiService $kpiService): StreamedResponse
    {
        if (! $request->user()->hasRole(RoleSyncService::ROLE_WAKA_KURIKULUM)) {
            abort(403, 'Fitur export Excel monitoring perwalian khusus untuk Waka Kurikulum.');
        }

        [$from, $to, $semester] = $this->resolveRange($request);
        $data = $kpiService->perwalianPerformance($from, $to, $semester);
        $rows = $data['rows'];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Kinerja Perwalian');

        $semesterLabel = $semester
            ? $semester->academicYear->name . ' - ' . $semester->name
            : 'Belum ditetapkan';

        $sheet->setCellValue('A1', 'LAPORAN MONITORING KINERJA PEMBINAAN PERWALIAN ROMBEL');
        $sheet->mergeCells('A1:M1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $sheet->setCellValue(
            'A2',
            sprintf(
                'Semester: %s | Periode: %s s/d %s | Dicetak oleh: %s | Dicetak pada: %s WIB',
                $semesterLabel,
                $from->translatedFormat('d M Y'),
                $to->translatedFormat('d M Y'),
                $request->user()->name,
                now()->translatedFormat('d M Y H:i')
            )
        );
        $sheet->mergeCells('A2:M2');

        $headers = [
            'No',
            'Rombel',
            'NIP Guru Wali',
            'Guru Wali',
            'Target Perwalian',
            'Terisi',
            'Tingkat Pengisian (%)',
            'Draf',
            'Disahkan',
            'Divalidasi',
            'Dikembalikan',
            'Berhalangan',
            'Perwalian Terakhir',
        ];
        $sheet->fromArray($headers, null, 'A4');
        $sheet->getStyle('A4:M4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
        ]);

        $rowNum = 5;
        foreach ($rows as $idx => $row) {
            $sheet->fromArray([
                $idx + 1,
                $row['class_group']->name,
                (string) ($row['teacher']?->employee_no ?? ''),
                $row['teacher']?->name ?? '—',
                $row['expected'],
                $row['filled'],
                $row['fill_rate'] !== null ? $row['fill_rate'] . '%' : 'Tanpa jadwal',
                $row['draft'],
                $row['signed'],
                $row['validated'],
                $row['returned'],
                $row['absent'],
                $row['last_date']?->format('Y-m-d') ?? 'Belum pernah',
            ], null, "A{$rowNum}");
            $rowNum++;
        }

        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Rincian Jurnal Perwalian
        $detailSheet = $spreadsheet->createSheet();
        $detailSheet->setTitle('Rincian Jurnal Perwalian');
        $detailSheet->fromArray([
            'No', 'Tanggal', 'Jam Ke', 'Rombel', 'Guru Wali', 'Status Sesi', 'Materi / Topik', 'Status Jurnal', 'Validator',
        ], null, 'A1');
        $detailSheet->getStyle('A1:I1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
        ]);

        $journals = TeacherJournal::query()
            ->where('kind', TeacherJournal::KIND_PERWALIAN)
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->with(['classGroup', 'teacher', 'validator'])
            ->orderBy('date')
            ->get();

        $dRow = 2;
        foreach ($journals as $i => $j) {
            $detailSheet->fromArray([
                $i + 1,
                $j->date?->format('Y-m-d'),
                "{$j->period_start}-{$j->period_end}",
                $j->classGroup?->name,
                $j->teacher?->name,
                SessionStatus::label($j->session_status),
                $j->topic,
                strtoupper($j->status),
                $j->validator?->name,
            ], null, "A{$dRow}");
            $dRow++;
        }

        foreach (range('A', 'I') as $col) {
            $detailSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $this->streamSpreadsheet(
            $spreadsheet,
            sprintf('monitoring-perwalian-%s_sd_%s.xlsx', $from->format('Y-m-d'), $to->format('Y-m-d'))
        );
    }

    public function cocurricular(Request $request, DashboardKpiService $kpiService): View
    {
        [$from, $to, $semester] = $this->resolveRange($request);
        $data = $kpiService->cocurricularPerformance($from, $to, $semester);

        return view('monitoring.cocurricular', [
            'from' => $from,
            'to' => $to,
            'semester' => $semester,
            'byFacilitator' => $data['by_facilitator'],
            'byActivity' => $data['by_activity'],
            'overdueSessions' => $data['overdue_without_journal'],
        ]);
    }

    public function exportCocurricular(Request $request, DashboardKpiService $kpiService): StreamedResponse
    {
        if (! $request->user()->hasRole(RoleSyncService::ROLE_WAKA_KURIKULUM)) {
            abort(403, 'Fitur export Excel monitoring kokurikuler khusus untuk Waka Kurikulum.');
        }

        [$from, $to, $semester] = $this->resolveRange($request);
        $data = $kpiService->cocurricularPerformance($from, $to, $semester);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Guru Kokurikuler');

        $sheet->setCellValue('A1', 'LAPORAN MONITORING KEGIATAN & JURNAL KOKURIKULER');
        $sheet->mergeCells('A1:J1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $sheet->setCellValue(
            'A2',
            sprintf(
                'Periode: %s s/d %s | Dicetak oleh: %s | Dicetak pada: %s WIB',
                $from->translatedFormat('d M Y'),
                $to->translatedFormat('d M Y'),
                $request->user()->name,
                now()->translatedFormat('d M Y H:i')
            )
        );
        $sheet->mergeCells('A2:J2');

        $sheet->fromArray([
            'No', 'NIP', 'Guru Pelaksana', 'Total Jurnal', 'Sebagai Wali Kelas', 'Sebagai Pendamping', 'Draf', 'Disahkan', 'Divalidasi', 'Dikembalikan',
        ], null, 'A4');
        $sheet->getStyle('A4:J4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
        ]);

        $rowNum = 5;
        foreach ($data['by_facilitator'] as $idx => $row) {
            $sheet->fromArray([
                $idx + 1,
                (string) ($row['teacher']?->employee_no ?? ''),
                $row['teacher']?->name ?? '—',
                $row['filled'],
                $row['wali_kelas'],
                $row['pendamping'],
                $row['draft'],
                $row['signed'],
                $row['validated'],
                $row['returned'],
            ], null, "A{$rowNum}");
            $rowNum++;
        }

        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Rincian Jurnal Kokurikuler per Guru
        $detailSheet = $spreadsheet->createSheet();
        $detailSheet->setTitle('Rincian Jurnal Kokurikuler');
        $detailSheet->fromArray([
            'No', 'Tanggal', 'Waktu', 'Judul Kegiatan', 'Jenis', 'Lokasi', 'Rombel', 'Guru Pelaksana', 'Peran', 'Status Jurnal', 'Validator',
        ], null, 'A1');
        $detailSheet->getStyle('A1:K1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
        ]);

        $journals = CocurricularJournal::query()
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->with(['teacher', 'validator'])
            ->orderBy('date')
            ->orderBy('starts_at')
            ->get();

        $dRow = 2;
        foreach ($journals as $i => $j) {
            $detailSheet->fromArray([
                $i + 1,
                $j->date?->format('Y-m-d'),
                substr((string) $j->starts_at, 0, 5) . '-' . substr((string) $j->ends_at, 0, 5),
                $j->title,
                CocurricularSession::MODES[$j->mode] ?? $j->mode,
                $j->location ?: '—',
                implode(', ', $j->class_group_names ?? []),
                $j->teacher?->name,
                $j->facilitatorRoleLabel(),
                strtoupper($j->status),
                $j->validator?->name,
            ], null, "A{$dRow}");
            $dRow++;
        }

        foreach (range('A', 'K') as $col) {
            $detailSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $this->streamSpreadsheet(
            $spreadsheet,
            sprintf('monitoring-kokurikuler-%s_sd_%s.xlsx', $from->format('Y-m-d'), $to->format('Y-m-d'))
        );
    }

    private function streamSpreadsheet(Spreadsheet $spreadsheet, string $fileName): StreamedResponse
    {
        $ts = now()->getTimestamp();
        $spreadsheet->getProperties()
            ->setCreated($ts)
            ->setModified($ts);

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: ?Semester}
     */
    private function resolveRange(Request $request): array
    {
        $semester = Semester::current();
        $from = Carbon::parse($request->query('from', now()->startOfMonth()->toDateString()));
        $to = Carbon::parse($request->query('to', now()->toDateString()));
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to, $semester];
    }
}
