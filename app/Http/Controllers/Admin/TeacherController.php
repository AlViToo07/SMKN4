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
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $teachers = Teacher::query()
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('employee_no', 'like', "%{$search}%");
            }))
            ->with('user')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $availableUsers = User::query()
            ->whereDoesntHave('teacher')
            ->whereDoesntHave('roles', fn ($rq) => $rq->where('name', RoleSyncService::ROLE_ADMIN))
            ->orderBy('name')
            ->get();

        return view('admin.teachers.index', [
            'teachers' => $teachers,
            'trashedTeachers' => Teacher::onlyTrashed()->orderBy('name')->get(),
            'availableUsers' => $availableUsers,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_no' => ['required', 'string', 'max:50', 'unique:teachers,employee_no'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'user_id' => ['nullable', 'exists:users,id', 'unique:teachers,user_id'],
            'create_account' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $userId = $validated['user_id'] ?? null;
        if ($userId) {
            $targetUser = User::query()->find($userId);
            if ($targetUser && $targetUser->hasRole(RoleSyncService::ROLE_ADMIN)) {
                throw ValidationException::withMessages([
                    'user_id' => 'Akun dengan peran Admin tidak dapat ditautkan ke profil guru (Pemisahan Peran Pasal I).',
                ]);
            }
        }

        if (! $userId && $request->boolean('create_account') && ! empty($validated['email'])) {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password'] ?: 'password123'),
                'is_active' => true,
            ]);
            $userId = $user->id;
        }

        Teacher::query()->create([
            'user_id' => $userId,
            'employee_no' => $validated['employee_no'],
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'active' => true,
        ]);

        return back()->with('success', 'Data guru berhasil ditambahkan (role guru disinkronkan otomatis bila terhubung akun).');
    }

    public function update(Request $request, Teacher $teacher): RedirectResponse
    {
        $validated = $request->validate([
            'employee_no' => ['required', 'string', 'max:50', Rule::unique('teachers', 'employee_no')->ignore($teacher->id)],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'user_id' => ['nullable', 'exists:users,id', Rule::unique('teachers', 'user_id')->ignore($teacher->id)],
            'active' => ['nullable', 'boolean'],
        ]);

        $userId = $validated['user_id'] ?: null;
        if ($userId) {
            $targetUser = User::query()->find($userId);
            if ($targetUser && $targetUser->hasRole(RoleSyncService::ROLE_ADMIN)) {
                throw ValidationException::withMessages([
                    'user_id' => 'Akun dengan peran Admin tidak dapat ditautkan ke profil guru (Pemisahan Peran Pasal I).',
                ]);
            }
        }

        $teacher->update([
            'employee_no' => $validated['employee_no'],
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'user_id' => $userId,
            'active' => $request->boolean('active'),
        ]);

        return back()->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        $teacher->delete();

        return back()->with('success', 'Data guru berhasil dihapus (soft delete).');
    }

    public function restore(int $teacherId): RedirectResponse
    {
        $teacher = Teacher::onlyTrashed()->findOrFail($teacherId);
        $teacher->restore();

        return back()->with('success', "Data guru {$teacher->name} berhasil dipulihkan.");
    }
}
