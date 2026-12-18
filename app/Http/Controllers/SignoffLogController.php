<?php

namespace App\Http\Controllers;

use App\Models\SignoffLog;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class SignoffLogController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'signoff');
        $docType = (string) $request->query('document_type', '');
        $action = (string) $request->query('action', '');
        $from = trim((string) $request->query('from', ''));
        $to = trim((string) $request->query('to', ''));
        $search = trim((string) $request->query('q', ''));

        $signoffLogs = SignoffLog::query()
            ->when($docType !== '', fn ($q) => $q->where('document_type', $docType))
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->when($from !== '', fn ($q) => $q->where('created_at', '>=', $from . ' 00:00:00'))
            ->when($to !== '', fn ($q) => $q->where('created_at', '<=', $to . ' 23:59:59'))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('name_snapshot', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%")
                    ->orWhere('content_hash', 'like', "%{$search}%");
            }))
            ->with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $activities = Activity::query()
            ->when($from !== '', fn ($q) => $q->where('created_at', '>=', $from . ' 00:00:00'))
            ->when($to !== '', fn ($q) => $q->where('created_at', '<=', $to . ' 23:59:59'))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('description', 'like', "%{$search}%")
                    ->orWhereHas('causer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            }))
            ->with('causer')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(30, ['*'], 'activity_page')
            ->withQueryString();

        return view('logs.index', [
            'tab' => $tab,
            'docType' => $docType,
            'action' => $action,
            'from' => $from,
            'to' => $to,
            'search' => $search,
            'documentTypes' => config('simpj.document_types', []),
            'signoffLogs' => $signoffLogs,
            'activities' => $activities,
        ]);
    }
}
