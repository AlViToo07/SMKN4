<?php

namespace App\Providers;

use App\Models\CocurricularJournal;
use App\Models\CorrectionRequest;
use App\Models\Semester;
use App\Models\Teacher;
use App\Models\TeacherJournal;
use App\Observers\TeacherObserver;
use App\Services\RoleSyncService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        Relation::morphMap([
            'teacher_journal' => TeacherJournal::class,
            'cocurricular_journal' => CocurricularJournal::class,
        ]);

        Teacher::observe(TeacherObserver::class);

        View::composer('layouts.app', function ($view): void {
            $data = $view->getData();
            $shellSemester = $data['semester'] ?? ($data['kpi']['semester'] ?? null);
            if ($shellSemester instanceof Semester) {
                $shellSemester->loadMissing('academicYear');
            } else {
                $shellSemester = Semester::query()
                    ->with('academicYear')
                    ->where('is_current', true)
                    ->first();
            }

            $view->with('currentShellSemester', $shellSemester);

            if ($user = Auth::user()) {
                if (! array_key_exists('pendingValidations', $data)) {
                    $pendingValidations = $user->hasAnyRole(RoleSyncService::MONITOR_ROLES)
                        ? TeacherJournal::query()->where('status', TeacherJournal::STATUS_SIGNED)->count()
                            + CocurricularJournal::query()->where('status', CocurricularJournal::STATUS_SIGNED)->count()
                        : 0;
                    $view->with('pendingValidations', $pendingValidations);
                }

                if (! array_key_exists('pendingCorrections', $data)) {
                    $pendingCorrections = $user->hasRole(RoleSyncService::ROLE_WAKA_KURIKULUM)
                        ? CorrectionRequest::query()->where('status', CorrectionRequest::STATUS_PENDING)->count()
                        : 0;
                    $view->with('pendingCorrections', $pendingCorrections);
                }
            }
        });
    }
}
