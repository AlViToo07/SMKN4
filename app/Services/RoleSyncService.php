<?php

namespace App\Services;

use App\Models\ClassGroup;
use App\Models\Teacher;
use App\Models\User;
use Spatie\Permission\Models\Role;

class RoleSyncService
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_GURU = 'guru';
    public const ROLE_WALI_KELAS = 'wali_kelas';
    public const ROLE_WAKA_KEPSEK = 'waka_kepsek';

    public const ALL_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_GURU,
        self::ROLE_WALI_KELAS,
        self::ROLE_WAKA_KEPSEK,
    ];

    public function ensureRolesExist(): void
    {
        foreach (self::ALL_ROLES as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }
    }

    public function syncUserAutoRoles(?User $user): void
    {
        if (! $user) {
            return;
        }

        $this->ensureRolesExist();

        $teacher = Teacher::query()
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->first();

        if ($teacher && $teacher->active) {
            if (! $user->hasRole(self::ROLE_GURU)) {
                $user->assignRole(self::ROLE_GURU);
            }
        } else {
            if ($user->hasRole(self::ROLE_GURU)) {
                $user->removeRole(self::ROLE_GURU);
            }
        }

        $isHomeroom = false;
        if ($teacher && $teacher->active) {
            $isHomeroom = ClassGroup::query()
                ->where('homeroom_teacher_id', $teacher->id)
                ->where('active', true)
                ->whereNull('deleted_at')
                ->exists();
        }

        if ($isHomeroom) {
            if (! $user->hasRole(self::ROLE_WALI_KELAS)) {
                $user->assignRole(self::ROLE_WALI_KELAS);
            }
        } else {
            if ($user->hasRole(self::ROLE_WALI_KELAS)) {
                $user->removeRole(self::ROLE_WALI_KELAS);
            }
        }
    }

    public function syncForTeacher(?Teacher $teacher): void
    {
        if (! $teacher) {
            return;
        }

        if ($teacher->user_id) {
            $this->syncUserAutoRoles(User::find($teacher->user_id));
        }
    }
}
