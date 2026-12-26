<?php

namespace App\Http\Controllers;

use App\Models\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditTrailController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditTrail::orderByDesc('time_stamp');

        if ($action = $request->get('action')) {
            $query->where('action', $action);
        }
        if ($search = trim((string) $request->get('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('user_name', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhere('time_stamp', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate(10)->withQueryString();
        $actions = AuditTrail::select('action')->distinct()->orderBy('action')->pluck('action');

        return view('audit_trail.index', compact('logs', 'actions'));
    }

    public function exportPdf(Request $request): View
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'action' => ['nullable', 'string'],
        ]);

        $query = AuditTrail::whereDate('time_stamp', '>=', $validated['start_date'])
            ->whereDate('time_stamp', '<=', $validated['end_date'])
            ->orderBy('time_stamp');

        if (! empty($validated['action'])) {
            $query->where('action', $validated['action']);
        }

        $logs = $query->get();

        return view('audit_trail.pdf', [
            'logs' => $logs,
            'startDate' => $validated['start_date'],
            'endDate' => $validated['end_date'],
            'selectedAction' => $validated['action'] ?? null,
        ]);
    }
}
