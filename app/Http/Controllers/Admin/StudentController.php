<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassGroup;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $classGroupId = $request->query('class_group_id');

        $students = Student::query()
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('student_no', 'like', "%{$search}%");
            }))
            ->when($classGroupId, fn ($q) => $q->where('class_group_id', $classGroupId))
            ->with('classGroup')
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        $classGroups = ClassGroup::query()->where('active', true)->orderBy('grade')->orderBy('name')->get();

        return view('admin.students.index', [
            'students' => $students,
            'classGroups' => $classGroups,
            'search' => $search,
            'selectedClassGroupId' => $classGroupId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'class_group_id' => ['required', 'exists:class_groups,id'],
            'student_no' => ['required', 'string', 'max:50', 'unique:students,student_no'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
        ]);

        Student::query()->create([
            'class_group_id' => $validated['class_group_id'],
            'student_no' => $validated['student_no'],
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'active' => true,
        ]);

        return back()->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'class_group_id' => ['required', 'exists:class_groups,id'],
            'student_no' => ['required', 'string', 'max:50', Rule::unique('students', 'student_no')->ignore($student->id)],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'active' => ['nullable', 'boolean'],
        ]);

        $student->update([
            'class_group_id' => $validated['class_group_id'],
            'student_no' => $validated['student_no'],
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'active' => $request->boolean('active'),
        ]);

        return back()->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return back()->with('success', 'Data siswa berhasil dihapus (soft delete).');
    }
}
