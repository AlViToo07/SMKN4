<?php

namespace App\Observers;

use App\Models\ClassGroup;
use App\Models\Teacher;
use App\Services\RoleSyncService;

class ClassGroupObserver
{
    public function __construct(private readonly RoleSyncService $roleSync)
    {
    }

    public function saved(ClassGroup $classGroup): void
    {
        $originalTeacherId = $classGroup->getOriginal('homeroom_teacher_id');

        if ($originalTeacherId && $originalTeacherId !== $classGroup->homeroom_teacher_id) {
            $this->roleSync->syncForTeacher(Teacher::withTrashed()->find($originalTeacherId));
        }

        if ($classGroup->homeroom_teacher_id) {
            $this->roleSync->syncForTeacher(Teacher::withTrashed()->find($classGroup->homeroom_teacher_id));
        }
    }

    public function deleted(ClassGroup $classGroup): void
    {
        if ($classGroup->homeroom_teacher_id) {
            $this->roleSync->syncForTeacher(Teacher::withTrashed()->find($classGroup->homeroom_teacher_id));
        }
    }

    public function restored(ClassGroup $classGroup): void
    {
        if ($classGroup->homeroom_teacher_id) {
            $this->roleSync->syncForTeacher(Teacher::withTrashed()->find($classGroup->homeroom_teacher_id));
        }
    }
}
