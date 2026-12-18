<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Holiday;
use App\Models\Program;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcademicStructureController extends Controller
{
    public function index(Request $request): View
    {
        $holidaySemesterId = $request->query('holiday_semester_id');

        return view('admin.academic.index', [
            'academicYears' => AcademicYear::query()->with('semesters')->orderByDesc('starts_on')->get(),
            'programs' => Program::query()->orderBy('code')->get(),
            'trashedPrograms' => Program::onlyTrashed()->orderBy('code')->get(),
            'holidays' => Holiday::query()
                ->when($holidaySemesterId, fn ($q) => $q->where('semester_id', (int) $holidaySemesterId))
                ->with('semester.academicYear')
                ->orderByDesc('date')
                ->paginate(20)
                ->withQueryString(),
            'holidaySemesterId' => $holidaySemesterId,
            'semesters' => Semester::query()->with('academicYear')->orderByDesc('starts_on')->get(),
            'holidayTypes' => Holiday::TYPES,
        ]);
    }

    public function storeAcademicYear(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:20', 'unique:academic_years,name'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'is_current' => ['nullable', 'boolean'],
        ]);

        AcademicYear::query()->create([
            'name' => $validated['name'],
            'starts_on' => $validated['starts_on'],
            'ends_on' => $validated['ends_on'],
            'is_current' => (bool) ($validated['is_current'] ?? false),
        ]);

        return back()->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function updateAcademicYear(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:20', Rule::unique('academic_years', 'name')->ignore($academicYear->id)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
        ]);

        $academicYear->update([
            'name' => $validated['name'],
            'starts_on' => $validated['starts_on'],
            'ends_on' => $validated['ends_on'],
        ]);

        return back()->with('success', "Tahun ajaran {$academicYear->name} berhasil diperbarui.");
    }

    public function setCurrentAcademicYear(AcademicYear $academicYear): RedirectResponse
    {
        $academicYear->update(['is_current' => true]);

        return back()->with('success', "Tahun ajaran {$academicYear->name} ditetapkan sebagai tahun ajaran aktif.");
    }

    public function storeSemester(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'name' => ['required', 'in:Ganjil,Genap'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'is_current' => ['nullable', 'boolean'],
        ]);

        Semester::query()->updateOrCreate(
            [
                'academic_year_id' => $validated['academic_year_id'],
                'name' => $validated['name'],
            ],
            [
                'starts_on' => $validated['starts_on'],
                'ends_on' => $validated['ends_on'],
                'is_current' => (bool) ($validated['is_current'] ?? false),
            ]
        );

        return back()->with('success', 'Semester berhasil disimpan.');
    }

    public function updateSemester(Request $request, Semester $semester): RedirectResponse
    {
        $validated = $request->validate([
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
        ]);

        $semester->update([
            'starts_on' => $validated['starts_on'],
            'ends_on' => $validated['ends_on'],
        ]);

        return back()->with('success', "Rentang tanggal Semester {$semester->name} berhasil diperbarui.");
    }

    public function setCurrentSemester(Semester $semester): RedirectResponse
    {
        $semester->update(['is_current' => true]);

        return back()->with('success', "Semester {$semester->name} ditetapkan sebagai semester aktif.");
    }

    public function storeProgram(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:programs,code'],
            'name' => ['required', 'string', 'max:150'],
        ]);

        Program::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'active' => true,
        ]);

        return back()->with('success', 'Program keahlian berhasil ditambahkan.');
    }

    public function destroyProgram(Program $program): RedirectResponse
    {
        $program->delete();

        return back()->with('success', 'Program keahlian berhasil dihapus (soft delete).');
    }

    public function restoreProgram(int $programId): RedirectResponse
    {
        $program = Program::onlyTrashed()->findOrFail($programId);
        $program->restore();

        return back()->with('success', "Program keahlian {$program->code} berhasil dipulihkan.");
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'semester_id' => ['required', 'exists:semesters,id'],
            'date' => ['required', 'date'],
            'type' => ['required', 'in:libur,ujian,kegiatan'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        Holiday::query()->updateOrCreate(
            [
                'semester_id' => $validated['semester_id'],
                'date' => $validated['date'],
            ],
            [
                'type' => $validated['type'],
                'note' => $validated['note'] ?? null,
            ]
        );

        return back()->with('success', 'Hari efektif/libur berhasil disimpan.');
    }

    public function destroyHoliday(Holiday $holiday): RedirectResponse
    {
        $holiday->delete();

        return back()->with('success', 'Hari libur berhasil dihapus.');
    }
}
