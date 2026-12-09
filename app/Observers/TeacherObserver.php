<?php

namespace App\Observers;

use App\Models\Teacher;
use App\Models\User;
use App\Services\RoleSyncService;

class TeacherObserver
{
    public function __construct(private readonly RoleSyncService $roleSync)
    {
    }

    public function saved(Teacher $teacher): void
    {
        $originalUserId = $teacher->getOriginal('user_id');

        if ($originalUserId && $originalUserId !== $teacher->user_id) {
            $this->roleSync->syncUserAutoRoles(User::find($originalUserId));
        }

        $this->roleSync->syncUserAutoRoles($teacher->user_id ? User::find($teacher->user_id) : null);
    }

    public function deleted(Teacher $teacher): void
    {
        if ($teacher->user_id) {
            $this->roleSync->syncUserAutoRoles(User::find($teacher->user_id));
        }
    }

    public function restored(Teacher $teacher): void
    {
        if ($teacher->user_id) {
            $this->roleSync->syncUserAutoRoles(User::find($teacher->user_id));
        }
    }
}
