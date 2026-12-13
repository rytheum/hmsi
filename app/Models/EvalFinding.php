<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvalFinding extends Model
{
    use Auditable, HasFactory;

    public const STEP_STATUSES = [
        'komunikasi_langsung' => 'Komunikasi Langsung',
        'rapat_evaluasi' => 'Rapat Evaluasi',
        'lapor_ketua' => 'Lapor Ketua',
    ];

    protected $fillable = [
        'member_id',
        'proker_id',
        'indicator_type',
        'step_status',
        'escalated_to_chair',
    ];

    protected function casts(): array
    {
        return [
            'escalated_to_chair' => 'boolean',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function stepLabel(): string
    {
        return self::STEP_STATUSES[$this->step_status] ?? $this->step_status;
    }
}
