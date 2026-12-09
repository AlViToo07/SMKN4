<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassGroup;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\ScheduleConflictService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $semesters = Semester::query()->with('academicYear')->orderByDesc('starts_on')->get();
        $semesterId = (int) $request->query('semester_id', Semester::current()?->id ?? $semesters->first()?->id ?? 0);
        $classGroupId = $request->query('class_group_id');
        $onlyWithoutTeacher = $request->boolean('without_teacher');

        $schedules = Schedule::query()
            ->when($semesterId, fn ($q) => $q->where('semester_id', $semesterId))
            ->when($classGroupId, fn ($q) => $q->where('class_group_id', $classGroupId))
            ->when($onlyWithoutTeacher, fn ($q) => $q->whereNull('teacher_id'))
            ->with(['semester.academicYear', 'classGroup', 'subject', 'teacher'])
            ->orderBy('day_of_week')
            ->orderBy('period_start')
            ->paginate(40)
            ->withQueryString();

        return view('admin.schedules.index', [
            'schedules' => $schedules,
            'semesters' => $semesters,
            'selectedSemesterId' => $semesterId,
            'selectedClassGroupId' => $classGroupId,
            'onlyWithoutTeacher' => $onlyWithoutTeacher,
            'classGroups' => ClassGroup::query()->where('active', true)->orderBy('grade')->orderBy('name')->get(),
            'subjects' => Subject::query()->where('active', true)->with('program')->orderBy('grade')->orderBy('name')->get(),
            'teachers' => Teacher::query()->where('active', true)->orderBy('name')->get(),
            'dayNames' => Schedule::DAY_NAMES,
        ]);
    }

    public function store(Request $request, ScheduleConflictService $conflictService): RedirectResponse
    {
        $validated = $request->validate([
            'semester_id' => ['required', 'exists:semesters,id'],
            'class_group_id' => ['required', 'exists:class_groups,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'exists:teachers,id'],
            'day_of_week' => ['required', 'integer', 'between:1,5'],
            'period_start' => ['required', 'integer', 'min:1', 'max:15'],
            'period_end' => ['required', 'integer', 'min:1', 'max:15', 'gte:period_start'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'room' => ['nullable', 'string', 'max:100'],
        ]);

        $warnings = DB::transaction(function () use ($validated, $conflictService): array {
            $warnings = $conflictService->validateOrFail($validated);

            Schedule::query()->create([
                'semester_id' => $validated['semester_id'],
                'class_group_id' => $validated['class_group_id'],
                'subject_id' => $validated['subject_id'],
                'teacher_id' => $validated['teacher_id'] ?: null,
                'day_of_week' => (int) $validated['day_of_week'],
                'period_start' => (int) $validated['period_start'],
                'period_end' => (int) $validated['period_end'],
                'starts_at' => $validated['starts_at'],
                'ends_at' => $validated['ends_at'],
                'room' => $validated['room'] ?: null,
                'active' => true,
            ]);

            return $warnings;
        });

        $redirect = back()->with('success', 'Jadwal blok berhasil ditambahkan.');
        if ($warnings !== []) {
            $redirect->with('warning', implode(' ', $warnings));
        }

        return $redirect;
    }

    public function update(Request $request, Schedule $schedule, ScheduleConflictService $conflictService): RedirectResponse
    {
        $validated = $request->validate([
            'teacher_id' => ['nullable', 'exists:teachers,id'],
            'room' => ['nullable', 'string', 'max:100'],
            'active' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'semester_id' => $schedule->semester_id,
            'class_group_id' => $schedule->class_group_id,
            'teacher_id' => $validated['teacher_id'] ?: null,
            'day_of_week' => $schedule->day_of_week,
            'period_start' => $schedule->period_start,
            'period_end' => $schedule->period_end,
            'starts_at' => $schedule->starts_at,
            'ends_at' => $schedule->ends_at,
            'room' => $validated['room'] ?: null,
            'active' => $request->has('active') ? $request->boolean('active') : $schedule->active,
        ];

        $warnings = DB::transaction(function () use ($schedule, $payload, $conflictService): array {
            $warnings = $conflictService->validateOrFail($payload, $schedule->id);
            $schedule->update([
                'teacher_id' => $payload['teacher_id'],
                'room' => $payload['room'],
                'active' => $payload['active'],
            ]);

            return $warnings;
        });

        $redirect = back()->with('success', 'Jadwal blok berhasil diperbarui.');
        if ($warnings !== []) {
            $redirect->with('warning', implode(' ', $warnings));
        }

        return $redirect;
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return back()->with('success', 'Jadwal blok berhasil dihapus (soft delete).');
    }
}
