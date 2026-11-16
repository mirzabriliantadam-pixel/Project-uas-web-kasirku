<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';

        $logs = ActivityLog::with('user')
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('action', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%");
            }))
            ->latest()->latest('id')
            ->paginate(25)->withQueryString();

        return view('logs.index', ['logs' => $logs, 'q' => $q]);
    }
}
