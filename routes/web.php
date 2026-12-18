<?php

use App\Http\Controllers\Admin\AcademicStructureController;
use App\Http\Controllers\Admin\ClassGroupController;
use App\Http\Controllers\Admin\CocurricularActivityController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\LoginBackgroundController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CocurricularController;
use App\Http\Controllers\CorrectionRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\ProfilePasswordController;
use App\Http\Controllers\SignoffLogController;
use App\Http\Controllers\TeacherJournalController;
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
    Route::get('/profile/password', [ProfilePasswordController::class, 'edit'])->name('profile.password.edit');
    Route::put('/profile/password', [ProfilePasswordController::class, 'update'])->name('profile.password.update');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Jurnal pembelajaran: guru mengisi, waka kurikulum & kepsek memantau dan memvalidasi.
    Route::prefix('journals')->name('journals.')->group(function (): void {
        Route::get('/', [TeacherJournalController::class, 'index'])->name('index');
        Route::get('/archive', [TeacherJournalController::class, 'archive'])
            ->middleware('role:guru|waka_kurikulum|kepsek')
            ->name('archive');
        Route::get('/archive/export', [TeacherJournalController::class, 'exportArchive'])
            ->middleware('role:waka_kurikulum')
            ->name('archive.export');
        Route::post('/mark-absent', [TeacherJournalController::class, 'markAbsent'])
            ->middleware('role:waka_kurikulum')
            ->name('mark-absent');
        Route::get('/create', [TeacherJournalController::class, 'create'])
            ->middleware('role:guru')
            ->name('create');
        Route::post('/', [TeacherJournalController::class, 'store'])
            ->middleware('role:guru')
            ->name('store');
        Route::get('/validation', [TeacherJournalController::class, 'validationQueue'])
            ->middleware('role:waka_kurikulum|kepsek')
            ->name('validation');
        Route::post('/{journal}/validate', [TeacherJournalController::class, 'validateDecision'])
            ->middleware('role:waka_kurikulum|kepsek')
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

    // Kokurikuler: Guru wali kelas / pendamping membuat & mengisi formulirnya masing-masing; Waka Kurikulum & Kepsek memantau & memvalidasi
    Route::prefix('cocurricular')->name('cocurricular.')->group(function (): void {
        Route::get('/', [CocurricularController::class, 'index'])
            ->middleware('role:guru|waka_kurikulum|kepsek')
            ->name('index');
        Route::get('/create', [CocurricularController::class, 'create'])
            ->middleware('role:guru')
            ->name('create');
        Route::post('/', [CocurricularController::class, 'store'])
            ->middleware('role:guru')
            ->name('store');
        Route::get('/journals/{journal}', [CocurricularController::class, 'showJournal'])
            ->middleware('role:guru|waka_kurikulum|kepsek')
            ->name('journals.show');
        Route::put('/journals/{journal}', [CocurricularController::class, 'updateJournal'])
            ->middleware('role:guru')
            ->name('journals.update');
        Route::post('/journals/{journal}/sign', [CocurricularController::class, 'signJournal'])
            ->middleware('role:guru')
            ->name('journal.sign');
        Route::post('/journals/{journal}/validate', [CocurricularController::class, 'validateJournal'])
            ->middleware('role:waka_kurikulum|kepsek')
            ->name('journal.validate');
        Route::post('/journals/{journal}/attachments', [CocurricularController::class, 'uploadAttachment'])
            ->middleware('role:guru')
            ->name('attachments.store');
        Route::delete('/attachments/{attachment}', [CocurricularController::class, 'deleteAttachment'])
            ->middleware('role:guru')
            ->name('attachments.destroy');
        Route::get('/attachments/{attachment}', [CocurricularController::class, 'downloadAttachment'])
            ->middleware('role:guru|waka_kurikulum|kepsek')
            ->name('attachments.download');
        Route::get('/{session}', [CocurricularController::class, 'showSession'])
            ->middleware('role:guru|waka_kurikulum|kepsek')
            ->name('show');
    });

    // Monitoring kinerja guru, perwalian, dan kokurikuler
    Route::get('/monitoring/teachers', [MonitoringController::class, 'teachers'])
        ->middleware('role:waka_kurikulum|kepsek')
        ->name('monitoring.teachers');
    Route::get('/monitoring/teachers/export', [MonitoringController::class, 'exportTeachers'])
        ->middleware('role:waka_kurikulum')
        ->name('monitoring.teachers.export');
    Route::get('/monitoring/perwalian', [MonitoringController::class, 'perwalian'])
        ->middleware('role:waka_kurikulum|kepsek')
        ->name('monitoring.perwalian');
    Route::get('/monitoring/perwalian/export', [MonitoringController::class, 'exportPerwalian'])
        ->middleware('role:waka_kurikulum')
        ->name('monitoring.perwalian.export');
    Route::get('/monitoring/cocurricular', [MonitoringController::class, 'cocurricular'])
        ->middleware('role:waka_kurikulum|kepsek')
        ->name('monitoring.cocurricular');
    Route::get('/monitoring/cocurricular/export', [MonitoringController::class, 'exportCocurricular'])
        ->middleware('role:waka_kurikulum')
        ->name('monitoring.cocurricular.export');

    // Permintaan koreksi jurnal oleh guru kepada Waka Kurikulum
    Route::prefix('corrections')->name('corrections.')->group(function (): void {
        Route::get('/', [CorrectionRequestController::class, 'index'])
            ->middleware('role:guru|waka_kurikulum|kepsek')
            ->name('index');
        Route::post('/', [CorrectionRequestController::class, 'store'])
            ->middleware('role:guru')
            ->name('store');
        Route::post('/{correctionRequest}/decide', [CorrectionRequestController::class, 'decide'])
            ->middleware('role:waka_kurikulum')
            ->name('decide');
    });

    // Log pengesahan & activity log
    Route::get('/logs', [SignoffLogController::class, 'index'])
        ->middleware('role:waka_kurikulum|kepsek|admin')
        ->name('logs.index');

    // Admin: master data & import Excel
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/academic', [AcademicStructureController::class, 'index'])->name('academic.index');
        Route::post('/academic/years', [AcademicStructureController::class, 'storeAcademicYear'])->name('academic.years.store');
        Route::put('/academic/years/{academicYear}', [AcademicStructureController::class, 'updateAcademicYear'])->name('academic.years.update');
        Route::post('/academic/years/{academicYear}/current', [AcademicStructureController::class, 'setCurrentAcademicYear'])->name('academic.years.current');
        Route::post('/academic/semesters', [AcademicStructureController::class, 'storeSemester'])->name('academic.semesters.store');
        Route::put('/academic/semesters/{semester}', [AcademicStructureController::class, 'updateSemester'])->name('academic.semesters.update');
        Route::post('/academic/semesters/{semester}/current', [AcademicStructureController::class, 'setCurrentSemester'])->name('academic.semesters.current');
        Route::post('/academic/programs', [AcademicStructureController::class, 'storeProgram'])->name('academic.programs.store');
        Route::delete('/academic/programs/{program}', [AcademicStructureController::class, 'destroyProgram'])->name('academic.programs.destroy');
        Route::post('/academic/programs/{programId}/restore', [AcademicStructureController::class, 'restoreProgram'])->name('academic.programs.restore');
        Route::post('/academic/holidays', [AcademicStructureController::class, 'storeHoliday'])->name('academic.holidays.store');
        Route::delete('/academic/holidays/{holiday}', [AcademicStructureController::class, 'destroyHoliday'])->name('academic.holidays.destroy');

        Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store');
        Route::put('/teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
        Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');
        Route::post('/teachers/{teacherId}/restore', [TeacherController::class, 'restore'])->name('teachers.restore');

        Route::get('/class-groups', [ClassGroupController::class, 'index'])->name('class-groups.index');
        Route::post('/class-groups', [ClassGroupController::class, 'store'])->name('class-groups.store');
        Route::put('/class-groups/{classGroup}', [ClassGroupController::class, 'update'])->name('class-groups.update');
        Route::delete('/class-groups/{classGroup}', [ClassGroupController::class, 'destroy'])->name('class-groups.destroy');
        Route::post('/class-groups/{classGroupId}/restore', [ClassGroupController::class, 'restore'])->name('class-groups.restore');

        Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
        Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
        Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
        Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');
        Route::post('/subjects/{subjectId}/restore', [SubjectController::class, 'restore'])->name('subjects.restore');

        Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
        Route::post('/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
        Route::put('/schedules/{schedule}', [ScheduleController::class, 'update'])->name('schedules.update');
        Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');
        Route::post('/schedules/{scheduleId}/restore', [ScheduleController::class, 'restore'])->name('schedules.restore');

        Route::get('/cocurricular-activities', [CocurricularActivityController::class, 'index'])->name('cocurricular-activities.index');
        Route::post('/cocurricular-activities', [CocurricularActivityController::class, 'store'])->name('cocurricular-activities.store');
        Route::put('/cocurricular-activities/{cocurricularActivity}', [CocurricularActivityController::class, 'update'])->name('cocurricular-activities.update');
        Route::delete('/cocurricular-activities/{cocurricularActivity}', [CocurricularActivityController::class, 'destroy'])->name('cocurricular-activities.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');

        Route::get('/login-backgrounds', [LoginBackgroundController::class, 'index'])->name('login-backgrounds.index');
        Route::post('/login-backgrounds', [LoginBackgroundController::class, 'store'])->name('login-backgrounds.store');
        Route::put('/login-backgrounds/{loginBackground}', [LoginBackgroundController::class, 'update'])->name('login-backgrounds.update');
        Route::delete('/login-backgrounds/{loginBackground}', [LoginBackgroundController::class, 'destroy'])->name('login-backgrounds.destroy');

        Route::get('/imports', [ImportController::class, 'index'])->name('imports.index');
        Route::get('/imports/template/{type}', [ImportController::class, 'template'])->name('imports.template');
        Route::post('/imports/upload', [ImportController::class, 'upload'])->name('imports.upload');
        Route::post('/imports/prune', [ImportController::class, 'prune'])->name('imports.prune');
        Route::get('/imports/{importBatch}', [ImportController::class, 'show'])->name('imports.show');
        Route::post('/imports/{importBatch}/confirm', [ImportController::class, 'confirm'])->name('imports.confirm');
        Route::post('/imports/{importBatch}/cancel', [ImportController::class, 'cancel'])->name('imports.cancel');
    });
});
