<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): Response
    {
        Gate::authorize('viewAny', AuditLog::class);

        $logs = AuditLog::query()
            ->with('actor')
            ->latest('created_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('audit-logs/Index', [
            'logs' => [
                'data' => $logs->getCollection()->map(fn (AuditLog $log): array => [
                    'id' => $log->id,
                    'createdAt' => $log->created_at->toDateTimeString(),
                    'actorName' => $log->actor instanceof User ? $log->actor->name : 'System',
                    'eventLabel' => ucfirst($log->event),
                    'recordLabel' => class_basename($log->auditable_type).' #'.$log->auditable_id,
                    'oldValues' => $log->old_values,
                    'newValues' => $log->new_values,
                ])->values(),
                'currentPage' => $logs->currentPage(),
                'lastPage' => $logs->lastPage(),
            ],
        ]);
    }
}
