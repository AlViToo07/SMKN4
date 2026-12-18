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
        $kindFilter = $request->query('kind');
        $onlyWithoutTeacher = $request->boolean('without_teacher');

        $schedules = Schedule::query()
            ->when($semesterId, fn ($q) => $q->where('semester_id', $semesterId))
            ->when($classGroupId, fn ($q) => $q->where('class_group_id', $classGroupId))
            ->when($kindFilter && array_key_exists($kindFilter, Schedule::KINDS), fn ($q) => $q->where('kind', $kindFilter))
            ->when($onlyWithoutTeacher, fn ($q) => $q->whereNull('teacher_id'))
            ->with(['semester.academicYear', 'classGroup.homeroomTeacher', 'subject', 'teacher', 'replacedScheduleWithTrashed.subject'])
            ->orderBy('day_of_week')
            ->orderBy('period_start')
            ->paginate(40)
            ->withQueryString();

        $pelajaranSchedules = $semesterId
            ? Schedule::query()
                ->where('semester_id', $semesterId)
                ->where('kind', Schedule::KIND_PELAJARAN)
                ->where('active', true)
                ->with(['classGroup', 'subject', 'teacher'])
                ->orderBy('class_group_id')
                ->orderBy('day_of_week')
                ->orderBy('period_start')
                ->get()
            : collect();

        $needsReviewCount = Schedule::query()
            ->when($semesterId, fn ($q) => $q->where('semester_id', $semesterId))
            ->where('kind', Schedule::KIND_PERWALIAN)
            ->where('active', true)
            ->whereNotNull('replaces_schedule_id')
            ->with('replacedScheduleWithTrashed')
            ->get()
            ->filter(fn (Schedule $s) => $s->needsReplacementReview())
            ->count();

        return view('admin.schedules.index', [
            'schedules' => $schedules,
            'trashedSchedules' => Schedule::onlyTrashed()
                ->when($semesterId, fn ($q) => $q->where('semester_id', $semesterId))
                ->with(['classGroup', 'subject', 'teacher'])
                ->orderByDesc('deleted_at')
                ->limit(30)
                ->get(),
            'semesters' => $semesters,
            'selectedSemesterId' => $semesterId,
            'selectedClassGroupId' => $classGroupId,
            'selectedKind' => $kindFilter,
            'onlyWithoutTeacher' => $onlyWithoutTeacher,
            'classGroups' => ClassGroup::query()->where('active', true)->with('homeroomTeacher')->orderBy('grade')->orderBy('name')->get(),
            'subjects' => Subject::query()->where('active', true)->with('program')->orderBy('grade')->orderBy('name')->get(),
            'teachers' => Teacher::query()->where('active', true)->orderBy('name')->get(),
            'pelajaranSchedules' => $pelajaranSchedules,
            'needsReviewCount' => $needsReviewCount,
            'kinds' => Schedule::KINDS,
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
            'kind' => ['nullable', 'in:pelajaran,perwalian'],
            'recurrence_weeks' => ['nullable', 'in:1,2'],
            'anchor_date' => ['nullable', 'date'],
            'replaces_schedule_id' => ['nullable', 'exists:schedules,id'],
            'day_of_week' => ['required', 'integer', 'between:1,5'],
            'period_start' => ['required', 'integer', 'min:1', 'max:15'],
            'period_end' => ['required', 'integer', 'min:1', 'max:15', 'gte:period_start'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'room' => ['nullable', 'string', 'max:100'],
        ]);

        $kind = $validated['kind'] ?? Schedule::KIND_PELAJARAN;
        $recurrenceWeeks = $kind === Schedule::KIND_PERWALIAN
            ? 2
            : (int) ($validated['recurrence_weeks'] ?? 1);

        $payload = [
            'semester_id' => (int) $validated['semester_id'],
            'class_group_id' => (int) $validated['class_group_id'],
            'subject_id' => (int) $validated['subject_id'],
            'teacher_id' => ! empty($validated['teacher_id']) ? (int) $validated['teacher_id'] : null,
            'kind' => $kind,
            'recurrence_weeks' => $recurrenceWeeks,
            'anchor_date' => $validated['anchor_date'] ?? null,
            'replaces_schedule_id' => ! empty($validated['replaces_schedule_id']) ? (int) $validated['replaces_schedule_id'] : null,
            'day_of_week' => (int) $validated['day_of_week'],
            'period_start' => (int) $validated['period_start'],
            'period_end' => (int) $validated['period_end'],
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'],
            'room' => $validated['room'] ?: null,
            'active' => true,
        ];

        $warnings = DB::transaction(function () use ($payload, $conflictService): array {
            $warnings = $conflictService->validateOrFail($payload);

            Schedule::query()->create($payload);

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
            'subject_id' => ['sometimes', 'required', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'exists:teachers,id'],
            'day_of_week' => ['sometimes', 'required', 'integer', 'between:1,5'],
            'period_start' => ['sometimes', 'required', 'integer', 'min:1', 'max:15'],
            'period_end' => ['sometimes', 'required', 'integer', 'min:1', 'max:15', 'gte:period_start'],
            'starts_at' => ['sometimes', 'required', 'date_format:H:i'],
            'ends_at' => ['sometimes', 'required', 'date_format:H:i', 'after:starts_at'],
            'room' => ['nullable', 'string', 'max:100'],
            'active' => ['nullable', 'boolean'],
            'recurrence_weeks' => ['nullable', 'in:1,2'],
            'anchor_date' => ['nullable', 'date'],
            'replaces_schedule_id' => ['nullable', 'exists:schedules,id'],
        ]);

        $payload = [
            'semester_id' => $schedule->semester_id,
            'class_group_id' => $schedule->class_group_id,
            'subject_id' => array_key_exists('subject_id', $validated) ? (int) $validated['subject_id'] : $schedule->subject_id,
            'teacher_id' => ! empty($validated['teacher_id']) ? (int) $validated['teacher_id'] : null,
            'kind' => $schedule->kind ?? Schedule::KIND_PELAJARAN,
            'recurrence_weeks' => $request->has('recurrence_weeks')
                ? (int) $validated['recurrence_weeks']
                : (int) ($schedule->recurrence_weeks ?: 1),
            'anchor_date' => $request->has('anchor_date')
                ? ($validated['anchor_date'] ?: null)
                : $schedule->anchor_date?->toDateString(),
            'replaces_schedule_id' => $request->has('replaces_schedule_id')
                ? ($validated['replaces_schedule_id'] ? (int) $validated['replaces_schedule_id'] : null)
                : $schedule->replaces_schedule_id,
            'day_of_week' => array_key_exists('day_of_week', $validated) ? (int) $validated['day_of_week'] : $schedule->day_of_week,
            'period_start' => array_key_exists('period_start', $validated) ? (int) $validated['period_start'] : $schedule->period_start,
            'period_end' => array_key_exists('period_end', $validated) ? (int) $validated['period_end'] : $schedule->period_end,
            'starts_at' => $validated['starts_at'] ?? $schedule->starts_at,
            'ends_at' => $validated['ends_at'] ?? $schedule->ends_at,
            'room' => $validated['room'] ?: null,
            'active' => $request->has('active') ? $request->boolean('active') : $schedule->active,
        ];

        $warnings = DB::transaction(function () use ($schedule, $payload, $conflictService): array {
            $warnings = $conflictService->validateOrFail($payload, $schedule->id);
            $schedule->update([
                'subject_id' => $payload['subject_id'],
                'teacher_id' => $payload['teacher_id'],
                'day_of_week' => $payload['day_of_week'],
                'period_start' => $payload['period_start'],
                'period_end' => $payload['period_end'],
                'starts_at' => $payload['starts_at'],
                'ends_at' => $payload['ends_at'],
                'room' => $payload['room'],
                'active' => $payload['active'],
                'recurrence_weeks' => $payload['recurrence_weeks'],
                'anchor_date' => $payload['anchor_date'],
                'replaces_schedule_id' => $payload['replaces_schedule_id'],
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

    public function restore(int $scheduleId): RedirectResponse
    {
        $schedule = Schedule::onlyTrashed()->findOrFail($scheduleId);
        $schedule->restore();

        return back()->with('success', 'Jadwal blok berhasil dipulihkan.');
    }
}
