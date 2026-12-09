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
        $docType = $request->query('document_type', '');
        $action = $request->query('action', '');

        $signoffLogs = SignoffLog::query()
            ->when($docType !== '', fn ($q) => $q->where('document_type', $docType))
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $activities = Activity::query()
            ->with('causer')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(30, ['*'], 'activity_page')
            ->withQueryString();

        return view('logs.index', [
            'tab' => $tab,
            'docType' => $docType,
            'action' => $action,
            'signoffLogs' => $signoffLogs,
            'activities' => $activities,
        ]);
    }
}
