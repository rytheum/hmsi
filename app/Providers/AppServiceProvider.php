<?php

namespace App\Providers;

use App\Enums\MemberRole;
use App\Models\Member;
use App\Models\Period;
use App\Support\PeriodContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(PeriodContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        RateLimiter::for('login', function (Request $request) {
            $login = strtolower((string) $request->input('login'));

            return Limit::perMinute(5)->by($login.'|'.$request->ip());
        });

        Gate::define('manage-periods', function (Member $member) {
            $period = Period::active() ?? app(PeriodContext::class)->current();

            return $member->hasRoleInPeriod($period, [MemberRole::Ketua, MemberRole::Wakil, MemberRole::Sekretaris]);
        });

        Gate::define('manage-members', function (Member $member) {
            $period = app(PeriodContext::class)->current();

            return $member->hasRoleInPeriod($period, [MemberRole::Ketua, MemberRole::Wakil, MemberRole::Sekretaris, MemberRole::Koordinator]);
        });

        Gate::define('manage-settings', function (Member $member) {
            $period = app(PeriodContext::class)->current();

            return $member->hasRoleInPeriod($period, [MemberRole::Ketua, MemberRole::Wakil, MemberRole::Sekretaris, MemberRole::Bendahara]);
        });

        Gate::define('view-audit-logs', function (Member $member) {
            $period = Period::active() ?? app(PeriodContext::class)->current();

            return $member->hasRoleInPeriod($period, [MemberRole::Ketua, MemberRole::Wakil, MemberRole::Sekretaris]);
        });

        Gate::define('manage-finance', function (Member $member) {
            $period = app(PeriodContext::class)->current();

            return $member->hasRoleInPeriod($period, [MemberRole::Ketua, MemberRole::Wakil, MemberRole::Bendahara]);
        });
    }
}
