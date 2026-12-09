<?php

namespace App\Providers;

use App\Models\ClassGroup;
use App\Models\DailyAttendance;
use App\Models\Teacher;
use App\Models\TeacherJournal;
use App\Models\WeeklyAttendanceReview;
use App\Observers\ClassGroupObserver;
use App\Observers\TeacherObserver;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::morphMap([
            'daily_attendance' => DailyAttendance::class,
            'weekly_review' => WeeklyAttendanceReview::class,
            'teacher_journal' => TeacherJournal::class,
        ]);

        Teacher::observe(TeacherObserver::class);
        ClassGroup::observe(ClassGroupObserver::class);
    }
}
