<?php

namespace App\Providers;

use App\Models\Teacher;
use App\Models\TeacherJournal;
use App\Observers\TeacherObserver;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Relation::morphMap([
            'teacher_journal' => TeacherJournal::class,
        ]);

        Teacher::observe(TeacherObserver::class);
    }
}
