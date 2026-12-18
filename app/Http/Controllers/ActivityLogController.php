<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = ActivityLog::query()
            ->when($request->query('action'), fn ($q, $action) => $q->where('action', $action))
            ->when($request->query('entity'), fn ($q, $entity) => $q->where('entity', $entity))
            ->when($request->query('q'), fn ($q, $search) => $q->where(fn ($inner) => $inner
                ->where('actor_name', 'like', "%{$search}%")
                ->orWhere('detail', 'like', "%{$search}%")))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('logs.index', [
            'logs' => $logs,
            'actions' => ActivityLog::query()->distinct()->orderBy('action')->pluck('action'),
            'entities' => ActivityLog::query()->distinct()->orderBy('entity')->pluck('entity'),
        ]);
    }
}
