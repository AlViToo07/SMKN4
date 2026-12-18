<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CocurricularActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CocurricularActivityController extends Controller
{
    public function index(): View
    {
        return view('admin.cocurricular-activities.index', [
            'activities' => CocurricularActivity::query()
                ->orderBy('name')
                ->paginate(30),
            'modes' => CocurricularActivity::MODES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'mode' => ['required', 'in:dalam_sekolah,luar_sekolah'],
            'default_location' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        CocurricularActivity::query()->create([
            'name' => trim($validated['name']),
            'mode' => $validated['mode'],
            'default_location' => $validated['default_location'] ? trim($validated['default_location']) : null,
            'description' => $validated['description'] ?? null,
            'active' => true,
        ]);

        return back()->with('success', 'Master kegiatan kokurikuler berhasil ditambahkan.');
    }

    public function update(Request $request, CocurricularActivity $cocurricularActivity): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'mode' => ['required', 'in:dalam_sekolah,luar_sekolah'],
            'default_location' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'active' => ['nullable', 'boolean'],
        ]);

        $cocurricularActivity->update([
            'name' => trim($validated['name']),
            'mode' => $validated['mode'],
            'default_location' => $validated['default_location'] ? trim($validated['default_location']) : null,
            'description' => $validated['description'] ?? null,
            'active' => $request->has('active') ? $request->boolean('active') : $cocurricularActivity->active,
        ]);

        return back()->with('success', 'Master kegiatan kokurikuler berhasil diperbarui.');
    }

    public function destroy(CocurricularActivity $cocurricularActivity): RedirectResponse
    {
        $cocurricularActivity->delete();

        return back()->with('success', 'Master kegiatan kokurikuler berhasil dinonaktifkan (soft delete).');
    }
}
