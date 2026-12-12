<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Division;
use App\Models\MemberPeriod;
use App\Models\Setting;
use App\Support\PeriodContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(PeriodContext $periodContext): View
    {
        $period = $periodContext->current();

        $totalMembers = $period
            ? MemberPeriod::query()->where('period_id', $period->id)->where('status', 'aktif')->count()
            : 0;

        $totalDivisions = $period
            ? Division::query()->where('period_id', $period->id)->count()
            : 0;

        $kasAmount = $period ? Setting::getForPeriod($period->id, 'kas_monthly_amount', '0') : '0';
        $lpjDays = $period ? Setting::getForPeriod($period->id, 'lpj_deadline_days', '14') : '14';

        $recentLogs = AuditLog::query()
            ->with('actor')
            ->orderByDesc('changed_at')
            ->limit(8)
            ->get();

        return view('dashboard', compact(
            'totalMembers',
            'totalDivisions',
            'kasAmount',
            'lpjDays',
            'recentLogs'
        ));
    }
}
