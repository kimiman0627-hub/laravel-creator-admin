<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    private const GROUPS = ['auth', 'payment', 'settlement'];

    public function index(Request $request): View
    {
        $logs = ActivityLog::with('user:id,name')
            ->when(in_array($request->input('action'), self::GROUPS, true), fn ($q) => $q->where('action', 'like', $request->input('action').'.%'))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('logs.index', compact('logs'));
    }
}
