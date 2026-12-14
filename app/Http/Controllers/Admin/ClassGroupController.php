<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Program;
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
                ->with(['program', 'academicYear'])
                ->orderByDesc('academic_year_id')
                ->orderBy('grade')
                ->orderBy('name')
                ->paginate(36),
            'programs' => Program::query()->where('active', true)->orderBy('code')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('starts_on')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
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
            'name' => trim($validated['name']),
            'grade' => (int) $validated['grade'],
            'active' => true,
        ]);

        return back()->with('success', 'Rombel berhasil ditambahkan.');
    }

    public function destroy(ClassGroup $classGroup): RedirectResponse
    {
        $classGroup->delete();

        return back()->with('success', 'Rombel berhasil dihapus (soft delete).');
    }
}
