<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvalScore extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'member_id',
        'indicator_id',
        'evaluator_id',
        'month',
        'score',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(EvalIndicator::class, 'indicator_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'evaluator_id');
    }
}
