<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = AuditLog::query()
            ->with('actor')
            ->when($request->filled('entity'), fn ($q) => $q->where('entity', $request->string('entity')))
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->string('action')))
            ->orderByDesc('changed_at')
            ->paginate(20)
            ->withQueryString();

        $entities = AuditLog::query()->select('entity')->distinct()->pluck('entity');

        return view('audit-logs.index', compact('logs', 'entities'));
    }

    public function clear(): RedirectResponse
    {
        AuditLog::query()->delete();

        return back()->with('success', 'Seluruh riwayat audit log berhasil dibersihkan.');
    }
}
