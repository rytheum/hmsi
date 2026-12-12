<?php

namespace App\Models;

use App\Enums\MemberRole;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberPeriod extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'member_id',
        'period_id',
        'division_id',
        'position',
        'role',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'role' => MemberRole::class,
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }
}
