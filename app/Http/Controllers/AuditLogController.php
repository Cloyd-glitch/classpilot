<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __invoke(): View
    {
        Gate::authorize('viewAny', AuditLog::class);

        $logs = AuditLog::query()
            ->with('actor')
            ->latest('created_at')
            ->latest('id')
            ->paginate(30);

        return view('audit-logs.index', [
            'logs' => $logs,
        ]);
    }
}
