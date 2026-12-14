<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use App\Models\TeacherJournal;
use App\Services\DashboardKpiService;
use App\Services\RoleSyncService;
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

        // Sheet 1: Rekap Kinerja Guru
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Kinerja Guru');

        $semesterLabel = $semester
            ? $semester->academicYear->name . ' - ' . $semester->name
            : 'Belum ditetapkan';

        $sheet->setCellValue('A1', 'LAPORAN MONITORING KINERJA PENGISIAN JURNAL PEMBELAJARAN GURU');
        $sheet->mergeCells('A1:K1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $sheet->setCellValue(
            'A2',
            sprintf(
                'Semester: %s | Periode: %s s/d %s | Dicetak oleh: %s',
                $semesterLabel,
                $from->format('d M Y'),
                $to->format('d M Y'),
                $request->user()->name
            )
        );
        $sheet->mergeCells('A2:K2');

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
        ];
        $sheet->fromArray($headers, null, 'A4');
        $sheet->getStyle('A4:K4')->applyFromArray([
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
            ], null, "A{$rowNum}");

            foreach (array_keys($totals) as $key) {
                $totals[$key] += (int) $row[$key];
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
            ], null, "A{$rowNum}");
            $sheet->getStyle("A{$rowNum}:K{$rowNum}")->getFont()->setBold(true);
        }

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Rincian Jurnal pada Periode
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
        ];
        $detailSheet->fromArray($detailHeaders, null, 'A1');
        $detailSheet->getStyle('A1:M1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
        ]);

        $journals = TeacherJournal::query()
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->with(['classGroup.program', 'subject', 'teacher', 'validator'])
            ->orderBy('date')
            ->orderBy('period_start')
            ->get();

        $dRow = 2;
        foreach ($journals as $i => $j) {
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
                TeacherJournal::SESSION_STATUSES[$j->session_status] ?? $j->session_status,
                $j->topic,
                strtoupper($j->status),
                $j->validator?->name,
            ], null, "A{$dRow}");
            $dRow++;
        }

        foreach (range('A', 'M') as $col) {
            $detailSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        $fileName = sprintf(
            'monitoring-kinerja-guru-%s_sd_%s.xlsx',
            $from->format('Y-m-d'),
            $to->format('Y-m-d')
        );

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
