<?php

namespace App\Http\Controllers;

use App\Models\CorrectionRequest;
use App\Services\CorrectionRequestService;
use App\Services\RoleSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CorrectionRequestController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $canDecide = $user->hasAnyRole([RoleSyncService::ROLE_WAKA_KEPSEK, RoleSyncService::ROLE_ADMIN]);

        $requests = CorrectionRequest::query()
            ->when(! $canDecide, fn ($q) => $q->where('requested_by', $user->id))
            ->with(['requester', 'decider', 'document'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('corrections.index', [
            'requests' => $requests,
            'canDecide' => $canDecide,
        ]);
    }

    public function store(Request $request, CorrectionRequestService $service): RedirectResponse
    {
        $validated = $request->validate([
            'document_type' => ['required', 'in:daily_attendance,teacher_journal'],
            'document_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $service->submit(
            $validated['document_type'],
            (int) $validated['document_id'],
            $request->user(),
            $validated['reason']
        );

        return back()->with('success', 'Permintaan koreksi berhasil diajukan dan menunggu keputusan Waka/Kepsek.');
    }

    public function decide(
        Request $request,
        CorrectionRequest $correctionRequest,
        CorrectionRequestService $service
    ): RedirectResponse {
        if (! $request->user()->hasAnyRole([RoleSyncService::ROLE_WAKA_KEPSEK, RoleSyncService::ROLE_ADMIN])) {
            abort(403);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
        ]);

        $service->decide($correctionRequest, $request->user(), $validated['decision']);

        $msg = $validated['decision'] === 'approved'
            ? 'Permintaan koreksi disetujui. Dokumen telah dibuka kembali untuk revisi dan pengesahan ulang.'
            : 'Permintaan koreksi ditolak.';

        return back()->with('success', $msg);
    }
}
