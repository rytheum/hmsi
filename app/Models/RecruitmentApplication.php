<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecruitmentApplication extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'member_id',
        'period_id',
        'preferred_division_id',
        'placed_division_id',
        'stage',
        'score',
        'interview_done',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'interview_done' => 'boolean',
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

    public function preferredDivision(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'preferred_division_id');
    }

    public function placedDivision(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'placed_division_id');
    }
}
