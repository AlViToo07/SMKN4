<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImportBatch;
use App\Services\ExcelImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    public function index(): View
    {
        return view('admin.imports.index', [
            'types' => ExcelImportService::typeDefinitions(),
            'batches' => ImportBatch::query()
                ->with('user')
                ->orderByDesc('created_at')
                ->paginate(15),
        ]);
    }

    public function template(string $type, ExcelImportService $importService): StreamedResponse
    {
        $spreadsheet = $importService->generateTemplateSpreadsheet($type);

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, "template-import-{$type}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function upload(Request $request, ExcelImportService $importService): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:' . implode(',', ImportBatch::TYPES)],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $batch = $importService->createPreviewBatch(
            $request->file('file'),
            $validated['type'],
            $request->user()
        );

        return redirect()
            ->route('admin.imports.show', $batch)
            ->with('success', "File berhasil diproses ke area staging ({$batch->valid_rows} valid, {$batch->error_rows} error).");
    }

    public function show(ImportBatch $importBatch): View
    {
        $importBatch->load('user');
        $rows = $importBatch->rows()->orderBy('row_no')->paginate(50);

        return view('admin.imports.show', [
            'batch' => $importBatch,
            'rows' => $rows,
            'typeInfo' => ExcelImportService::typeDefinitions()[$importBatch->type] ?? null,
        ]);
    }

    public function confirm(Request $request, ImportBatch $importBatch, ExcelImportService $importService): RedirectResponse
    {
        $importService->confirmBatch($importBatch, $request->user());

        return redirect()
            ->route('admin.imports.show', $importBatch)
            ->with('success', "Import {$importBatch->valid_rows} baris valid berhasil ditulis ke data master.");
    }

    public function cancel(ImportBatch $importBatch, ExcelImportService $importService): RedirectResponse
    {
        $importService->cancelBatch($importBatch);

        return redirect()
            ->route('admin.imports.show', $importBatch)
            ->with('success', 'Batch import dibatalkan tanpa mengubah data master.');
    }

    public function prune(): RedirectResponse
    {
        $deleted = ImportBatch::query()
            ->whereIn('status', [ImportBatch::STATUS_CANCELLED, ImportBatch::STATUS_FAILED])
            ->where('created_at', '<', now()->subDays(7))
            ->delete();

        return back()->with('success', "Berhasil membersihkan {$deleted} riwayat batch staging yang dibatalkan/gagal (> 7 hari).");
    }
}
