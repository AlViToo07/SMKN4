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
        $canViewAll = $user->hasAnyRole(RoleSyncService::MONITOR_ROLES);
        $canDecide = $user->hasRole(RoleSyncService::ROLE_WAKA_KURIKULUM);
        $statusFilter = trim((string) $request->query('status', 'all'));
        $search = trim((string) $request->query('q', ''));

        $requests = CorrectionRequest::query()
            ->when(! $canViewAll, fn ($q) => $q->where('requested_by', $user->id))
            ->when(in_array($statusFilter, ['pending', 'approved', 'rejected'], true), fn ($q) => $q->where('status', $statusFilter))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('reason', 'like', "%{$search}%")
                    ->orWhereHas('requester', fn ($r) => $r->where('name', 'like', "%{$search}%"));
            }))
            ->with(['requester', 'decider', 'document'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('corrections.index', [
            'requests' => $requests,
            'canDecide' => $canDecide,
            'statusFilter' => $statusFilter,
            'search' => $search,
        ]);
    }

    public function store(Request $request, CorrectionRequestService $service): RedirectResponse
    {
        $supportedTypes = array_keys(config('simpj.document_types', ['teacher_journal' => 'Jurnal Pembelajaran']));
        $validated = $request->validate([
            'document_type' => ['required', 'in:' . implode(',', $supportedTypes)],
            'document_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $service->submitDocument(
            $validated['document_type'],
            (int) $validated['document_id'],
            $request->user(),
            $validated['reason']
        );

        return back()->with('success', 'Permintaan koreksi berhasil diajukan kepada Waka Kurikulum.');
    }

    public function decide(
        Request $request,
        CorrectionRequest $correctionRequest,
        CorrectionRequestService $service
    ): RedirectResponse {
        if (! $request->user()->hasRole(RoleSyncService::ROLE_WAKA_KURIKULUM)) {
            abort(403, 'Hanya Waka Kurikulum yang dapat memutuskan permintaan koreksi guru.');
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
        ]);

        $service->decide($correctionRequest, $request->user(), $validated['decision']);

        $msg = $validated['decision'] === 'approved'
            ? 'Permintaan koreksi disetujui. Jurnal telah dibuka kembali agar guru dapat memperbaiki dan mengesahkan ulang.'
            : 'Permintaan koreksi ditolak.';

        return back()->with('success', $msg);
    }
}
