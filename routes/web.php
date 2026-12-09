<?php

use App\Http\Controllers\Admin\AcademicStructureController;
use App\Http\Controllers\Admin\ClassGroupController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CorrectionRequestController;
use App\Http\Controllers\DailyAttendanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SignoffLogController;
use App\Http\Controllers\TeacherJournalController;
use App\Http\Controllers\WeeklyAttendanceReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route('dashboard')
    : redirect()->route('login'));

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Absensi Harian
    Route::prefix('attendance')->name('attendance.')->group(function (): void {
        Route::get('/daily', [DailyAttendanceController::class, 'index'])->name('daily.index');
        Route::get('/daily/{classGroup}', [DailyAttendanceController::class, 'show'])->name('daily.show');
        Route::post('/daily/{dailyAttendance}/save', [DailyAttendanceController::class, 'save'])->name('daily.save');
        Route::post('/daily/{dailyAttendance}/sign', [DailyAttendanceController::class, 'sign'])->name('daily.sign');
        Route::post('/daily/{dailyAttendance}/override-responsible', [DailyAttendanceController::class, 'overrideResponsible'])
            ->middleware('role:admin|waka_kepsek')
            ->name('daily.override-responsible');

        // Rekap & Cek Silang Mingguan Wali Kelas
        Route::get('/weekly', [WeeklyAttendanceReviewController::class, 'index'])
            ->middleware('role:wali_kelas|waka_kepsek|admin')
            ->name('weekly.index');
        Route::post('/weekly/{weeklyReview}/decide', [WeeklyAttendanceReviewController::class, 'decide'])
            ->middleware('role:wali_kelas|waka_kepsek|admin')
            ->name('weekly.decide');

        Route::get('/recap', [WeeklyAttendanceReviewController::class, 'semesterRecap'])->name('recap');
    });

    // Jurnal Pembelajaran Guru & Validasi Waka/Admin
    Route::prefix('journals')->name('journals.')->group(function (): void {
        Route::get('/', [TeacherJournalController::class, 'index'])->name('index');
        Route::get('/create', [TeacherJournalController::class, 'create'])
            ->middleware('role:guru')
            ->name('create');
        Route::post('/', [TeacherJournalController::class, 'store'])
            ->middleware('role:guru')
            ->name('store');
        Route::get('/validation', [TeacherJournalController::class, 'validationQueue'])
            ->middleware('role:waka_kepsek|admin')
            ->name('validation');
        Route::post('/{journal}/validate', [TeacherJournalController::class, 'validateDecision'])
            ->middleware('role:waka_kepsek|admin')
            ->name('validate');
        Route::get('/schedule/{schedule}', [TeacherJournalController::class, 'edit'])->name('edit');
        Route::post('/schedule/{schedule}/save', [TeacherJournalController::class, 'save'])
            ->middleware('role:guru')
            ->name('save');
        Route::get('/{journal}', [TeacherJournalController::class, 'show'])->name('show');
        Route::put('/{journal}', [TeacherJournalController::class, 'update'])
            ->middleware('role:guru')
            ->name('update');
        Route::post('/{journal}/sign', [TeacherJournalController::class, 'sign'])
            ->middleware('role:guru')
            ->name('sign');
    });

    // Permintaan Koreksi
    Route::prefix('corrections')->name('corrections.')->group(function (): void {
        Route::get('/', [CorrectionRequestController::class, 'index'])->name('index');
        Route::post('/', [CorrectionRequestController::class, 'store'])->name('store');
        Route::post('/{correctionRequest}/decide', [CorrectionRequestController::class, 'decide'])
            ->middleware('role:waka_kepsek|admin')
            ->name('decide');
    });

    // Log Pengesahan & Activity Log
    Route::get('/logs', [SignoffLogController::class, 'index'])
        ->middleware('role:waka_kepsek|admin')
        ->name('logs.index');

    // Administrasi Master Data & Import Excel
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/academic', [AcademicStructureController::class, 'index'])->name('academic.index');
        Route::post('/academic/years', [AcademicStructureController::class, 'storeAcademicYear'])->name('academic.years.store');
        Route::post('/academic/years/{academicYear}/current', [AcademicStructureController::class, 'setCurrentAcademicYear'])->name('academic.years.current');
        Route::post('/academic/semesters', [AcademicStructureController::class, 'storeSemester'])->name('academic.semesters.store');
        Route::post('/academic/semesters/{semester}/current', [AcademicStructureController::class, 'setCurrentSemester'])->name('academic.semesters.current');
        Route::post('/academic/programs', [AcademicStructureController::class, 'storeProgram'])->name('academic.programs.store');
        Route::delete('/academic/programs/{program}', [AcademicStructureController::class, 'destroyProgram'])->name('academic.programs.destroy');
        Route::post('/academic/holidays', [AcademicStructureController::class, 'storeHoliday'])->name('academic.holidays.store');
        Route::delete('/academic/holidays/{holiday}', [AcademicStructureController::class, 'destroyHoliday'])->name('academic.holidays.destroy');

        Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store');
        Route::put('/teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
        Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');

        Route::get('/class-groups', [ClassGroupController::class, 'index'])->name('class-groups.index');
        Route::post('/class-groups', [ClassGroupController::class, 'store'])->name('class-groups.store');
        Route::put('/class-groups/{classGroup}', [ClassGroupController::class, 'update'])->name('class-groups.update');
        Route::delete('/class-groups/{classGroup}', [ClassGroupController::class, 'destroy'])->name('class-groups.destroy');

        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::post('/students', [StudentController::class, 'store'])->name('students.store');
        Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::delete('/students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');

        Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
        Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
        Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');

        Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
        Route::post('/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
        Route::put('/schedules/{schedule}', [ScheduleController::class, 'update'])->name('schedules.update');
        Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');

        Route::get('/imports', [ImportController::class, 'index'])->name('imports.index');
        Route::get('/imports/template/{type}', [ImportController::class, 'template'])->name('imports.template');
        Route::post('/imports/upload', [ImportController::class, 'upload'])->name('imports.upload');
        Route::get('/imports/{importBatch}', [ImportController::class, 'show'])->name('imports.show');
        Route::post('/imports/{importBatch}/confirm', [ImportController::class, 'confirm'])->name('imports.confirm');
        Route::post('/imports/{importBatch}/cancel', [ImportController::class, 'cancel'])->name('imports.cancel');
    });
});
