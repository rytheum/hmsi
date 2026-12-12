<?php

namespace App\Http\Middleware;

use App\Enums\MemberRole;
use App\Models\Period;
use App\Support\PeriodContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePeriodRole
{
    public function __construct(protected PeriodContext $periodContext) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = Auth::user();
        if (! $user) {
            abort(403, 'Silakan login terlebih dahulu.');
        }

        $isGlobalPeriodManagement = $request->routeIs('periods.store', 'periods.update', 'periods.destroy', 'periods.activate', 'audit-logs.*');

        $period = $isGlobalPeriodManagement
            ? (Period::active() ?? $this->periodContext->current())
            : $this->periodContext->current();

        $allowedRoles = array_map(
            fn (string $role) => MemberRole::from($role),
            $roles
        );

        if (! $user->hasRoleInPeriod($period, $allowedRoles)) {
            abort(403, 'Anda tidak memiliki hak akses untuk fitur ini pada periode terpilih.');
        }

        if (! $isGlobalPeriodManagement && $this->periodContext->isReadOnly() && ! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            abort(403, 'Periode arsip bersifat read-only dan tidak dapat diubah.');
        }

        return $next($request);
    }
}
