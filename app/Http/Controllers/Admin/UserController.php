<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\User;
use App\Services\RoleSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('teacher', fn ($tq) => $tq->where('employee_no', 'like', "%{$search}%"));
                });
            })
            ->with(['roles', 'teacher'])
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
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
            'manual_roles.*' => ['in:admin,waka_kurikulum,kepsek'],
            'teacher_id' => ['nullable', 'exists:teachers,id'],
        ]);

        $manualRoles = $validated['manual_roles'] ?? [];
        if (! empty($validated['teacher_id']) && in_array(RoleSyncService::ROLE_ADMIN, $manualRoles, true)) {
            throw ValidationException::withMessages([
                'manual_roles' => 'Peran Admin tidak dapat digabung dengan profil Guru (Pemisahan Peran Pasal I).',
            ]);
        }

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
            'manual_roles.*' => ['in:admin,waka_kurikulum,kepsek'],
        ]);

        $manualRoles = $validated['manual_roles'] ?? [];
        if (
            in_array(RoleSyncService::ROLE_ADMIN, $manualRoles, true)
            && $user->teacher()->whereNull('deleted_at')->exists()
        ) {
            throw ValidationException::withMessages([
                'manual_roles' => 'Akun yang terhubung ke profil Guru tidak dapat diberi peran Admin (Pemisahan Peran Pasal I).',
            ]);
        }

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => $request->boolean('is_active'),
        ]);

        foreach (RoleSyncService::MANUAL_ROLES as $manualRole) {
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

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
            'reset_user_id' => ['nullable', 'integer'],
        ], [
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['new_password']),
            'remember_token' => Str::random(60),
        ])->save();

        if ((int) $user->id !== (int) $request->user()?->id && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        activity()
            ->causedBy($request->user())
            ->performedOn($user)
            ->log("Admin mereset kata sandi akun {$user->name} ({$user->email})");

        return back()->with(
            'success',
            "Kata sandi akun {$user->name} ({$user->email}) berhasil diubah. Sampaikan kata sandi baru tersebut kepada pemilik akun."
        );
    }
}
