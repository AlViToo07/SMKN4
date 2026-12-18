<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginBackground;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class LoginBackgroundController extends Controller
{
    public function index(): View
    {
        $backgrounds = LoginBackground::query()
            ->with('uploader')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.login-backgrounds.index', [
            'backgrounds' => $backgrounds,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'photos' => ['required', 'array', 'min:1', 'max:10'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'photos.required' => 'Pilih minimal satu foto latar belakang untuk diunggah.',
            'photos.*.image' => 'Setiap berkas harus berupa gambar yang valid.',
            'photos.*.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 4 MB.',
        ]);

        $nextOrder = ((int) LoginBackground::query()->max('sort_order')) + 1;
        $isActive = $request->boolean('is_active', true);
        $baseTitle = isset($validated['title']) ? trim((string) $validated['title']) : null;
        $files = $request->file('photos', []);
        $count = count($files);

        foreach ($files as $idx => $file) {
            $path = Storage::disk('public')->putFile('login-backgrounds', $file);
            $itemTitle = $baseTitle ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            if ($baseTitle && $count > 1) {
                $itemTitle = "{$baseTitle} (" . ($idx + 1) . ')';
            }

            LoginBackground::query()->create([
                'title' => mb_substr((string) $itemTitle, 0, 120),
                'image_path' => $path,
                'sort_order' => $nextOrder + $idx,
                'is_active' => $isActive,
                'uploaded_by' => $request->user()?->id,
            ]);
        }

        return back()->with('success', "{$count} foto latar belakang login berhasil diunggah.");
    }

    public function update(Request $request, LoginBackground $loginBackground): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'photo.image' => 'Berkas pengganti harus berupa gambar yang valid.',
            'photo.mimes' => 'Format gambar pengganti harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 4 MB.',
        ]);

        $payload = [
            'title' => isset($validated['title']) ? trim((string) $validated['title']) : null,
            'sort_order' => (int) $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->hasFile('photo')) {
            $newPath = Storage::disk('public')->putFile('login-backgrounds', $request->file('photo'));
            if ($loginBackground->image_path && Storage::disk('public')->exists($loginBackground->image_path)) {
                Storage::disk('public')->delete($loginBackground->image_path);
            }
            $payload['image_path'] = $newPath;
        }

        $loginBackground->update($payload);

        return back()->with('success', 'Pengaturan foto background login berhasil diperbarui.');
    }

    public function destroy(LoginBackground $loginBackground): RedirectResponse
    {
        if ($loginBackground->image_path && Storage::disk('public')->exists($loginBackground->image_path)) {
            Storage::disk('public')->delete($loginBackground->image_path);
        }

        $loginBackground->delete();

        return back()->with('success', 'Foto background login berhasil dihapus.');
    }
}
