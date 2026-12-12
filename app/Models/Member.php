<?php

namespace App\Models;

use App\Enums\MemberRole;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Member extends Authenticatable
{
    use Auditable, HasFactory, Notifiable;

    protected $fillable = [
        'nim',
        'name',
        'email',
        'phone',
        'angkatan',
        'lkmm1_status',
        'agreed_tata_tertib',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'angkatan' => 'integer',
            'agreed_tata_tertib' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function memberPeriods(): HasMany
    {
        return $this->hasMany(MemberPeriod::class);
    }

    public function recruitmentApplications(): HasMany
    {
        return $this->hasMany(RecruitmentApplication::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }

    public function membershipForPeriod(?Period $period): ?MemberPeriod
    {
        if (! $period) {
            return null;
        }

        return $this->memberPeriods()
            ->where('period_id', $period->id)
            ->with('division')
            ->first();
    }

    public function roleForPeriod(?Period $period): ?MemberRole
    {
        $membership = $this->membershipForPeriod($period);

        return $membership?->role;
    }

    public function hasRoleInPeriod(?Period $period, MemberRole|array $roles): bool
    {
        $role = $this->roleForPeriod($period);
        if (! $role) {
            return false;
        }

        $allowed = is_array($roles) ? $roles : [$roles];

        return in_array($role, $allowed, true);
    }
}
