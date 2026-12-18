<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassGroupController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        return view('admin.class-groups.index', [
            'classGroups' => ClassGroup::query()
                ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                ->with(['program', 'academicYear', 'homeroomTeacher'])
                ->orderByDesc('academic_year_id')
                ->orderBy('grade')
                ->orderBy('name')
                ->paginate(36)
                ->withQueryString(),
            'trashedClassGroups' => ClassGroup::onlyTrashed()
                ->with(['program', 'academicYear'])
                ->orderBy('name')
                ->get(),
            'search' => $search,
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
            'homeroom_teacher_id' => [
                'nullable',
                Rule::exists('teachers', 'id')->where('active', true),
            ],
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
            'homeroom_teacher_id' => $validated['homeroom_teacher_id'] ?? null,
            'name' => trim($validated['name']),
            'grade' => (int) $validated['grade'],
            'active' => true,
        ]);

        return back()->with('success', 'Rombel berhasil ditambahkan.');
    }

    public function update(Request $request, ClassGroup $classGroup): RedirectResponse
    {
        $academicYearId = $request->filled('academic_year_id')
            ? (int) $request->input('academic_year_id')
            : $classGroup->academic_year_id;

        $validated = $request->validate([
            'program_id' => ['sometimes', 'required', 'exists:programs,id'],
            'academic_year_id' => ['sometimes', 'required', 'exists:academic_years,id'],
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('class_groups', 'name')
                    ->where('academic_year_id', $academicYearId)
                    ->ignore($classGroup->id),
            ],
            'grade' => ['sometimes', 'required', 'in:10,11,12'],
            'active' => ['nullable', 'boolean'],
            'homeroom_teacher_id' => [
                'nullable',
                Rule::exists('teachers', 'id')->where('active', true),
            ],
        ]);

        $newTeacherId = $request->has('homeroom_teacher_id')
            ? (! empty($validated['homeroom_teacher_id']) ? (int) $validated['homeroom_teacher_id'] : null)
            : $classGroup->homeroom_teacher_id;
        $changed = $classGroup->homeroom_teacher_id !== $newTeacherId;

        $updateData = ['homeroom_teacher_id' => $newTeacherId];
        if (array_key_exists('program_id', $validated)) {
            $updateData['program_id'] = (int) $validated['program_id'];
        }
        if (array_key_exists('academic_year_id', $validated)) {
            $updateData['academic_year_id'] = (int) $validated['academic_year_id'];
        }
        if (array_key_exists('name', $validated)) {
            $updateData['name'] = trim($validated['name']);
        }
        if (array_key_exists('grade', $validated)) {
            $updateData['grade'] = (int) $validated['grade'];
        }
        if ($request->has('active_submitted')) {
            $updateData['active'] = $request->boolean('active');
        }

        $classGroup->update($updateData);

        $redirect = back()->with('success', 'Data rombel berhasil diperbarui.');

        if ($changed) {
            $hasPerwalianSchedule = Schedule::query()
                ->where('class_group_id', $classGroup->id)
                ->where('kind', Schedule::KIND_PERWALIAN)
                ->where('active', true)
                ->where(function ($q) use ($newTeacherId): void {
                    if ($newTeacherId === null) {
                        $q->whereNotNull('teacher_id');
                    } else {
                        $q->where('teacher_id', '!=', $newTeacherId)->orWhereNull('teacher_id');
                    }
                })
                ->exists();

            if ($hasPerwalianSchedule) {
                $redirect->with('warning', "Guru wali rombel {$classGroup->name} berubah. Periksa dan perbarui guru pengampu pada jadwal Perwalian terkait.");
            }
        }

        return $redirect;
    }

    public function destroy(ClassGroup $classGroup): RedirectResponse
    {
        $classGroup->delete();

        return back()->with('success', 'Rombel berhasil dihapus (soft delete).');
    }

    public function restore(int $classGroupId): RedirectResponse
    {
        $classGroup = ClassGroup::onlyTrashed()->findOrFail($classGroupId);
        $classGroup->restore();

        return back()->with('success', "Rombel {$classGroup->name} berhasil dipulihkan.");
    }
}
