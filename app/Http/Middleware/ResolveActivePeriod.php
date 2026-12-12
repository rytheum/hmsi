<?php

namespace App\Http\Middleware;

use App\Support\PeriodContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveActivePeriod
{
    public function __construct(protected PeriodContext $periodContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $currentPeriod = $this->periodContext->current();
        $currentMembership = Auth::check()
            ? Auth::user()->membershipForPeriod($currentPeriod)
            : null;

        View::share('currentPeriod', $currentPeriod);
        View::share('allPeriods', $this->periodContext->all());
        View::share('isArchiveReadOnly', $this->periodContext->isReadOnly());
        View::share('currentMembership', $currentMembership);

        return $next($request);
    }
}
