<?php

namespace App\Services;

use App\Models\Teacher;
use App\Models\User;
use Spatie\Permission\Models\Role;

class RoleSyncService
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_GURU = 'guru';
    public const ROLE_WAKA_KURIKULUM = 'waka_kurikulum';
    public const ROLE_KEPSEK = 'kepsek';

    public const ALL_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_GURU,
        self::ROLE_WAKA_KURIKULUM,
        self::ROLE_KEPSEK,
    ];

    /** Peran yang memonitor dan memvalidasi jurnal guru. */
    public const MONITOR_ROLES = [
        self::ROLE_WAKA_KURIKULUM,
        self::ROLE_KEPSEK,
    ];

    /** Peran yang ditetapkan manual oleh admin. */
    public const MANUAL_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_WAKA_KURIKULUM,
        self::ROLE_KEPSEK,
    ];

    public function ensureRolesExist(): void
    {
        foreach (self::ALL_ROLES as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }
    }

    /** Role `guru` otomatis bila akun terhubung ke profil guru aktif. */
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

        $shouldBeGuru = $teacher && $teacher->active && ! $user->hasRole(self::ROLE_ADMIN);

        if ($shouldBeGuru && ! $user->hasRole(self::ROLE_GURU)) {
            $user->assignRole(self::ROLE_GURU);
        } elseif (! $shouldBeGuru && $user->hasRole(self::ROLE_GURU)) {
            $user->removeRole(self::ROLE_GURU);
        }
    }

    public function syncForTeacher(?Teacher $teacher): void
    {
        if ($teacher?->user_id) {
            $this->syncUserAutoRoles(User::find($teacher->user_id));
        }
    }
}
