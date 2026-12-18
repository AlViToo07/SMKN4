<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        return view('admin.subjects.index', [
            'subjects' => Subject::query()
                ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                ->with('program')
                ->orderBy('grade')
                ->orderBy('name')
                ->paginate(30)
                ->withQueryString(),
            'trashedSubjects' => Subject::onlyTrashed()->with('program')->orderBy('name')->get(),
            'search' => $search,
            'programs' => Program::query()->where('active', true)->orderBy('code')->get(),
            'groupTypes' => Subject::GROUP_TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'program_id' => ['nullable', 'exists:programs,id'],
            'name' => ['required', 'string', 'max:150'],
            'group_type' => ['required', 'in:umum,kejuruan,pilihan,mulok'],
            'grade' => ['required', 'in:10,11,12'],
        ]);

        $programId = $validated['program_id'] ?: null;
        $exists = Subject::query()
            ->where('name', trim($validated['name']))
            ->where('grade', (int) $validated['grade'])
            ->when($programId, fn ($q) => $q->where('program_id', $programId), fn ($q) => $q->whereNull('program_id'))
            ->exists();

        if ($exists) {
            return back()->withInput()->withErrors([
                'name' => 'Mata pelajaran dengan nama, program, dan tingkat yang sama sudah ada.',
            ]);
        }

        Subject::query()->create([
            'program_id' => $programId,
            'name' => trim($validated['name']),
            'group_type' => $validated['group_type'],
            'grade' => (int) $validated['grade'],
            'active' => true,
        ]);

        return back()->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function update(Request $request, Subject $subject): RedirectResponse
    {
        $validated = $request->validate([
            'program_id' => ['nullable', 'exists:programs,id'],
            'name' => ['required', 'string', 'max:150'],
            'group_type' => ['required', 'in:umum,kejuruan,pilihan,mulok,pembinaan'],
            'grade' => ['required', 'in:10,11,12'],
        ]);

        $programId = $validated['program_id'] ?: null;
        $exists = Subject::query()
            ->where('id', '!=', $subject->id)
            ->where('name', trim($validated['name']))
            ->where('grade', (int) $validated['grade'])
            ->when($programId, fn ($q) => $q->where('program_id', $programId), fn ($q) => $q->whereNull('program_id'))
            ->exists();

        if ($exists) {
            return back()->withInput()->withErrors([
                'name' => 'Mata pelajaran dengan nama, program, dan tingkat yang sama sudah ada.',
            ]);
        }

        $subject->update([
            'program_id' => $programId,
            'name' => trim($validated['name']),
            'group_type' => $validated['group_type'],
            'grade' => (int) $validated['grade'],
        ]);

        return back()->with('success', "Mata pelajaran {$subject->name} berhasil diperbarui.");
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        $subject->delete();

        return back()->with('success', 'Mata pelajaran berhasil dihapus (soft delete).');
    }

    public function restore(int $subjectId): RedirectResponse
    {
        $subject = Subject::onlyTrashed()->findOrFail($subjectId);
        $subject->restore();

        return back()->with('success', "Mata pelajaran {$subject->name} berhasil dipulihkan.");
    }
}
