<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Program;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassGroupController extends Controller
{
    public function index(): View
    {
        return view('admin.class-groups.index', [
            'classGroups' => ClassGroup::query()
                ->with(['program', 'academicYear', 'homeroomTeacher'])
                ->withCount('students')
                ->orderByDesc('academic_year_id')
                ->orderBy('grade')
                ->orderBy('name')
                ->paginate(36),
            'programs' => Program::query()->where('active', true)->orderBy('code')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('starts_on')->get(),
            'teachers' => Teacher::query()->where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'homeroom_teacher_id' => ['nullable', 'exists:teachers,id'],
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('class_groups', 'name')->where('academic_year_id', $request->input('academic_year_id')),
            ],
            'grade' => ['required', 'in:10,11,12'],
        ]);

        ClassGroup::query()->create([
            'program_id' => $validated['program_id'],
            'academic_year_id' => $validated['academic_year_id'],
            'homeroom_teacher_id' => $validated['homeroom_teacher_id'] ?: null,
            'name' => trim($validated['name']),
            'grade' => (int) $validated['grade'],
            'active' => true,
        ]);

        return back()->with('success', 'Rombel berhasil ditambahkan (role wali_kelas disinkronkan otomatis).');
    }

    public function update(Request $request, ClassGroup $classGroup): RedirectResponse
    {
        $validated = $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'homeroom_teacher_id' => ['nullable', 'exists:teachers,id'],
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('class_groups', 'name')
                    ->where('academic_year_id', $request->input('academic_year_id'))
                    ->ignore($classGroup->id),
            ],
            'grade' => ['required', 'in:10,11,12'],
            'active' => ['nullable', 'boolean'],
        ]);

        $classGroup->update([
            'program_id' => $validated['program_id'],
            'academic_year_id' => $validated['academic_year_id'],
            'homeroom_teacher_id' => $validated['homeroom_teacher_id'] ?: null,
            'name' => trim($validated['name']),
            'grade' => (int) $validated['grade'],
            'active' => $request->boolean('active'),
        ]);

        return back()->with('success', 'Data rombel berhasil diperbarui.');
    }

    public function destroy(ClassGroup $classGroup): RedirectResponse
    {
        $classGroup->delete();

        return back()->with('success', 'Rombel berhasil dihapus (soft delete).');
    }
}
