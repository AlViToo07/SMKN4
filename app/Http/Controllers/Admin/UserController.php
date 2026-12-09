<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\User;
use App\Services\RoleSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()->with(['roles', 'teacher'])->orderBy('name')->paginate(25),
            'unlinkedTeachers' => Teacher::query()->whereNull('user_id')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, RoleSyncService $roleSync): RedirectResponse
    {
        $roleSync->ensureRolesExist();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'manual_roles' => ['nullable', 'array'],
            'manual_roles.*' => ['in:admin,waka_kepsek'],
            'teacher_id' => ['nullable', 'exists:teachers,id'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        foreach ($validated['manual_roles'] ?? [] as $role) {
            $user->assignRole($role);
        }

        if (! empty($validated['teacher_id'])) {
            Teacher::whereKey($validated['teacher_id'])->update(['user_id' => $user->id]);
            $roleSync->syncUserAutoRoles($user);
        }

        return back()->with('success', 'Akun pengguna berhasil dibuat.');
    }

    public function update(Request $request, User $user, RoleSyncService $roleSync): RedirectResponse
    {
        $roleSync->ensureRolesExist();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'is_active' => ['nullable', 'boolean'],
            'manual_roles' => ['nullable', 'array'],
            'manual_roles.*' => ['in:admin,waka_kepsek'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => $request->boolean('is_active'),
        ]);

        $manualRoles = $validated['manual_roles'] ?? [];
        foreach ([RoleSyncService::ROLE_ADMIN, RoleSyncService::ROLE_WAKA_KEPSEK] as $manualRole) {
            if (in_array($manualRole, $manualRoles, true)) {
                if (! $user->hasRole($manualRole)) {
                    $user->assignRole($manualRole);
                }
            } else {
                if ($user->hasRole($manualRole)) {
                    $user->removeRole($manualRole);
                }
            }
        }

        $roleSync->syncUserAutoRoles($user);

        return back()->with('success', 'Akun dan peran pengguna berhasil diperbarui.');
    }
}
