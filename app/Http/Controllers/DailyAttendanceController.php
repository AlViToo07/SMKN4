<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AttendanceRecord;
use App\Models\ClassGroup;
use App\Models\DailyAttendance;
use App\Models\Teacher;
use App\Services\DailyAttendanceService;
use App\Services\ResponsibleTeacherResolver;
use App\Services\RoleSyncService;
use App\Services\SignoffService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DailyAttendanceController extends Controller
{
    public function index(Request $request, ResponsibleTeacherResolver $resolver): View
    {
        $date = Carbon::parse($request->query('date', now()->toDateString()));
        $currentYear = AcademicYear::current();

        $classGroups = ClassGroup::query()
            ->when($currentYear, fn ($q) => $q->where('academic_year_id', $currentYear->id))
            ->where('active', true)
            ->with(['program', 'homeroomTeacher'])
            ->orderBy('grade')
            ->orderBy('name')
            ->get();

        $existingByClass = DailyAttendance::query()
            ->whereDate('date', $date->toDateString())
            ->with('responsibleTeacher')
            ->withCount('records')
            ->get()
            ->keyBy('class_group_id');

        $rows = $classGroups->map(function (ClassGroup $cg) use ($date, $existingByClass, $resolver) {
            $attendance = $existingByClass->get($cg->id);
            $resolution = $resolver->resolve($cg, $date);

            return [
                'class_group' => $cg,
                'attendance' => $attendance,
                'resolution' => $resolution,
            ];
        });

        return view('attendance.daily.index', [
            'date' => $date,
            'rows' => $rows,
        ]);
    }

    public function show(
        Request $request,
        ClassGroup $classGroup,
        DailyAttendanceService $attendanceService,
        ResponsibleTeacherResolver $resolver
    ): View {
        $date = Carbon::parse($request->query('date', now()->toDateString()));
        $resolution = $resolver->resolve($classGroup, $date);

        $attendance = null;
        if ($resolution['is_effective_day']) {
            $attendance = $attendanceService->getOrCreateForDate($classGroup, $date);
            $attendance->load([
                'records' => fn ($q) => $q->join('students', 'students.id', '=', 'attendance_records.student_id')
                    ->orderBy('students.name')
                    ->select('attendance_records.*'),
                'records.student',
                'responsibleTeacher',
                'weeklyReview',
                'signoffLogs.user',
                'correctionRequests.requester',
            ]);
        }

        $teachers = Teacher::query()->where('active', true)->orderBy('name')->get();

        return view('attendance.daily.show', [
            'classGroup' => $classGroup->load(['program', 'homeroomTeacher']),
            'date' => $date,
            'resolution' => $resolution,
            'attendance' => $attendance,
            'statuses' => AttendanceRecord::STATUSES,
            'teachers' => $teachers,
        ]);
    }

    public function save(
        Request $request,
        DailyAttendance $dailyAttendance,
        DailyAttendanceService $attendanceService
    ): RedirectResponse {
        $user = $request->user();
        $this->authorizeAttendanceEdit($user, $dailyAttendance);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
            'records' => ['required', 'array'],
            'records.*.status' => ['required', 'in:H,I,S,A,D'],
            'records.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $attendanceService->saveRecords(
            $dailyAttendance,
            $validated['records'],
            $validated['note'] ?? null,
            $user
        );

        return back()->with('success', 'Data absensi harian berhasil disimpan.');
    }

    public function sign(
        Request $request,
        DailyAttendance $dailyAttendance,
        SignoffService $signoffService
    ): RedirectResponse {
        $user = $request->user();
        $this->authorizeAttendanceEdit($user, $dailyAttendance);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
            'on_behalf' => ['nullable', 'boolean'],
        ]);

        $onBehalf = (bool) ($validated['on_behalf'] ?? false);
        if (! $onBehalf && $dailyAttendance->responsible_teacher_id && $user->teacher?->id !== $dailyAttendance->responsible_teacher_id) {
            if ($user->hasAnyRole([RoleSyncService::ROLE_ADMIN, RoleSyncService::ROLE_WAKA_KEPSEK, RoleSyncService::ROLE_WALI_KELAS])) {
                $onBehalf = true;
            }
        }

        $signoffService->signDailyAttendance(
            $dailyAttendance,
            $user,
            $request->ip(),
            $validated['note'] ?? null,
            $onBehalf
        );

        return back()->with('success', 'Absensi harian telah disahkan dan tercatat di log pengesahan.');
    }

    public function overrideResponsible(
        Request $request,
        DailyAttendance $dailyAttendance,
        ResponsibleTeacherResolver $resolver
    ): RedirectResponse {
        if (! $request->user()->hasAnyRole([RoleSyncService::ROLE_ADMIN, RoleSyncService::ROLE_WAKA_KEPSEK])) {
            abort(403);
        }

        $validated = $request->validate([
            'responsible_teacher_id' => ['nullable', 'exists:teachers,id'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $teacher = ! empty($validated['responsible_teacher_id'])
            ? Teacher::find($validated['responsible_teacher_id'])
            : null;

        $resolver->overrideResponsibleTeacher(
            $dailyAttendance,
            $teacher,
            $request->user(),
            $validated['reason']
        );

        return back()->with('success', 'Penanggung jawab absensi berhasil diperbarui dan dicatat di activity log.');
    }

    private function authorizeAttendanceEdit($user, DailyAttendance $attendance): void
    {
        if ($user->hasAnyRole([RoleSyncService::ROLE_ADMIN, RoleSyncService::ROLE_WAKA_KEPSEK])) {
            return;
        }

        $teacherId = $user->teacher?->id;
        if (! $teacherId) {
            abort(403, 'Akun Anda tidak terhubung dengan profil guru.');
        }

        $isResponsible = $attendance->responsible_teacher_id === $teacherId;
        $isHomeroom = $attendance->classGroup?->homeroom_teacher_id === $teacherId;

        if (! $isResponsible && ! $isHomeroom) {
            abort(403, 'Anda bukan penanggung jawab absensi atau wali kelas rombel ini.');
        }
    }
}
